<?php

namespace App\Services;

use App\Models\School;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SchoolDiscoveryImportService
{
    private array $cachedSchoolTypes = [];
    public function prepare(
        UploadedFile $file,
        array $duplicateDecisions = [],
        array $locationDecisions = [],
        array $duplicateSignatures = [],
        array $locationSignatures = [],
        array $updateFieldDecisions = [],
        array $alreadyProcessedRows = [],
        array $locationOverrides = []
    ): array {
        $rawRows = $this->readRows($file);
        $header = $this->findHeader($rawRows);
        $refs = $this->loadReferences();
        $this->cachedSchoolTypes = array_values($refs['school_types']);
        $rows = [];
        $identities = [];

        foreach (array_slice($rawRows, $header['index'] + 1, null, true) as $index => $cells) {
            $values = [];
            $source = [];
            foreach ($header['map'] as $key => $column) {
                $cell = $cells[$column] ?? null;
                $value = is_scalar($cell) ? trim((string) $cell) : '';
                $values[$key] = $value;
                $source[$header['labels'][$key]] = $value;
            }
            $name = trim((string) ($values['school_name'] ?? ''));
            if (Str::startsWith(Str::lower($name), 'example row -')) continue;
            if (count(array_filter($values, fn ($v) => $v !== '')) === 0) continue;

            $rowNumber = (int) $index + 1;
            $errors = [];
            $warnings = [];
            if ($name === '') $errors[] = 'School Name is required.';

            $locationInput = $values;
            $override = $locationOverrides[(string) $rowNumber] ?? [];
            if (is_array($override)) {
                foreach (['district', 'county', 'subcounty', 'parish'] as $locationField) {
                    if (array_key_exists($locationField, $override) && is_scalar($override[$locationField])) {
                        $locationInput[$locationField] = trim((string) $override[$locationField]);
                    }
                }
            }
            $location = $this->resolveLocation(
                $locationInput,
                (string) ($locationDecisions[(string) $rowNumber] ?? ''),
                (string) ($locationSignatures[(string) $rowNumber] ?? ''),
                $refs
            );
            if ($location['district_id'] === null) {
                $errors[] = $location['district_error'] ?? 'District is required and must match an official FindUrSch District.';
            }

            $typeName = trim((string) ($values['school_type'] ?? ''));
            $schoolType = $typeName === '' ? null : ($refs['school_type_by_name'][$this->norm($typeName)] ?? null);
            if ($typeName !== '' && ! $schoolType) {
                $errors[] = 'School Type "'.$typeName.'" is not recognized. Correct it or clear the cell to import this school as Unclassified.';
            }

            $ownerName = trim((string) ($values['owner_name'] ?? ''));
            $ownerEmail = Str::lower(trim((string) ($values['owner_email'] ?? '')));
            $ownerPhone = trim((string) ($values['owner_phone'] ?? ''));
            if ($ownerName !== '' || $ownerEmail !== '' || $ownerPhone !== '') {
                $warnings[] = 'Owner details are retained in import audit data only. No account is linked, created or invited during discovery import.';
            }

            $optional = fn (string $key) => trim((string) ($values[$key] ?? '')) === '' ? null : trim((string) $values[$key]);
            $curriculumIds = [];
            $curriculumNames = array_filter(array_map('trim', preg_split('/[|;]/', (string) ($values['curricula'] ?? '')) ?: []));
            foreach ($curriculumNames as $curriculumName) {
                $curriculum = $refs['curriculum_by_name'][$this->norm($curriculumName)] ?? null;
                if (! $curriculum) $errors[] = 'Curriculum "'.$curriculumName.'" does not match an active FindUrSch curriculum.';
                else $curriculumIds[] = (int) $curriculum['id'];
            }

            $locationAddress = implode(', ', array_filter([
                $location['parish_name'], $location['subcounty_name'], $location['county_name'], $location['district_name'],
            ]));
            $boardingInput = $optional('boarding_type');
            $genderInput = $optional('gender_policy');
            $boardingValue = str_replace(' ', '_', $this->norm($boardingInput));
            $genderValue = str_replace(' ', '_', $this->norm($genderInput));
            if ($boardingInput !== null && ! in_array($boardingValue, ['boarding', 'day', 'mixed'], true)) {
                $errors[] = 'Boarding Type "'.$boardingInput.'" is not recognised. Use Boarding, Day or Mixed, or leave it blank for the provisional Day fallback.';
            }
            if ($genderInput !== null && ! in_array($genderValue, ['boys', 'girls', 'mixed'], true)) {
                $errors[] = 'Gender Policy "'.$genderInput.'" is not recognised. Use Boys, Girls or Mixed, or leave it blank for the provisional Mixed fallback.';
            }
            $boarding = $this->enumValue($boardingInput, ['boarding', 'day', 'mixed'], 'day');
            $gender = $this->enumValue($genderInput, ['boys', 'girls', 'mixed'], 'mixed');

            $data = [
                'owner_id' => null,
                'type_id' => $schoolType['id'] ?? null,
                'district_id' => $location['district_id'],
                'county_id' => $location['county_id'],
                'sub_county_id' => $location['sub_county_id'],
                'parish_id' => $location['parish_id'],
                'name' => $name,
                'custom_fields' => [
                    'discovery_import' => [
                        'school_type_state' => $schoolType ? 'classified' : 'unclassified',
                        'owner_claim_status' => 'unclaimed',
                        'boarding_type_assumed' => $boardingInput === null,
                        'gender_policy_assumed' => $genderInput === null,
                        'location_completeness' => $location['completeness'],
                        'location_resolution' => $location['resolution'],
                    ],
                ],
                'tagline' => $optional('tagline'),
                'description' => $optional('description'),
                'founded_year' => $optional('founded_year'),
                'registration_number' => $optional('registration_number'),
                'town' => $optional('town'),
                'address' => $optional('address') ?? ($locationAddress !== '' ? $locationAddress : null),
                'phone' => $optional('phone'),
                'email' => $optional('email'),
                'website' => $optional('website'),
                'whatsapp' => $optional('whatsapp'),
                'boarding_type' => $boarding,
                'gender_policy' => $gender,
                'student_count_approx' => $optional('student_count_approx'),
                'admissions_open' => false,
                'status' => 'pending',
                'verification_status' => 'pending',
                'is_featured' => false,
                'submitted_at' => now(),
            ];

            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:255'],
                'tagline' => ['nullable', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:10000'],
                'founded_year' => ['nullable', 'integer', 'min:1800', 'max:'.now()->year],
                'registration_number' => ['nullable', 'string', 'max:60'],
                'town' => ['nullable', 'string', 'max:120'],
                'address' => ['nullable', 'string', 'max:10000'],
                'phone' => ['nullable', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:255'],
                'website' => ['nullable', 'url', 'max:255'],
                'whatsapp' => ['nullable', 'string', 'max:30'],
                'student_count_approx' => ['nullable', 'integer', 'min:0'],
                'boarding_type' => ['required', 'in:boarding,day,mixed'],
                'gender_policy' => ['required', 'in:boys,girls,mixed'],
            ]);
            if ($validator->fails()) array_push($errors, ...$validator->errors()->all());

            $identities[$rowNumber] = [
                'name' => $name,
                'district_id' => $location['district_id'],
                'sub_county_id' => $location['sub_county_id'],
                'parish_id' => $location['parish_id'],
                'registration_number' => $data['registration_number'],
                'phone' => $data['phone'],
            ];
            $rows[] = [
                'row_number' => $rowNumber, 'school_name' => $name,
                'district' => $values['district'] ?? '', 'county' => $values['county'] ?? '',
                'subcounty' => $values['subcounty'] ?? '', 'parish' => $values['parish'] ?? '',
                'location_input' => [
                    'district' => $locationInput['district'] ?? '',
                    'county' => $locationInput['county'] ?? '',
                    'subcounty' => $locationInput['subcounty'] ?? '',
                    'parish' => $locationInput['parish'] ?? '',
                ],
                'school_type' => $typeName, 'owner_name' => $ownerName,
                'owner_email' => $ownerEmail, 'owner_phone' => $ownerPhone,
                'owner_account_action' => 'Unclaimed · no account or invitation will be created',
                'source_values' => $source, 'errors' => array_values(array_unique($errors)),
                'warnings' => $warnings, 'location' => $location, 'data' => $data,
                'curriculum_ids' => array_values(array_unique($curriculumIds)),
            ];
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'No school records found. Add at least one School Name and District.']);
        }

        $existingMatches = app(SchoolIdentityService::class)->findMatchesBatch($identities);
        $seenNames = [];
        $seenRegs = [];
        foreach ($rows as &$row) {
            $n = $row['row_number'];
            $loc = $row['location'];
            $normName = app(SchoolIdentityService::class)->normalizeName($row['school_name']);
            $reg = app(SchoolIdentityService::class)->normalizeRegistration($row['data']['registration_number']);
            $candidates = $existingMatches[$n] ?? [];

            if ($normName !== '' && $loc['district_id'] !== null) {
                $key = $loc['district_id'].'|'.$normName;
                foreach ($seenNames[$key] ?? [] as $previous) {
                    $different = ($loc['sub_county_id'] && $previous['sub_county_id'] && $loc['sub_county_id'] !== $previous['sub_county_id'])
                        || ($loc['parish_id'] && $previous['parish_id'] && $loc['parish_id'] !== $previous['parish_id']);
                    $candidates[] = [
                        'id' => null, 'name' => $previous['name'], 'district' => $previous['district'],
                        'location' => $previous['location'], 'row_number' => $previous['row'],
                        'source' => 'same_import_file', 'match_score' => $different ? 72 : 98,
                        'confidence' => $different ? 'possible' : 'high',
                        'reasons' => [$different ? 'Same name and District, but different confirmed localities' : 'Same normalized name and District as an earlier row'],
                    ];
                }
                $seenNames[$key][] = [
                    'row' => $n, 'name' => $row['school_name'], 'district' => $loc['district_name'],
                    'location' => $loc['label'], 'sub_county_id' => $loc['sub_county_id'], 'parish_id' => $loc['parish_id'],
                ];
            }
            if ($reg !== '') {
                foreach ($seenRegs[$reg] ?? [] as $previous) {
                    $candidates[] = [
                        'id' => null, 'name' => $previous['name'], 'district' => $previous['district'],
                        'location' => $previous['location'], 'row_number' => $previous['row'],
                        'source' => 'same_import_file', 'match_score' => 100, 'confidence' => 'high',
                        'reasons' => ['Same registration number as another row in this file'],
                    ];
                }
                $seenRegs[$reg][] = ['row' => $n, 'name' => $row['school_name'], 'district' => $loc['district_name'], 'location' => $loc['label']];
            }

            $unique = [];
            foreach ($candidates as $candidate) {
                $unique[($candidate['id'] ?? 'row').':'.($candidate['row_number'] ?? '')] = $candidate;
            }
            $candidates = array_values($unique);
            usort($candidates, fn ($a, $b) => ($b['match_score'] ?? 0) <=> ($a['match_score'] ?? 0));
            $dupSig = $this->signature(array_map(fn ($c) => [$c['id'] ?? null, $c['row_number'] ?? null, $c['match_score'] ?? 0], $candidates));

            $decision = (string) ($duplicateDecisions[(string) $n] ?? '');
            $validDup = ($duplicateSignatures[(string) $n] ?? '') !== '' && hash_equals($dupSig, (string) $duplicateSignatures[(string) $n]);
            if (! $validDup || ! in_array($decision, ['skip', 'create_separately'], true)) {
                if (! ($validDup && preg_match('/^update_existing:(\d+)$/', $decision, $m)
                    && collect($candidates)->contains(fn ($candidate) =>
                        (int) ($candidate['id'] ?? 0) === (int) $m[1]
                        && ! (bool) ($candidate['is_archived'] ?? false)
                    ))) {
                    $decision = '';
                }
            }

            $allowed = ['type_id','county_id','sub_county_id','parish_id','registration_number','address','phone','email','website','whatsapp','tagline','description','founded_year','town','student_count_approx'];
            $selected = $updateFieldDecisions[(string) $n] ?? [];
            $selected = is_array($selected) ? array_values(array_intersect($allowed, array_map('strval', $selected))) : [];
            $selectedCandidate = null;
            if (str_starts_with($decision, 'update_existing:')) {
                $targetId = (int) substr($decision, strlen('update_existing:'));
                foreach ($candidates as $candidate) {
                    if ((int) ($candidate['id'] ?? 0) === $targetId && ! (bool) ($candidate['is_archived'] ?? false)) {
                        $selectedCandidate = $candidate;
                        break;
                    }
                }
            }
            // Cross-District registration matches are useful warnings, but
            // should not permit changing another school's locality hierarchy.
            if ($selectedCandidate && (int) ($selectedCandidate['district_id'] ?? 0) !== (int) ($loc['district_id'] ?? 0)) {
                $selected = array_values(array_diff($selected, ['county_id', 'sub_county_id', 'parish_id']));
                $warningsForRow = $row['warnings'];
                $warningsForRow[] = 'Location fields cannot be updated on a matching record in a different District.';
                $row['warnings'] = array_values(array_unique($warningsForRow));
            }
            $updates = [];
            foreach ($selected as $field) {
                $value = $row['data'][$field] ?? null;
                if ($value !== null && $value !== '') $updates[$field] = $value;
            }
            if (str_starts_with($decision, 'update_existing:') && ($updates === [] || $selectedCandidate === null)) $decision = '';
            $updatePreview = [];
            if ($selectedCandidate) {
                foreach ($updates as $field => $incomingValue) {
                    $updatePreview[$field] = [
                        'current' => $selectedCandidate[$field] ?? null,
                        'incoming' => $incomingValue,
                    ];
                }
            }

            $alreadyProcessed = ! empty($alreadyProcessedRows[(string) $n]);
            $row['already_processed'] = $alreadyProcessed;
            $row['duplicate_candidates'] = $alreadyProcessed ? [] : $candidates;
            $row['update_preview'] = $updatePreview;
            $row['duplicate_signature'] = $dupSig;
            $row['duplicate_decision'] = $decision;
            $row['update_payload'] = $updates;
            $row['duplicate_unresolved'] = ! $alreadyProcessed && $candidates !== [] && $decision === '';
            $row['skipped'] = ! $alreadyProcessed && $decision === 'skip';
            $row['ready'] = ! $alreadyProcessed && $row['errors'] === [] && ! $loc['decision_required'] && ! $row['duplicate_unresolved'] && ! $row['skipped'];
        }
        unset($row);

        return $rows;
    }

    public function summarise(array $rows, array $schoolTypes): array
    {
        return [
            'total_rows' => count($rows),
            'ready_rows' => count(array_filter($rows, fn ($r) => $r['ready'] && ! str_starts_with($r['duplicate_decision'], 'update_existing:'))),
            'update_rows' => count(array_filter($rows, fn ($r) => $r['ready'] && str_starts_with($r['duplicate_decision'], 'update_existing:'))),
            'error_rows' => count(array_filter($rows, fn ($r) => $r['errors'] !== [])),
            'duplicate_rows' => count(array_filter($rows, fn ($r) => $r['duplicate_candidates'] !== [])),
            'unresolved_duplicate_rows' => count(array_filter($rows, fn ($r) => $r['duplicate_unresolved'])),
            'location_review_rows' => count(array_filter($rows, fn ($r) => $r['location']['decision_required'])),
            'skipped_rows' => count(array_filter($rows, fn ($r) => $r['skipped'])),
            'unclaimed_rows' => count(array_filter($rows, fn ($r) => ! ($r['already_processed'] ?? false))),
            'already_processed_rows' => count(array_filter($rows, fn ($r) => $r['already_processed'] ?? false)),
            'school_type_options' => array_values($schoolTypes),
            'rows' => array_map(function ($r) {
                $l = $r['location'];
                return [
                    'row_number' => $r['row_number'], 'school_name' => $r['school_name'],
                    'district_id' => $r['data']['district_id'],
                    'district' => $r['district'], 'district_official' => $l['district_name'],
                    'location_input' => $r['location_input'],
                    'update_values' => array_filter([
                        'type_id' => $r['data']['type_id'],
                        'county_id' => $r['data']['county_id'],
                        'sub_county_id' => $r['data']['sub_county_id'],
                        'parish_id' => $r['data']['parish_id'],
                        'registration_number' => $r['data']['registration_number'],
                        'address' => $r['data']['address'],
                        'phone' => $r['data']['phone'],
                        'email' => $r['data']['email'],
                        'website' => $r['data']['website'],
                        'whatsapp' => $r['data']['whatsapp'],
                        'tagline' => $r['data']['tagline'],
                        'description' => $r['data']['description'],
                        'founded_year' => $r['data']['founded_year'],
                        'town' => $r['data']['town'],
                        'student_count_approx' => $r['data']['student_count_approx'],
                    ], fn ($value) => $value !== null && $value !== ''),
                    'county' => $r['county'], 'county_official' => $l['county_name'],
                    'subcounty' => $r['subcounty'], 'subcounty_official' => $l['subcounty_name'],
                    'parish' => $r['parish'], 'parish_official' => $l['parish_name'],
                    'school_type' => $r['school_type'] !== '' ? $r['school_type'] : 'Unclassified',
                    'owner_name' => $r['owner_name'], 'owner_email' => $r['owner_email'],
                    'owner_phone' => $r['owner_phone'], 'owner_account_action' => $r['owner_account_action'],
                    'errors' => $r['errors'], 'warnings' => $r['warnings'],
                    'location_options' => $l['options'], 'location_prompt' => $l['prompt'],
                    'location_decision_required' => $l['decision_required'],
                    'location_decision' => $l['decision'], 'location_signature' => $l['signature'],
                    'location_resolution' => $l['resolution'], 'location_completeness' => $l['completeness'],
                    'location_label' => $l['label'], 'duplicate_candidates' => $r['duplicate_candidates'],
                    'already_processed' => $r['already_processed'] ?? false,
                    'update_preview' => $r['update_preview'] ?? [],
                    'duplicate_signature' => $r['duplicate_signature'], 'duplicate_decision' => $r['duplicate_decision'],
                    'duplicate_unresolved' => $r['duplicate_unresolved'], 'skipped' => $r['skipped'], 'ready' => $r['ready'],
                ];
            }, $rows),
        ];
    }

    public function schoolTypes(): array
    {
        return $this->cachedSchoolTypes;
    }

    private function readRows(UploadedFile $file): array
    {
        try {
            $type = match (strtolower($file->getClientOriginalExtension())) {
                'csv','txt' => 'Csv', 'xls' => 'Xls', 'xlsx' => 'Xlsx',
                default => throw new \UnexpectedValueException(),
            };
            $reader = IOFactory::createReader($type);
            $reader->setReadDataOnly(true);
            $book = $reader->load($file->getRealPath());
            $rows = $book->getActiveSheet()->toArray(null, true, true, false);
            $book->disconnectWorksheets();
            return $rows;
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['file' => 'This file could not be read. Upload a valid CSV or Excel workbook.']);
        }
    }

    private function findHeader(array $rows): array
    {
        $aliases = [
            'school'=>'school_name','name'=>'school_name','school_type_name'=>'school_type','type'=>'school_type',
            'district_name'=>'district','county_name'=>'county','sub_county'=>'subcounty','sub_county_name'=>'subcounty',
            'subcounty_name'=>'subcounty','parish_name'=>'parish','town_area'=>'town','approx_learners'=>'student_count_approx',
            'approximate_learners'=>'student_count_approx','approximate_students'=>'student_count_approx',
            'curriculum'=>'curricula','curriculums'=>'curricula','curriculum_s'=>'curricula',
            'phone_number'=>'phone','email_address'=>'email','whatsapp_number'=>'whatsapp','founded'=>'founded_year',
            'registration_no'=>'registration_number','representative_name'=>'owner_name','account_owner_name'=>'owner_name',
            'owner'=>'owner_name','representative_email'=>'owner_email','account_owner_email'=>'owner_email',
            'representative_phone'=>'owner_phone','account_owner_phone'=>'owner_phone',
        ];
        foreach (array_slice($rows, 0, 30, true) as $index => $cells) {
            $map = []; $labels = [];
            foreach ($cells as $column => $cell) {
                $label = trim((string) $cell);
                $key = Str::slug($label, '_');
                if ($key === '') continue;
                $key = $aliases[$key] ?? $key;
                $map[$key] = (int) $column; $labels[$key] = $label;
            }
            if (isset($map['school_name'], $map['district'])) return ['index'=>(int)$index,'map'=>$map,'labels'=>$labels];
        }
        throw ValidationException::withMessages(['file'=>'Headings must include School Name and District. All other discovery-import fields are optional.']);
    }

    private function loadReferences(): array
    {
        $districts = DB::table('districts')->select(['id','name'])->orderBy('name')->get()->map(fn($r)=>(array)$r)->all();
        $counties = Schema::hasTable('counties')
            ? DB::table('counties')->select(['id','district_id','name'])->orderBy('name')->get()->map(fn($r)=>(array)$r)->all()
            : [];
        $subFields = ['id','district_id','name'];
        if (Schema::hasColumn('sub_counties','county_id')) $subFields[]='county_id';
        $subcounties = DB::table('sub_counties')->select($subFields)->orderBy('name')->get()->map(fn($r)=>(array)$r)->all();
        $parishes = Schema::hasTable('parishes')
            ? DB::table('parishes')->select(['id','sub_county_id','name'])->orderBy('name')->get()->map(fn($r)=>(array)$r)->all()
            : [];
        $typeFields=['id','name'];
        if(Schema::hasColumn('school_types','slug')) $typeFields[]='slug';
        $types=DB::table('school_types')->select($typeFields)->orderBy('name')->get()->map(fn($r)=>(array)$r)->all();
        $currFields=['id','name'];
        if(Schema::hasColumn('curricula','abbreviation')) $currFields[]='abbreviation';
        $currQuery=DB::table('curricula')->select($currFields);
        if(Schema::hasColumn('curricula','is_active')) $currQuery->where('is_active',true);
        $curricula=$currQuery->get()->map(fn($r)=>(array)$r)->all();

        $refs=[
            'districts'=>$districts,'counties'=>$counties,'sub_counties'=>$subcounties,'parishes'=>$parishes,
            'school_types'=>$types,'curricula'=>$curricula,'district_by_id'=>[],'district_by_name'=>[],
            'county_by_id'=>[],'county_by_district_name'=>[],'county_by_name'=>[],
            'subcounty_by_id'=>[],'subcounty_by_district_name'=>[],'subcounty_by_name'=>[],
            'parish_by_district_name'=>[],'parish_by_name'=>[],
            'school_type_by_name'=>[],'curriculum_by_name'=>[],
        ];

        foreach($districts as $row) {
            $row['id']=(int)$row['id'];
            $refs['district_by_id'][$row['id']]=$row;
            $refs['district_by_name'][$this->norm($row['name'])][]=$row;
        }
        foreach($counties as $row) {
            $row['id']=(int)$row['id']; $row['district_id']=(int)$row['district_id'];
            $refs['county_by_id'][$row['id']]=$row;
            $key=$row['district_id'].'|'.$this->norm($row['name']);
            $refs['county_by_district_name'][$key][]=$row;
            $refs['county_by_name'][$this->norm($row['name'])][]=$row;
        }
        foreach($subcounties as $row) {
            $row['id']=(int)$row['id']; $row['district_id']=(int)$row['district_id'];
            $row['county_id']=isset($row['county_id'])?(int)$row['county_id']:null;
            $refs['subcounty_by_id'][$row['id']]=$row;
            $key=$row['district_id'].'|'.$this->norm($row['name']);
            $refs['subcounty_by_district_name'][$key][]=$row;
            $refs['subcounty_by_name'][$this->norm($row['name'])][]=$row;
        }
        foreach($parishes as $row) {
            $row['id']=(int)$row['id']; $row['sub_county_id']=(int)$row['sub_county_id'];
            $sub=$refs['subcounty_by_id'][$row['sub_county_id']]??null;
            if(!$sub) continue;
            $row['district_id']=$sub['district_id'];
            $row['county_id']=$sub['county_id'];
            $row['subcounty_name']=$sub['name'];
            $key=$row['district_id'].'|'.$this->norm($row['name']);
            $refs['parish_by_district_name'][$key][]=$row;
            $refs['parish_by_name'][$this->norm($row['name'])][]=$row;
        }
        foreach($types as $row) {
            $refs['school_type_by_name'][$this->norm($row['name'])]=$row;
            if(isset($row['slug'])) $refs['school_type_by_name'][$this->norm($row['slug'])]=$row;
        }
        foreach($curricula as $row) {
            $refs['curriculum_by_name'][$this->norm($row['name'])]=$row;
            if(isset($row['abbreviation'])) $refs['curriculum_by_name'][$this->norm($row['abbreviation'])]=$row;
        }
        return $refs;
    }

    private function resolveLocation(array $v, string $decision, string $providedSignature, array $refs): array
    {
        $districtText=trim((string)($v['district']??'')); $countyText=trim((string)($v['county']??''));
        $subText=trim((string)($v['subcounty']??'')); $parishText=trim((string)($v['parish']??''));
        $districtMatches=$districtText!==''?($refs['district_by_name'][$this->norm($districtText)]??[]):[];
        $district=count($districtMatches)===1?$districtMatches[0]:null;
        $districtOptions=[];
        if(!$district) foreach($refs['districts'] as $d) {
            similar_text($this->norm($districtText),$this->norm($d['name']),$score);
            $districtOptions[]=[
                'value'=>'district:'.$d['id'],
                'label'=>$d['name'],
                'district_id'=>(int)$d['id'],
                'suggested'=>$districtText!=='' && $score>=65,
            ];
        }

        $paths=$this->findPaths($district['id']??null,$countyText,$subText,$parishText,$refs);
        $crossPaths=$paths===[] && ($countyText!==''||$subText!==''||$parishText!=='')
            ? array_values(array_filter($this->findPaths(null,$countyText,$subText,$parishText,$refs),fn($p)=>!$district||(int)$p['district_id']!==(int)$district['id']))
            : [];
        $allPaths=$paths!==[]?$paths:$crossPaths;
        $hasLower=$countyText!==''||$subText!==''||$parishText!=='';
        $needs=false; $prompt=null; $resolution='district_only';
        if(!$district) {
            $needs=true; $prompt='Select an official District. The system will not guess it from the school name or lower-level locations.';
        } elseif($hasLower) {
            if($allPaths===[]) { $needs=true; $prompt='Lower-level values were not found. Correct them, choose a suggested path, or keep this confirmed District only.'; }
            elseif($paths===[] && $crossPaths!==[]) { $needs=true; $prompt='This location exists only under another District. Select that full path to change District explicitly, or keep the chosen District only.'; }
            elseif(count($paths)>1) { $needs=true; $prompt='Several official paths match. Choose the correct County > Subcounty > Parish path.'; }
            elseif(count($paths)===1) {
                $p=$paths[0];
                $conflict=($countyText!==''&&$this->norm($p['county_name'])!==$this->norm($countyText))
                    ||($subText!==''&&$this->norm($p['subcounty_name'])!==$this->norm($subText))
                    ||($parishText!==''&&$this->norm($p['parish_name'])!==$this->norm($parishText));
                $inferred=($subText!==''&&$countyText===''&&$p['county_id']!==null)
                    ||($parishText!==''&&($countyText===''||$subText===''));
                if($conflict||$inferred) { $needs=true; $prompt='We found an official parent path. Confirm the suggested path or keep the confirmed District only.'; }
                else $resolution=$parishText!==''?'full_path':'partial_path';
            }
        }

        $options=$districtOptions;
        foreach($allPaths as $p) $options[]=['value'=>$p['value'],'label'=>$p['label'],'district_id'=>(int)$p['district_id'],'suggested'=>true,'changes_district'=>$district!==null&&(int)$p['district_id']!==(int)$district['id']];
        if($district) $options[]=['value'=>'keep_district_only','label'=>$district['name'].' (District only)','district_id'=>(int)$district['id']];
        $signature=$this->signature([$districtText,$countyText,$subText,$parishText,array_column($options,'value')]);
        $valid=$providedSignature!==''&&hash_equals($signature,$providedSignature);

        if($valid&&$decision==='keep_district_only'&&$district) return $this->districtOnly($district,$signature,$decision);
        if($valid&&str_starts_with($decision,'district:')) {
            $chosen=(int)substr($decision,9); $selected=$refs['district_by_id'][$chosen]??null;
            if($selected&&in_array($decision,array_column($districtOptions,'value'),true)) return $this->districtOnly($selected,$signature,$decision);
        }
        if($valid&&$decision==='apply_suggestion'&&count($paths)===1) return $this->resolvedPath($paths[0],$signature,$decision,'inferred_path');
        if($valid&&str_starts_with($decision,'path:')) foreach($allPaths as $p) if($p['value']===$decision) return $this->resolvedPath($p,$signature,$decision,'manually_corrected');

        if(!$district) return [
            'district_id'=>null,'county_id'=>null,'sub_county_id'=>null,'parish_id'=>null,
            'district_name'=>null,'county_name'=>null,'subcounty_name'=>null,'parish_name'=>null,
            'label'=>null,'completeness'=>'needs_correction','resolution'=>'unresolved_district',
            'decision_required'=>true,'decision'=>'','signature'=>$signature,'options'=>$options,'prompt'=>$prompt,
            'district_error'=>$districtText===''?'District is required. Select an official District.':'District "'.$districtText.'" did not match an official FindUrSch District.',
        ];
        if(!$hasLower) return $this->districtOnly($district,$signature,'');
        if(!$needs&&count($paths)===1) return $this->resolvedPath($paths[0],$signature,'',$resolution);
        return [
            'district_id'=>(int)$district['id'],'county_id'=>null,'sub_county_id'=>null,'parish_id'=>null,
            'district_name'=>$district['name'],'county_name'=>null,'subcounty_name'=>null,'parish_name'=>null,
            'label'=>$district['name'],'completeness'=>'needs_correction','resolution'=>'needs_correction',
            'decision_required'=>true,'decision'=>'','signature'=>$signature,'options'=>$options,
            'prompt'=>$prompt??'Review the location values and choose an official path or keep District only.','district_error'=>null,
        ];
    }

    private function findPaths(?int $districtId,string $county,string $sub,string $parish,array $refs): array
    {
        $countyNorm=$this->norm($county);
        $subNorm=$this->norm($sub);
        $parishNorm=$this->norm($parish);
        $paths=[];

        if($parishNorm!=='') {
            $matches=$districtId!==null
                ? ($refs['parish_by_district_name'][$districtId.'|'.$parishNorm]??[])
                : ($refs['parish_by_name'][$parishNorm]??[]);
            foreach($matches as $item) {
                $path=$this->pathForParish($item,$refs);
                if(!$path) continue;
                if($countyNorm!==''&&$this->norm($path['county_name'])!==$countyNorm) continue;
                if($subNorm!==''&&$this->norm($path['subcounty_name'])!==$subNorm) continue;
                $paths[]=$path;
            }
            // Preserve candidate evidence when supplied parent levels conflict.
            if($paths===[]) foreach($matches as $item) {
                $path=$this->pathForParish($item,$refs);
                if($path) $paths[]=$path;
            }
        } elseif($subNorm!=='') {
            $matches=$districtId!==null
                ? ($refs['subcounty_by_district_name'][$districtId.'|'.$subNorm]??[])
                : ($refs['subcounty_by_name'][$subNorm]??[]);
            foreach($matches as $item) {
                $path=$this->pathForSubcounty($item,$refs);
                if($countyNorm!==''&&$this->norm($path['county_name'])!==$countyNorm) continue;
                $paths[]=$path;
            }
            if($paths===[]&&$countyNorm!=='') foreach($matches as $item) $paths[]=$this->pathForSubcounty($item,$refs);
        } elseif($countyNorm!=='') {
            $matches=$districtId!==null
                ? ($refs['county_by_district_name'][$districtId.'|'.$countyNorm]??[])
                : ($refs['county_by_name'][$countyNorm]??[]);
            foreach($matches as $item) $paths[]=$this->pathForCounty($item,$refs);
        }

        $unique=[];
        foreach($paths as $path) $unique[$path['value']]=$path;
        return array_values($unique);
    }

    private function pathForCounty(array $c,array $refs): array
    {
        $d=$refs['district_by_id'][(int)$c['district_id']]??null;
        return ['value'=>'path:'.$c['district_id'].':'.$c['id'].':0:0','district_id'=>(int)$c['district_id'],'county_id'=>(int)$c['id'],'sub_county_id'=>null,'parish_id'=>null,'district_name'=>$d['name']??'','county_name'=>$c['name'],'subcounty_name'=>null,'parish_name'=>null,'label'=>implode(' > ',array_filter([$d['name']??null,$c['name']]))];
    }

    private function pathForSubcounty(array $s,array $refs): array
    {
        $d=$refs['district_by_id'][(int)$s['district_id']]??null;
        $c=!empty($s['county_id'])?($refs['county_by_id'][(int)$s['county_id']]??null):null;
        return [
            'value'=>'path:'.$s['district_id'].':'.($c['id']??0).':'.$s['id'].':0',
            'district_id'=>(int)$s['district_id'],'county_id'=>$c['id']??null,
            'sub_county_id'=>(int)$s['id'],'parish_id'=>null,
            'district_name'=>$d['name']??'','county_name'=>$c['name']??null,
            'subcounty_name'=>$s['name'],'parish_name'=>null,
            'label'=>implode(' > ',array_filter([$d['name']??null,$c['name']??null,$s['name']])),
        ];
    }

    private function pathForParish(array $p,array $refs): ?array
    {
        $s=$refs['subcounty_by_id'][(int)$p['sub_county_id']]??null;
        if(!$s) return null;
        $path=$this->pathForSubcounty($s,$refs);
        $path['value']='path:'.$path['district_id'].':'.($path['county_id']??0).':'.$path['sub_county_id'].':'.$p['id'];
        $path['parish_id']=(int)$p['id'];
        $path['parish_name']=$p['name'];
        $path['label']=implode(' > ',array_filter([$path['district_name'],$path['county_name'],$path['subcounty_name'],$p['name']]));
        return $path;
    }

    private function districtOnly(array $d,string $sig,string $decision): array
    {
        return ['district_id'=>(int)$d['id'],'county_id'=>null,'sub_county_id'=>null,'parish_id'=>null,'district_name'=>$d['name'],'county_name'=>null,'subcounty_name'=>null,'parish_name'=>null,'label'=>$d['name'],'completeness'=>'district_only','resolution'=>'district_only','decision_required'=>false,'decision'=>$decision,'signature'=>$sig,'options'=>[],'prompt'=>null,'district_error'=>null];
    }

    private function resolvedPath(array $p,string $sig,string $decision,string $resolution): array
    {
        $full=!empty($p['parish_id']); $partial=!empty($p['sub_county_id'])||!empty($p['county_id']);
        return ['district_id'=>(int)$p['district_id'],'county_id'=>$p['county_id']?(int)$p['county_id']:null,'sub_county_id'=>$p['sub_county_id']?(int)$p['sub_county_id']:null,'parish_id'=>$p['parish_id']?(int)$p['parish_id']:null,'district_name'=>$p['district_name'],'county_name'=>$p['county_name'],'subcounty_name'=>$p['subcounty_name'],'parish_name'=>$p['parish_name'],'label'=>$p['label'],'completeness'=>$full?'full_path':($partial?'partial_path':'district_only'),'resolution'=>$resolution,'decision_required'=>false,'decision'=>$decision,'signature'=>$sig,'options'=>[],'prompt'=>null,'district_error'=>null];
    }

    private function enumValue(?string $value,array $allowed,string $fallback): string
    {
        $normal=str_replace(' ','_',$this->norm($value)); return in_array($normal,$allowed,true)?$normal:$fallback;
    }
    private function norm(?string $value): string
    {
        $value=Str::ascii(mb_strtolower(trim((string)$value))); $value=str_replace(['&','+'],' and ',$value);
        $value=preg_replace('/[^a-z0-9]+/i',' ',$value)??''; return trim(preg_replace('/\s+/',' ',$value)??'');
    }
    private function signature(mixed $value): string
    {
        return hash('sha256',json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)?:'');
    }
}

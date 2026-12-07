<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\County;
use App\Models\Curriculum;
use App\Models\District;
use App\Models\Parish;
use App\Models\School;
use App\Models\SubCounty;
use App\Models\SchoolType;
use App\Services\SchoolOwnerAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;

class AdminSchoolImportController extends Controller
{
    public function preview(Request $request): JsonResponse
    {
        $this->authorizeImport($request);
        $file = $this->validatedFile($request);
        $rows = $this->prepareRows($file);

        return response()->json(['data' => $this->summarise($rows)]);
    }

    public function import(Request $request): JsonResponse
    {
        $this->authorizeImport($request);
        $file = $this->validatedFile($request);
        $rows = $this->prepareRows($file);
        $summary = $this->summarise($rows);

        if ($summary['total_rows'] === 0) {
            return response()->json(['message' => 'No school records were found below the column headings.'], 422);
        }

        if ($summary['error_rows'] > 0) {
            return response()->json([
                'message' => 'Some rows need attention. Correct the errors and upload the file again.',
                'data' => $summary,
            ], 422);
        }


        $result = DB::transaction(function () use ($rows): array {
            $count = 0;
            $ownerAccounts = app(SchoolOwnerAccountService::class);

            foreach ($rows as $row) {
                if (! $row['ready']) {
                    continue;
                }

                // School imports are ownership-neutral. A disabled internal
                // placeholder satisfies the required owner relationship until
                // an administrator assigns a real representative separately.
                $owner = $ownerAccounts->createUnassigned((int) $row['data']['district_id']);
                $school = School::query()->create([
                    ...$row['data'],
                    'owner_id' => $owner->id,
                ]);

                if ($row['curriculum_ids'] !== []) {
                    $school->curricula()->sync($row['curriculum_ids']);
                }

                $count++;
            }

            return ['count' => $count];
        });

        return response()->json([
            'message' => $result['count'].' school record'.($result['count'] === 1 ? '' : 's').' imported successfully. Each school has an inactive, unassigned system-owner placeholder. No invitation was sent; assign a real representative later from the school record.',
            'data' => [
                'imported_rows' => $result['count'],
                'unassigned_owner_accounts_created' => $result['count'],
                'owner_invitations_sent' => 0,
                'owner_invitations_failed' => 0,
                'file_name' => $file->getClientOriginalName(),
            ],
        ]);

    }

    private function authorizeImport(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user && ($user->hasRole('admin') || $user->can('admin.schools.edit_any')),
            403,
            'Your administrator role does not have permission to import school records.'
        );
    }

    private function validatedFile(Request $request): UploadedFile
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:20480', 'mimes:csv,txt,xlsx,xls'],
        ]);

        return $validated['file'];
    }

    /**
     * Read a branded CSV or Excel template, locate its actual heading row,
     * resolve names against the existing reference lists and validate every
     * record before anything is written to the database.
     *
     * @return array<int, array{row_number:int, school_name:string, district:string, county:string, subcounty:string, parish:string, school_type:string, errors:array<int,string>, warnings:array<int,string>, ready:bool, data:array<string,mixed>, curriculum_ids:array<int,int>}>
     */
    private function prepareRows(UploadedFile $file): array
    {
        try {
            $extension = strtolower($file->getClientOriginalExtension());
            $readerType = match ($extension) {
                'csv', 'txt' => 'Csv',
                'xls' => 'Xls',
                'xlsx' => 'Xlsx',
                default => throw new \UnexpectedValueException('Unsupported import file type.'),
            };
            $reader = IOFactory::createReader($readerType);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($file->getRealPath());
            $sheetRows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
            $spreadsheet->disconnectWorksheets();
        } catch (\Throwable $exception) {
            throw ValidationException::withMessages([
                'file' => 'This file could not be read. Upload a valid CSV or Excel workbook.',
            ]);
        }

        $aliases = [
            'school' => 'school_name',
            'name' => 'school_name',
            'school_type_name' => 'school_type',
            'type' => 'school_type',
            'district_name' => 'district',
            'county_name' => 'county',
            'sub_county' => 'subcounty',
            'sub_county_name' => 'subcounty',
            'subcounty_name' => 'subcounty',
            'parish_name' => 'parish',
            'town_area' => 'town',
            'approx_learners' => 'student_count_approx',
            'approximate_learners' => 'student_count_approx',
            'approximate_students' => 'student_count_approx',
            'curriculum' => 'curricula',
            'curriculums' => 'curricula',
            'curriculum_s' => 'curricula',
            'phone_number' => 'phone',
            'email_address' => 'email',
            'whatsapp_number' => 'whatsapp',
            'founded' => 'founded_year',
            'registration_no' => 'registration_number',
        ];

        $headerIndex = null;
        $headerMap = [];

        foreach (array_slice($sheetRows, 0, 30, true) as $index => $cells) {
            $candidate = [];

            foreach ($cells as $column => $cell) {
                $header = Str::slug(trim((string) $cell), '_');

                if ($header === '') {
                    continue;
                }

                $header = $aliases[$header] ?? $header;
                $candidate[$header] = (int) $column;
            }

            if (count(array_intersect(['school_name', 'school_type', 'district'], array_keys($candidate))) === 3) {
                $headerIndex = (int) $index;
                $headerMap = $candidate;
                break;
            }
        }

        if ($headerIndex === null) {
            throw ValidationException::withMessages([
                'file' => 'The template headings were not found. Use the FindUrSch school import template and keep the required headings unchanged.',
            ]);
        }

        $prepared = [];
        $seenInFile = [];

        // Cache reference lookups for the duration of the request. School
        // import files commonly repeat the same District, School Type,
        // County, Subcounty and Curriculum on many rows; querying each one
        // again per row can exhaust the 30-second PHP request limit.
        $districtMatchCache = [];
        $countyMatchCache = [];
        $subCountyMatchCache = [];
        $parishMatchCache = [];
        $schoolTypeCache = [];
        $curriculumCache = [];
        $inferredCountyCache = [];

        // Read only the columns needed for duplicate checks once instead of
        // issuing a separate LOWER(name) query for every imported school.
        $existingSchoolKeys = [];
        foreach (School::query()->get(['district_id', 'name']) as $existingSchool) {
            $existingSchoolKeys[(int) $existingSchool->district_id.'|'.mb_strtolower(trim((string) $existingSchool->name))] = true;
        }

        foreach (array_slice($sheetRows, $headerIndex + 1, null, true) as $index => $cells) {
            $values = [];

            foreach ($headerMap as $key => $column) {
                $value = $cells[$column] ?? null;
                $values[$key] = is_scalar($value) ? trim((string) $value) : '';
            }

            $name = trim((string) ($values['school_name'] ?? ''));

            // The branded template includes one clearly labelled example row.
            if (Str::startsWith(Str::lower($name), 'example row -')) {
                continue;
            }

            if (count(array_filter($values, fn ($value) => $value !== '')) === 0) {
                continue;
            }

            $rowNumber = (int) $index + 1;
            $errors = [];
            $warnings = [];
            $districtName = trim((string) ($values['district'] ?? ''));
            $countyName = trim((string) ($values['county'] ?? ''));
            $subCountyName = trim((string) ($values['subcounty'] ?? ''));
            $parishName = trim((string) ($values['parish'] ?? ''));
            $typeName = trim((string) ($values['school_type'] ?? ''));
            $ownershipInput = trim((string) ($values['ownership'] ?? ''));
            if ($name === '') {
                $errors[] = 'School Name is required.';
            }

            // Resolve each location strictly within its parent. This prevents a
            // County, Subcounty or Parish with the same name elsewhere in Uganda
            // from being linked to the wrong District.
            $districtKey = mb_strtolower($districtName);
            if (! array_key_exists($districtKey, $districtMatchCache)) {
                $districtMatchCache[$districtKey] = $districtName !== ''
                    ? District::query()->whereRaw('LOWER(name) = ?', [$districtKey])->get()
                    : collect();
            }
            $districtMatches = $districtMatchCache[$districtKey];
            $district = null;
            if ($districtName === '') {
                $errors[] = 'District is required.';
            } elseif ($districtMatches->isEmpty()) {
                $errors[] = 'District "'.$districtName.'" does not match an existing district.';
            } elseif ($districtMatches->count() > 1) {
                $errors[] = 'District "'.$districtName.'" matches more than one district. The import needs an unambiguous district record.';
            } else {
                $district = $districtMatches->first();
            }

            // County, Subcounty and Parish are optional. Match only inside
            // the selected District and leave uncertain values unassigned.
            $county = null;
            if ($countyName !== '') {
                if (! $district) {
                    $warnings[] = 'County could not be matched because the required District is invalid; it was left unassigned.';
                } else {
                    $countyKey = (int) $district->id.'|'.mb_strtolower($countyName);
                    if (! array_key_exists($countyKey, $countyMatchCache)) {
                        $countyMatchCache[$countyKey] = County::query()
                            ->where('district_id', $district->id)
                            ->whereRaw('LOWER(name) = ?', [mb_strtolower($countyName)])
                            ->get();
                    }
                    $countyMatches = $countyMatchCache[$countyKey];

                    if ($countyMatches->count() === 1) {
                        $county = $countyMatches->first();
                    } elseif ($countyMatches->isEmpty()) {
                        $warnings[] = 'County "'.$countyName.'" was not found under District "'.$districtName.'"; County was left unassigned.';
                    } else {
                        $warnings[] = 'County "'.$countyName.'" is ambiguous under District "'.$districtName.'"; County was left unassigned.';
                    }
                }
            }

            $subCounty = null;
            if ($subCountyName !== '') {
                if (! $district) {
                    $warnings[] = 'Subcounty could not be matched because the required District is invalid; it was left unassigned.';
                } else {
                    $subCountyKey = (int) $district->id.'|'.(int) ($county?->id ?? 0).'|'.mb_strtolower($subCountyName);
                    if (! array_key_exists($subCountyKey, $subCountyMatchCache)) {
                        $subCountyQuery = SubCounty::query()
                            ->where('district_id', $district->id)
                            ->whereRaw('LOWER(name) = ?', [mb_strtolower($subCountyName)]);

                        if ($county) {
                            $subCountyQuery->where('county_id', $county->id);
                        }

                        $subCountyMatchCache[$subCountyKey] = $subCountyQuery->get();
                    }
                    $subCountyMatches = $subCountyMatchCache[$subCountyKey];
                    if ($subCountyMatches->count() === 1) {
                        $subCounty = $subCountyMatches->first();

                        if (! $county && $subCounty->county_id) {
                            $inferredCountyId = (int) $subCounty->county_id;
                            if (! array_key_exists($inferredCountyId, $inferredCountyCache)) {
                                $inferredCountyCache[$inferredCountyId] = County::query()->find($inferredCountyId);
                            }
                            $inferredCounty = $inferredCountyCache[$inferredCountyId];
                            if ($inferredCounty) {
                                $county = $inferredCounty;
                                if ($countyName !== '') {
                                    $warnings[] = 'County was inferred as "'.$inferredCounty->name.'" from the unique Subcounty match.';
                                }
                            }
                        }
                    } elseif ($subCountyMatches->isEmpty()) {
                        $warnings[] = 'Subcounty "'.$subCountyName.'" was not found under the selected District'.($county ? ' and County "'.$county->name.'"' : '').'; Subcounty was left unassigned.';
                    } else {
                        $warnings[] = 'Subcounty "'.$subCountyName.'" is ambiguous under the selected District; Subcounty was left unassigned.';
                    }
                }
            }

            $parish = null;
            if ($parishName !== '') {
                if (! $subCounty) {
                    $warnings[] = 'Parish "'.$parishName.'" could not be matched because its Subcounty was not resolved; Parish was left unassigned.';
                } else {
                    $parishKey = (int) $subCounty->id.'|'.mb_strtolower($parishName);
                    if (! array_key_exists($parishKey, $parishMatchCache)) {
                        $parishMatchCache[$parishKey] = Parish::query()
                            ->where('sub_county_id', $subCounty->id)
                            ->whereRaw('LOWER(name) = ?', [mb_strtolower($parishName)])
                            ->get();
                    }
                    $parishMatches = $parishMatchCache[$parishKey];

                    if ($parishMatches->count() === 1) {
                        $parish = $parishMatches->first();
                    } elseif ($parishMatches->isEmpty()) {
                        $warnings[] = 'Parish "'.$parishName.'" was not found under Subcounty "'.$subCountyName.'"; Parish was left unassigned.';
                    } else {
                        $warnings[] = 'Parish "'.$parishName.'" is ambiguous under Subcounty "'.$subCountyName.'"; Parish was left unassigned.';
                    }
                }
            }

            $schoolTypeKey = mb_strtolower($typeName);
            if (! array_key_exists($schoolTypeKey, $schoolTypeCache)) {
                $schoolTypeCache[$schoolTypeKey] = $typeName !== ''
                    ? SchoolType::query()
                        ->where(fn ($query) => $query
                            ->whereRaw('LOWER(name) = ?', [$schoolTypeKey])
                            ->orWhereRaw('LOWER(slug) = ?', [Str::slug($typeName)]))
                        ->first()
                    : null;
            }
            $schoolType = $schoolTypeCache[$schoolTypeKey];
            if ($typeName === '' || ! $schoolType) {
                $errors[] = $typeName === ''
                    ? 'School Type is required.'
                    : 'School Type "'.$typeName.'" does not match an existing school type.';
            }

            // Ownership classifies the school itself, independently of its
            // assigned school-owner login account. It is optional and never
            // inferred when the spreadsheet leaves it blank.
            $ownershipKey = mb_strtolower(trim($ownershipInput));
            $ownershipKey = str_replace('&', ' and ', $ownershipKey);
            $ownershipKey = trim(preg_replace('/\\s+/', ' ', preg_replace('/[^a-z0-9]+/i', ' ', $ownershipKey) ?? '') ?? '');
            $ownership = match ($ownershipKey) {
                '' => null,
                'private' => 'Private',
                'government', 'government school', 'public' => 'Government',
                'faith based', 'faith based school' => 'Faith-based',
                'ngo community', 'ngo and community', 'community' => 'NGO / Community',
                default => null,
            };
            if ($ownershipInput !== '' && $ownership === null) {
                $warnings[] = 'Ownership "'.$ownershipInput.'" is not a recognised category (Private, Government, Faith-based, NGO / Community); it was left unassigned.';
            }

            $normaliseChoice = function (?string $value): string {
                $value = mb_strtolower(trim((string) $value));
                $value = str_replace('&', ' and ', $value);
                $value = preg_replace('/[^a-z0-9]+/i', ' ', $value) ?? '';
                return trim(preg_replace('/\\s+/', ' ', $value) ?? '');
            };

            $boardingInput = $normaliseChoice($values['boarding_type'] ?? 'day');
            $boarding = match ($boardingInput) {
                '', 'day', 'day only', 'day school' => 'day',
                'boarding', 'boarding only', 'boarding school', 'full boarding' => 'boarding',
                'mixed', 'both', 'day and boarding', 'day boarding', 'day plus boarding', 'mixed day and boarding' => 'mixed',
                default => null,
            };
            if ($boarding === null) {
                $warnings[] = 'Boarding Type "'.trim((string) ($values['boarding_type'] ?? '')).'" was not recognised; it was defaulted to Day.';
                $boarding = 'day';
            }

            $genderInput = $normaliseChoice($values['gender_policy'] ?? 'mixed');
            $gender = match ($genderInput) {
                '', 'mixed', 'both', 'mixed boys and girls', 'boys and girls' => 'mixed',
                'boys', 'boys only', 'male' => 'boys',
                'girls', 'girls only', 'female' => 'girls',
                default => null,
            };
            if ($gender === null) {
                $warnings[] = 'Gender Policy "'.trim((string) ($values['gender_policy'] ?? '')).'" was not recognised; it was defaulted to Mixed.';
                $gender = 'mixed';
            }

            $optional = function (string $key) use ($values): ?string {
                $value = trim((string) ($values[$key] ?? ''));

                return $value === '' ? null : $value;
            };

            $locationAddress = implode(', ', array_filter([
                $parish?->name,
                $subCounty?->name,
                $county?->name,
                $district?->name,
            ]));

            $data = [
                'type_id' => $schoolType?->id,
                'district_id' => $district?->id,
                'county_id' => $county?->id,
                'sub_county_id' => $subCounty?->id,
                'parish_id' => $parish?->id,
                'name' => $name,
                'ownership' => $ownership,
                // Keep unprovided descriptive/contact information empty so an
                // administrator can complete each school's real details later.
                'tagline' => $optional('tagline'),
                'description' => $optional('description'),
                'founded_year' => $optional('founded_year'),
                'registration_number' => $optional('registration_number'),
                // Retain the subcounty name in the legacy town field for older views.
                'town' => $optional('town') ?? $subCounty?->name,
                // The verified location hierarchy provides a useful address when
                // no street address has been supplied; it does not invent contacts.
                'address' => $optional('address') ?? ($locationAddress !== '' ? $locationAddress : null),
                'phone' => $optional('phone'),
                'email' => $optional('email'),
                'website' => $optional('website'),
                'whatsapp' => $optional('whatsapp'),
                'boarding_type' => $boarding,
                'gender_policy' => $gender,
                'student_count_approx' => $optional('student_count_approx'),
                'admissions_open' => false,
                // Bulk-imported listings are always held for administrator review.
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
                'boarding_type' => ['required', 'in:boarding,day,mixed'],
                'gender_policy' => ['required', 'in:boys,girls,mixed'],
                'student_count_approx' => ['nullable', 'integer', 'min:0'],
            ]);

            if ($validator->fails()) {
                array_push($errors, ...$validator->errors()->all());
            }

            $curriculumIds = [];
            $curriculumNames = array_filter(array_map('trim', preg_split('/[|;]/', (string) ($values['curricula'] ?? '')) ?: []));

            foreach ($curriculumNames as $curriculumName) {
                $curriculumKey = mb_strtolower($curriculumName);
                if (! array_key_exists($curriculumKey, $curriculumCache)) {
                    $curriculumCache[$curriculumKey] = Curriculum::query()
                        ->where('is_active', true)
                        ->where(fn ($query) => $query
                            ->whereRaw('LOWER(name) = ?', [$curriculumKey])
                            ->orWhereRaw('LOWER(abbreviation) = ?', [$curriculumKey]))
                        ->first();
                }
                $curriculum = $curriculumCache[$curriculumKey];

                if (! $curriculum) {
                    $warnings[] = 'Curriculum "'.$curriculumName.'" does not match an active FindUrSch curriculum and was left unassigned.';
                    continue;
                }

                $curriculumIds[] = (int) $curriculum->id;
            }

            if ($district && $name !== '') {
                $duplicateKey = mb_strtolower($name).'|'.$district->id;
                if (isset($seenInFile[$duplicateKey]) || isset($existingSchoolKeys[$duplicateKey])) {
                    $errors[] = 'A school with this name already exists in the selected district.';
                }
                $seenInFile[$duplicateKey] = true;
            }

            $prepared[] = [
                'row_number' => $rowNumber,
                'school_name' => $name,
                'district' => $districtName,
                'county' => $countyName,
                'subcounty' => $subCountyName,
                'parish' => $parishName,
                'school_type' => $typeName,
                'errors' => array_values(array_unique($errors)),
                'warnings' => array_values(array_unique($warnings)),
                'ready' => $errors === [],
                'data' => $data,
                'curriculum_ids' => array_values(array_unique($curriculumIds)),
            ];
        }

        if ($prepared === []) {
            throw ValidationException::withMessages([
                'file' => 'No school records were found below the column headings. Add one school per row and try again.',
            ]);
        }

        return $prepared;
    }

    /**
     * @param  array<int, array{row_number:int, school_name:string, district:string, county:string, subcounty:string, parish:string, school_type:string, errors:array<int,string>, warnings:array<int,string>, ready:bool}>  $rows
     * @return array<string, mixed>
     */
    private function summarise(array $rows): array
    {
        $ready = count(array_filter($rows, fn ($row) => $row['ready']));
        $errors = count($rows) - $ready;
        $warningRows = count(array_filter($rows, fn ($row) => ($row['warnings'] ?? []) !== []));

        return [
            'total_rows' => count($rows),
            'ready_rows' => $ready,
            'error_rows' => $errors,
            'warning_rows' => $warningRows,
            'rows' => array_map(fn ($row) => [
                'row_number' => $row['row_number'],
                'school_name' => $row['school_name'],
                'district' => $row['district'],
                'county' => $row['county'],
                'subcounty' => $row['subcounty'],
                'parish' => $row['parish'],
                'school_type' => $row['school_type'],
                'ownership' => $row['data']['ownership'] ?? null,
                'owner_assignment' => 'Inactive unassigned system placeholder; no invitation will be sent.',
                'errors' => $row['errors'],
                'warnings' => $row['warnings'] ?? [],
                'ready' => $row['ready'],
            ], array_slice($rows, 0, 40)),
            'more_rows' => max(0, count($rows) - 40),
        ];
    }

}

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
use App\Models\User;
use App\Services\SchoolOwnerAccountService;
use App\Services\SchoolIdentityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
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
        $rawDecisions = (string) $request->input('duplicate_decisions', '{}');
        $duplicateDecisions = json_decode($rawDecisions, true);
        if (! is_array($duplicateDecisions)) {
            return response()->json(['message' => 'Duplicate decisions are invalid. Recheck the import file.'], 422);
        }
        $rows = $this->prepareRows($file, $duplicateDecisions);
        $summary = $this->summarise($rows);

        if ($summary['total_rows'] === 0) {
            return response()->json(['message' => 'No school records were found below the column headings.'], 422);
        }

        if ($summary['unresolved_duplicate_rows'] > 0) {
            return response()->json([
                'message' => 'Review every possible duplicate and choose whether to skip it or create a separate school.',
                'data' => $summary,
            ], 422);
        }

        if ($summary['error_rows'] > 0) {
            return response()->json([
                'message' => 'Some rows need attention. Correct the errors and upload the file again.',
                'data' => $summary,
            ], 422);
        }

        $result = DB::transaction(function () use ($rows): array {
            $count = 0;
            $skippedCount = 0;
            $invitationOwners = [];
            $ownerAccounts = app(SchoolOwnerAccountService::class);

            foreach ($rows as $row) {
                if ($row['skipped']) {
                    $skippedCount++;
                    continue;
                }

                if (! $row['ready']) {
                    continue;
                }

                $owner = $ownerAccounts->resolveOrCreate($row['owner'], (int) $row['data']['district_id']);
                $school = School::query()->create([
                    ...$row['data'],
                    'owner_id' => $owner['user']->id,
                ]);

                if ($row['curriculum_ids'] !== []) {
                    $school->curricula()->sync($row['curriculum_ids']);
                }

                if ($owner['invitation_pending']) {
                    $invitationOwners[$owner['user']->id] = $owner['user'];
                }

                $count++;
            }

            return ['count' => $count, 'skipped_count' => $skippedCount, 'invitation_owners' => array_values($invitationOwners)];
        });

        $sentInvitations = 0;
        $failedInvitations = 0;
        $ownerAccounts = app(SchoolOwnerAccountService::class);
        foreach ($result['invitation_owners'] as $owner) {
            try {
                if ($ownerAccounts->sendInvitation($owner) === Password::RESET_LINK_SENT) {
                    $sentInvitations++;
                } else {
                    $failedInvitations++;
                }
            } catch (\Throwable $exception) {
                report($exception);
                $failedInvitations++;
            }
        }

        return response()->json([
            'message' => $result['count'].' school record'.($result['count'] === 1 ? '' : 's').' imported successfully; '.$result['skipped_count'].' duplicate row(s) skipped. Imported schools are awaiting review.',
            'data' => [
                'imported_rows' => $result['count'],
                'skipped_rows' => $result['skipped_count'],
                'owner_invitations_sent' => $sentInvitations,
                'owner_invitations_failed' => $failedInvitations,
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
     * @return array<int, array{row_number:int, school_name:string, district:string, county:string, subcounty:string, parish:string, school_type:string, owner:array<string,mixed>, errors:array<int,string>, ready:bool, data:array<string,mixed>, curriculum_ids:array<int,int>}>
     */
    private function prepareRows(UploadedFile $file, array $duplicateDecisions = []): array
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
            'representative_name' => 'owner_name',
            'account_owner_name' => 'owner_name',
            'owner' => 'owner_name',
            'representative_email' => 'owner_email',
            'account_owner_email' => 'owner_email',
            'representative_phone' => 'owner_phone',
            'account_owner_phone' => 'owner_phone',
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

            if (count(array_intersect(['school_name', 'school_type', 'district', 'county', 'subcounty', 'owner_name', 'owner_email'], array_keys($candidate))) === 7) {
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
            $districtName = trim((string) ($values['district'] ?? ''));
            $countyName = trim((string) ($values['county'] ?? ''));
            $subCountyName = trim((string) ($values['subcounty'] ?? ''));
            $parishName = trim((string) ($values['parish'] ?? ''));
            $typeName = trim((string) ($values['school_type'] ?? ''));
            $ownerName = trim((string) ($values['owner_name'] ?? ''));
            $ownerEmail = Str::lower(trim((string) ($values['owner_email'] ?? '')));
            $ownerPhone = trim((string) ($values['owner_phone'] ?? ''));

            if ($name === '') {
                $errors[] = 'School Name is required.';
            }
            if ($ownerName === '') {
                $errors[] = 'Owner Name is required so the school can receive a login account.';
            }
            if ($ownerEmail === '' || ! filter_var($ownerEmail, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'A valid Owner Email is required for the school login account.';
            }

            // Resolve each location strictly within its parent. This prevents a
            // County, Subcounty or Parish with the same name elsewhere in Uganda
            // from being linked to the wrong District.
            $districtMatches = $districtName !== ''
                ? District::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($districtName)])->get()
                : collect();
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

            $county = $district && $countyName !== ''
                ? County::query()
                    ->where('district_id', $district->id)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($countyName)])
                    ->first()
                : null;
            if ($countyName === '') {
                $errors[] = 'County is required.';
            } elseif (! $county) {
                $errors[] = 'County "'.$countyName.'" was not found under District "'.$districtName.'".';
            }

            $subCounty = $county && $subCountyName !== ''
                ? SubCounty::query()
                    ->where('district_id', $district->id)
                    ->where('county_id', $county->id)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($subCountyName)])
                    ->first()
                : null;
            if ($subCountyName === '') {
                $errors[] = 'Subcounty is required.';
            } elseif (! $subCounty) {
                $errors[] = 'Subcounty "'.$subCountyName.'" was not found under County "'.$countyName.'".';
            }

            $parish = null;
            if ($parishName !== '') {
                $parish = $subCounty
                    ? Parish::query()
                        ->where('sub_county_id', $subCounty->id)
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($parishName)])
                        ->first()
                    : null;

                if (! $parish) {
                    $errors[] = 'Parish "'.$parishName.'" was not found under Subcounty "'.$subCountyName.'".';
                }
            }

            $schoolType = $typeName !== ''
                ? SchoolType::query()
                    ->where(fn ($query) => $query
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($typeName)])
                        ->orWhereRaw('LOWER(slug) = ?', [Str::slug($typeName)]))
                    ->first()
                : null;
            if ($typeName === '' || ! $schoolType) {
                $errors[] = $typeName === ''
                    ? 'School Type is required.'
                    : 'School Type "'.$typeName.'" does not match an existing school type.';
            }

            $normaliseChoice = function (?string $value): string {
                $value = mb_strtolower(trim((string) $value));
                $value = str_replace('&', ' and ', $value);
                $value = preg_replace('/[^a-z0-9]+/i', ' ', $value) ?? '';
                return trim(preg_replace('/\s+/', ' ', $value) ?? '');
            };

            $boardingInput = $normaliseChoice($values['boarding_type'] ?? 'day');
            $boarding = match ($boardingInput) {
                '', 'day', 'day only', 'day school' => 'day',
                'boarding', 'boarding only', 'boarding school', 'full boarding' => 'boarding',
                'mixed', 'both', 'day and boarding', 'day boarding', 'day plus boarding', 'mixed day and boarding' => 'mixed',
                default => str_replace(' ', '_', $boardingInput),
            };

            $genderInput = $normaliseChoice($values['gender_policy'] ?? 'mixed');
            $gender = match ($genderInput) {
                '', 'mixed', 'both', 'mixed boys and girls', 'boys and girls' => 'mixed',
                'boys', 'boys only', 'male' => 'boys',
                'girls', 'girls only', 'female' => 'girls',
                default => str_replace(' ', '_', $genderInput),
            };

            $optional = function (string $key) use ($values): ?string {
                $value = trim((string) ($values[$key] ?? ''));

                return $value === '' ? null : $value;
            };

            $ownerDetails = [
                'name' => $ownerName,
                'email' => $ownerEmail,
                'phone' => $ownerPhone,
            ];
            if ($ownerEmail !== '' && filter_var($ownerEmail, FILTER_VALIDATE_EMAIL)) {
                $existingOwner = User::query()->whereRaw('LOWER(email) = ?', [$ownerEmail])->first();
                if ($existingOwner && $existingOwner->user_type !== 'school_owner') {
                    $errors[] = 'Owner Email already belongs to a non-school-owner account. Use a school-owner account or another email.';
                } elseif ($existingOwner && (in_array($existingOwner->status, ['suspended', 'banned'], true) || ($existingOwner->status === 'inactive' && ! $existingOwner->owner_invitation_pending))) {
                    $errors[] = 'The selected school-owner account is inactive or restricted. Reactivate it before importing this school.';
                }
            }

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
                $curriculum = Curriculum::query()
                    ->where('is_active', true)
                    ->where(fn ($query) => $query
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($curriculumName)])
                        ->orWhereRaw('LOWER(abbreviation) = ?', [mb_strtolower($curriculumName)]))
                    ->first();

                if (! $curriculum) {
                    $errors[] = 'Curriculum "'.$curriculumName.'" does not match an existing curriculum.';
                    continue;
                }

                $curriculumIds[] = (int) $curriculum->id;
            }

            $duplicateCandidates = [];
            if ($district && $name !== '') {
                $identities = app(SchoolIdentityService::class);
                $duplicateCandidates = $identities->findMatches([
                    'name' => $name,
                    'district_id' => $district->id,
                    'sub_county_id' => $subCounty?->id,
                    'registration_number' => $data['registration_number'] ?? null,
                    'phone' => $data['phone'] ?? null,
                ]);

                $duplicateKey = $identities->normalizeName($name).'|'.$district->id;
                if (isset($seenInFile[$duplicateKey])) {
                    $duplicateCandidates[] = [
                        'id' => null,
                        'name' => $seenInFile[$duplicateKey]['school_name'],
                        'match_score' => 100,
                        'confidence' => 'high',
                        'source' => 'same_import_file',
                        'row_number' => $seenInFile[$duplicateKey]['row_number'],
                        'reasons' => ['Same normalized name and district as an earlier row in this file'],
                    ];
                }
                $seenInFile[$duplicateKey] = [
                    'row_number' => $rowNumber,
                    'school_name' => $name,
                ];
            }

            $decision = (string) ($duplicateDecisions[(string) $rowNumber] ?? '');
            $decision = in_array($decision, ['skip', 'create_separately'], true) ? $decision : '';
            $skipped = $decision === 'skip';
            $unresolvedDuplicate = $duplicateCandidates !== [] && $decision === '';

            $prepared[] = [
                'row_number' => $rowNumber,
                'school_name' => $name,
                'district' => $districtName,
                'county' => $countyName,
                'subcounty' => $subCountyName,
                'parish' => $parishName,
                'school_type' => $typeName,
                'owner' => $ownerDetails,
                'errors' => array_values(array_unique($errors)),
                'duplicate_candidates' => $duplicateCandidates,
                'duplicate_decision' => $decision,
                'duplicate_unresolved' => $unresolvedDuplicate,
                'skipped' => $skipped,
                'ready' => $errors === [] && ! $unresolvedDuplicate && ! $skipped,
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
     * @param  array<int, array{row_number:int, school_name:string, district:string, county:string, subcounty:string, parish:string, school_type:string, errors:array<int,string>, ready:bool}>  $rows
     * @return array<string, mixed>
     */
    private function summarise(array $rows): array
    {
        $ready = count(array_filter($rows, fn ($row) => $row['ready']));
        $errors = count(array_filter($rows, fn ($row) => $row['errors'] !== []));
        $duplicates = count(array_filter($rows, fn ($row) => $row['duplicate_candidates'] !== []));
        $unresolved = count(array_filter($rows, fn ($row) => $row['duplicate_unresolved']));
        $skipped = count(array_filter($rows, fn ($row) => $row['skipped']));

        return [
            'total_rows' => count($rows),
            'ready_rows' => $ready,
            'error_rows' => $errors,
            'duplicate_rows' => $duplicates,
            'unresolved_duplicate_rows' => $unresolved,
            'skipped_rows' => $skipped,
            'rows' => array_map(fn ($row) => [
                'row_number' => $row['row_number'],
                'school_name' => $row['school_name'],
                'district' => $row['district'],
                'county' => $row['county'],
                'subcounty' => $row['subcounty'],
                'parish' => $row['parish'],
                'school_type' => $row['school_type'],
                'owner_name' => $row['owner']['name'],
                'owner_email' => $row['owner']['email'],
                'owner_account_action' => User::query()->whereRaw('LOWER(email) = ?', [$row['owner']['email']])->where('user_type', 'school_owner')->exists()
                    ? 'Link existing account'
                    : 'Create account and send invitation',
                'errors' => $row['errors'],
                'duplicate_candidates' => $row['duplicate_candidates'],
                'duplicate_decision' => $row['duplicate_decision'],
                'skipped' => $row['skipped'],
                'ready' => $row['ready'],
            ], $rows),
        ];
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SchoolIdentityService
{
    public function normalizeName(?string $value): string
    {
        $value = Str::ascii(mb_strtolower(trim((string) $value)));
        $value = str_replace(['&', '+'], ' and ', $value);
        $value = preg_replace('/[^a-z0-9]+/i', ' ', $value) ?? '';
        return trim(preg_replace('/\s+/', ' ', $value) ?? '');
    }

    public function normalizeRegistration(?string $value): string
    {
        return strtoupper(preg_replace('/[^a-z0-9]+/i', '', Str::ascii(trim((string) $value))) ?? '');
    }

    public function normalizePhone(?string $value): string
    {
        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';
        if (str_starts_with($digits, '256') && strlen($digits) >= 11) {
            $digits = '0'.substr($digits, 3);
        }
        return $digits;
    }

    /** @param array<string|int, array<string, mixed>> $identities */
    public function findMatchesBatch(array $identities, int $limit = 12): array
    {
        $result = [];
        $districtIds = [];
        $registrations = [];
        foreach ($identities as $key => $identity) {
            $result[$key] = [];
            if (filled($identity['district_id'] ?? null)) $districtIds[] = (int) $identity['district_id'];
            $registration = $this->normalizeRegistration($identity['registration_number'] ?? null);
            if ($registration !== '') $registrations[] = $registration;
        }
        $districtIds = array_values(array_unique($districtIds));
        $registrations = array_values(array_unique($registrations));
        if ($districtIds === [] && $registrations === []) return $result;

        $fields = [
            'id', 'name', 'district_id', 'sub_county_id', 'type_id',
            'registration_number', 'phone', 'email', 'website', 'whatsapp',
            'address', 'town', 'tagline', 'description', 'founded_year',
            'student_count_approx', 'status', 'verification_status',
        ];
        foreach (['county_id', 'parish_id', 'deleted_at', 'archived_at', 'merged_into_id'] as $field) {
            if (Schema::hasColumn('schools', $field)) $fields[] = $field;
        }

        $query = DB::table('schools')->select($fields)->where(function ($q) use ($districtIds, $registrations) {
            if ($districtIds !== []) $q->whereIn('district_id', $districtIds);
            if ($registrations !== []) {
                $placeholders = implode(',', array_fill(0, count($registrations), '?'));
                $raw = "regexp_replace(upper(coalesce(registration_number, '')), '[^A-Z0-9]', '', 'g') IN ({$placeholders})";
                $districtIds !== [] ? $q->orWhereRaw($raw, $registrations) : $q->whereRaw($raw, $registrations);
            }
        });
        if (Schema::hasColumn('schools', 'merged_into_id')) $query->whereNull('merged_into_id');
        $schools = $query->get();
        if ($schools->isEmpty()) return $result;

        $districts = DB::table('districts')->whereIn('id', $schools->pluck('district_id')->unique()->all())->pluck('name', 'id')->all();
        $counties = Schema::hasTable('counties') && Schema::hasColumn('schools', 'county_id')
            ? DB::table('counties')->whereIn('id', $schools->pluck('county_id')->filter()->unique()->all())->pluck('name', 'id')->all() : [];
        $subCounties = DB::table('sub_counties')->whereIn('id', $schools->pluck('sub_county_id')->filter()->unique()->all())->pluck('name', 'id')->all();
        $parishes = Schema::hasTable('parishes') && Schema::hasColumn('schools', 'parish_id')
            ? DB::table('parishes')->whereIn('id', $schools->pluck('parish_id')->filter()->unique()->all())->pluck('name', 'id')->all() : [];
        $types = DB::table('school_types')->whereIn('id', $schools->pluck('type_id')->filter()->unique()->all())->pluck('name', 'id')->all();

        $candidates = [];
        $byRegistration = [];
        $byNameDistrict = [];
        $byFirstWord = [];
        $byPhone = [];
        foreach ($schools as $school) {
            $candidate = [
                'id' => (int) $school->id,
                'name' => (string) $school->name,
                'district_id' => (int) $school->district_id,
                'county_id' => isset($school->county_id) ? (int) $school->county_id : null,
                'sub_county_id' => $school->sub_county_id !== null ? (int) $school->sub_county_id : null,
                'parish_id' => isset($school->parish_id) ? (int) $school->parish_id : null,
                'registration_number' => $school->registration_number,
                'phone' => $school->phone,
                'status' => $school->status,
                'verification_status' => $school->verification_status,
                'district' => $districts[$school->district_id] ?? null,
                'county' => isset($school->county_id) ? ($counties[$school->county_id] ?? null) : null,
                'subcounty' => $subCounties[$school->sub_county_id] ?? null,
                'parish' => isset($school->parish_id) ? ($parishes[$school->parish_id] ?? null) : null,
                'school_type' => $school->type_id !== null ? ($types[$school->type_id] ?? null) : null,
                'type_id' => $school->type_id !== null ? (int) $school->type_id : null,
                'email' => $school->email ?? null,
                'website' => $school->website ?? null,
                'whatsapp' => $school->whatsapp ?? null,
                'address' => $school->address ?? null,
                'town' => $school->town ?? null,
                'tagline' => $school->tagline ?? null,
                'description' => $school->description ?? null,
                'founded_year' => $school->founded_year ?? null,
                'student_count_approx' => $school->student_count_approx ?? null,
                'is_archived' => (isset($school->deleted_at) && $school->deleted_at !== null) || (isset($school->archived_at) && $school->archived_at !== null),
            ];
            $candidates[$candidate['id']] = $candidate;
            $registration = $this->normalizeRegistration($candidate['registration_number']);
            if ($registration !== '') $byRegistration[$registration][] = $candidate['id'];
            $name = $this->normalizeName($candidate['name']);
            if ($name !== '') {
                $byNameDistrict[$candidate['district_id'].'|'.$name][] = $candidate['id'];
                $first = strtok($name, ' ');
                if ($first !== false) $byFirstWord[$candidate['district_id'].'|'.$first][] = $candidate['id'];
            }
            $phone = $this->normalizePhone($candidate['phone']);
            if ($phone !== '') $byPhone[$candidate['district_id'].'|'.$phone][] = $candidate['id'];
        }

        foreach ($identities as $key => $identity) {
            $name = $this->normalizeName($identity['name'] ?? null);
            $registration = $this->normalizeRegistration($identity['registration_number'] ?? null);
            $phone = $this->normalizePhone($identity['phone'] ?? null);
            $districtId = filled($identity['district_id'] ?? null) ? (int) $identity['district_id'] : null;
            $candidateIds = [];
            if ($registration !== '') $candidateIds = array_merge($candidateIds, $byRegistration[$registration] ?? []);
            if ($districtId && $name !== '') {
                $candidateIds = array_merge($candidateIds, $byNameDistrict[$districtId.'|'.$name] ?? []);
                $first = strtok($name, ' ');
                if ($first !== false) $candidateIds = array_merge($candidateIds, $byFirstWord[$districtId.'|'.$first] ?? []);
            }
            if ($districtId && $phone !== '') $candidateIds = array_merge($candidateIds, $byPhone[$districtId.'|'.$phone] ?? []);

            $matches = [];
            foreach (array_unique($candidateIds) as $candidateId) {
                $candidate = $candidates[$candidateId] ?? null;
                if (! $candidate) continue;
                $score = $this->score($identity, $candidate);
                if ($score['score'] < 60) continue;
                $matches[] = [
                    'id' => $candidate['id'], 'name' => $candidate['name'],
                    'district_id' => $candidate['district_id'],
                    'district' => $candidate['district'], 'county' => $candidate['county'],
                    'subcounty' => $candidate['subcounty'], 'parish' => $candidate['parish'],
                    'type_id' => $candidate['type_id'],
                    'registration_number' => $candidate['registration_number'],
                    'phone' => $candidate['phone'], 'email' => $candidate['email'] ?? null,
                    'website' => $candidate['website'] ?? null, 'whatsapp' => $candidate['whatsapp'] ?? null,
                    'address' => $candidate['address'] ?? null, 'town' => $candidate['town'] ?? null,
                    'tagline' => $candidate['tagline'] ?? null, 'description' => $candidate['description'] ?? null,
                    'founded_year' => $candidate['founded_year'] ?? null,
                    'student_count_approx' => $candidate['student_count_approx'] ?? null,
                    'location' => implode(' · ', array_filter([$candidate['parish'], $candidate['subcounty'], $candidate['county'], $candidate['district']])),
                    'school_type' => $candidate['school_type'], 'status' => $candidate['status'],
                    'verification_status' => $candidate['verification_status'],
                    'is_archived' => $candidate['is_archived'],
                    'match_score' => $score['score'],
                    'confidence' => $score['score'] >= 90 ? 'high' : ($score['score'] >= 75 ? 'possible' : 'low'),
                    'reasons' => $score['reasons'],
                ];
            }
            usort($matches, fn ($a, $b) => $b['match_score'] <=> $a['match_score']);
            $result[$key] = array_slice($matches, 0, max(1, min($limit, 50)));
        }
        return $result;
    }

    public function findMatches(array $identity, ?int $excludeId = null, int $limit = 12): array
    {
        $matches = $this->findMatchesBatch(['single' => $identity], $limit)['single'] ?? [];
        return array_values(array_filter($matches, fn ($match) => $excludeId === null || (int) $match['id'] !== $excludeId));
    }

    private function score(array $identity, array $candidate): array
    {
        $name = $this->normalizeName($identity['name'] ?? null);
        $other = $this->normalizeName($candidate['name'] ?? null);
        $reg = $this->normalizeRegistration($identity['registration_number'] ?? null);
        $otherReg = $this->normalizeRegistration($candidate['registration_number'] ?? null);
        $phone = $this->normalizePhone($identity['phone'] ?? null);
        $otherPhone = $this->normalizePhone($candidate['phone'] ?? null);
        $district = filled($identity['district_id'] ?? null) && (int) $identity['district_id'] === $candidate['district_id'];
        $subcounty = filled($identity['sub_county_id'] ?? null) && $candidate['sub_county_id'] !== null
            && (int) $identity['sub_county_id'] === $candidate['sub_county_id'];
        $parish = filled($identity['parish_id'] ?? null) && $candidate['parish_id'] !== null
            && (int) $identity['parish_id'] === $candidate['parish_id'];
        $differentLocality = $district && (
            (filled($identity['sub_county_id'] ?? null) && $candidate['sub_county_id'] !== null && ! $subcounty)
            || (filled($identity['parish_id'] ?? null) && $candidate['parish_id'] !== null && ! $parish)
        );
        $score = 0;
        $reasons = [];
        if ($reg !== '' && $otherReg !== '' && $reg === $otherReg) {
            $score = 100;
            $reasons[] = 'Same registration number';
        }
        if ($name !== '' && $other !== '' && $district) {
            if ($name === $other) {
                $score = max($score, $differentLocality ? 72 : ($parish ? 99 : ($subcounty ? 97 : 92)));
                $reasons[] = $differentLocality
                    ? 'Same name and District, but a different verified Subcounty or Parish'
                    : 'Same normalized school name in the same District';
            } else {
                similar_text($name, $other, $similarity);
                $similarity = (int) round($similarity);
                if ($similarity >= 78) {
                    $score = max($score, $similarity >= 88 ? $similarity : (int) round($similarity * .9));
                    $reasons[] = 'Similar school name in the same District ('.$similarity.'%)';
                }
            }
        }
        if ($phone !== '' && $otherPhone !== '' && $phone === $otherPhone && $district) {
            // A shared contact is supporting evidence, not proof of identity.
            // In particular, a different verified locality lowers its weight.
            $score = max($score, $differentLocality ? 78 : 88);
            $reasons[] = 'Same telephone number in the same District';
        }
        return ['score' => $score, 'reasons' => array_values(array_unique($reasons))];
    }
}

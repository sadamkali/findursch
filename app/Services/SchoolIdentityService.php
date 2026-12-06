<?php

namespace App\\Services;

use App\\Models\\School;
use Illuminate\\Support\\Str;

class SchoolIdentityService
{
    public function normalizeName(?string $value): string
    {
        $value = Str::ascii(mb_strtolower(trim((string) $value)));
        $value = str_replace(['&', '+'], ' and ', $value);
        $value = preg_replace('/[^a-z0-9]+/i', ' ', $value) ?? '';

        return trim(preg_replace('/\\s+/', ' ', $value) ?? '');
    }

    public function normalizeRegistration(?string $value): string
    {
        return strtoupper(preg_replace('/[^a-z0-9]+/i', '', Str::ascii(trim((string) $value))) ?? '');
    }

    public function normalizePhone(?string $value): string
    {
        $digits = preg_replace('/\\D+/', '', (string) $value) ?? '';
        if (str_starts_with($digits, '256') && strlen($digits) >= 11) {
            $digits = '0'.substr($digits, 3);
        }

        return $digits;
    }

    public function findMatches(array $identity, ?int $excludeId = null, int $limit = 12): array
    {
        $name = $this->normalizeName($identity['name'] ?? null);
        $registration = $this->normalizeRegistration($identity['registration_number'] ?? null);
        $phone = $this->normalizePhone($identity['phone'] ?? null);
        $districtId = filled($identity['district_id'] ?? null) ? (int) $identity['district_id'] : null;
        $subCountyId = filled($identity['sub_county_id'] ?? null) ? (int) $identity['sub_county_id'] : null;

        if ($name === '' && $registration === '' && $phone === '') return [];
        if ($districtId === null && $registration === '') return [];

        $query = School::withTrashed()
            ->select(['id','name','slug','normalized_name','district_id','sub_county_id','type_id',
                'registration_number','phone','status','verification_status','deleted_at','archived_at','merged_into_id'])
            ->with(['district:id,name','subCounty:id,name','type:id,name'])
            ->where(function ($q) use ($districtId,$registration,$phone) {
                if ($districtId) $q->where('district_id',$districtId);
                if ($registration !== '') {
                    $q->orWhereRaw("regexp_replace(upper(coalesce(registration_number, '')), '[^A-Z0-9]', '', 'g') = ?",[$registration]);
                }
                if ($phone !== '' && $districtId) {
                    $q->orWhere(function ($p) use ($districtId,$phone) {
                        $p->where('district_id',$districtId)
                          ->whereRaw("regexp_replace(coalesce(phone, ''), '[^0-9]', '', 'g') = ?",[$phone]);
                    });
                }
            })
            ->when($excludeId,fn($q)=>$q->where('id','<>',$excludeId))
            ->limit(3000);

        $matches=[];
        foreach ($query->get() as $school) {
            $candidateName=$this->normalizeName($school->name);
            $candidateRegistration=$this->normalizeRegistration($school->registration_number);
            $candidatePhone=$this->normalizePhone($school->phone);
            $sameDistrict=$districtId !== null && (int)$school->district_id===$districtId;
            $sameSubCounty=$subCountyId !== null && (int)$school->sub_county_id===$subCountyId;
            $similarity=0;
            if($name!=='' && $candidateName!=='') {
                similar_text($name,$candidateName,$pct);
                $similarity=(int)round($pct);
                $len=max(strlen($name),strlen($candidateName));
                if($len>0 && $len<=255) {
                    $similarity=max($similarity,(int)round((1-(levenshtein($name,$candidateName)/$len))*100));
                }
            }
            $score=0; $reasons=[];
            if($registration!=='' && $candidateRegistration!=='' && $registration===$candidateRegistration) {
                $score=100; $reasons[]='Same registration number';
            }
            if($candidateName!=='' && $candidateName===$name && ($sameDistrict||$sameSubCounty)) {
                $score=max($score,$sameSubCounty?99:98); $reasons[]='Same normalized school name in the same district';
            } elseif($similarity>=72 && $sameDistrict) {
                $score=max($score,$similarity>=85?$similarity:(int)round($similarity*.9));
                $reasons[]='Similar school name in the same district ('.$similarity.'%)';
            }
            if($phone!=='' && $candidatePhone!=='' && $phone===$candidatePhone && $sameDistrict) {
                $score=max($score,90); $reasons[]='Same telephone number in the same district';
            }
            if($score<60) continue;
            $matches[]=[
                'id'=>(int)$school->id,'name'=>$school->name,'slug'=>$school->slug,
                'district'=>$school->district?->name,'subcounty'=>$school->subCounty?->name,
                'school_type'=>$school->type?->name,'status'=>$school->status,
                'verification_status'=>$school->verification_status,
                'is_archived'=>$school->trashed(),'merged_into_id'=>$school->merged_into_id,
                'match_score'=>$score,'confidence'=>$score>=90?'high':($score>=75?'possible':'low'),
                'reasons'=>array_values(array_unique($reasons)),
            ];
        }
        usort($matches,fn($a,$b)=>$b['match_score']<=>$a['match_score']);
        return array_slice($matches,0,max(1,min($limit,50)));
    }
}

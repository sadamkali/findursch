<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SchoolSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $cover = $this->getFirstMediaUrl('cover');
        $logo = $this->getFirstMediaUrl('logo');

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'tagline' => $this->tagline,
            'type' => $this->whenLoaded('type', fn () => [
                'id' => $this->type->id,
                'name' => $this->type->name,
                'slug' => $this->type->slug,
            ]),
            'location' => [
                'district' => $this->whenLoaded('district', fn () => $this->district->name),
                'region' => $this->whenLoaded('district', fn () => $this->district->region?->name),
            ],
            'image' => [
                'cover_url' => $cover !== '' ? $cover : null,
                'logo_url' => $logo !== '' ? $logo : null,
            ],
            'boarding_type' => $this->boarding_type,
            'gender_policy' => $this->gender_policy,
            'admissions_open' => (bool) $this->admissions_open,
            'curricula' => $this->whenLoaded('curricula', fn () => $this->curricula->map(fn ($curriculum) => [
                'id' => $curriculum->id,
                'name' => $curriculum->name,
                'abbreviation' => $curriculum->abbreviation,
            ])->values()),
            'estimated_fees' => [
                'from' => $this->fees_from !== null ? (float) $this->fees_from : null,
                'to' => $this->fees_to !== null ? (float) $this->fees_to : null,
                'currency' => 'UGX',
            ],
            'rating' => [
                'average' => (float) ($this->rating_average ?? 0),
                'reviews_count' => (int) ($this->reviews_count ?? 0),
            ],
            'verified' => $this->verification_status === 'verified',
        ];
    }
}

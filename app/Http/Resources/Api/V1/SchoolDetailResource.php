<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SchoolDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $cover = $this->getFirstMediaUrl('cover');
        $logo = $this->getFirstMediaUrl('logo');
        $badge = $this->getFirstMediaUrl('badge');

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'tagline' => $this->tagline,
            'description' => $this->description,
            'founded_year' => $this->founded_year,
            'type' => $this->whenLoaded('type', fn () => [
                'id' => $this->type->id,
                'name' => $this->type->name,
                'slug' => $this->type->slug,
            ]),
            'location' => [
                'address' => $this->address,
                'town' => $this->town,
                'district' => $this->whenLoaded('district', fn () => $this->district->name),
                'region' => $this->whenLoaded('district', fn () => $this->district->region?->name),
                'county' => $this->whenLoaded('county', fn () => $this->county?->name),
                'sub_county' => $this->whenLoaded('subCounty', fn () => $this->subCounty?->name),
                'parish' => $this->whenLoaded('parish', fn () => $this->parish?->name),
                'nearest_landmark' => $this->nearest_landmark,
                'maps_url' => $this->maps_url,
                'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
                'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            ],
            'contact' => [
                'phone' => $this->phone,
                'whatsapp' => $this->whatsapp,
                'email' => $this->email,
                'website' => $this->website,
                'facebook_url' => $this->facebook_url,
                'instagram_url' => $this->instagram_url,
            ],
            'ownership' => $this->ownership,
            'religious_affiliation' => $this->religious_affiliation,
            'boarding_type' => $this->boarding_type,
            'gender_policy' => $this->gender_policy,
            'student_count_approx' => $this->student_count_approx,
            'admissions' => $this->when(
                in_array($this->activeSubscription?->plan?->slug, ['standard', 'premium'], true),
                [
                    'open' => (bool) $this->admissions_open,
                    'classes' => $this->admission_classes,
                    'deadline' => $this->admission_deadline?->toDateString(),
                    'contact' => $this->admissions_contact,
                    'requirements' => $this->admission_requirements,
                    'how_to_apply' => $this->how_to_apply,
                ]
            ),
            'estimated_fees' => [
                'from' => $this->fees_from !== null ? (float) $this->fees_from : null,
                'to' => $this->fees_to !== null ? (float) $this->fees_to : null,
                'currency' => 'UGX',
            ],
            'curricula' => $this->whenLoaded('curricula', fn () => $this->curricula->map(fn ($curriculum) => [
                'id' => $curriculum->id,
                'name' => $curriculum->name,
                'slug' => $curriculum->slug,
                'abbreviation' => $curriculum->abbreviation,
            ])->values()),
            'programmes' => $this->whenLoaded('programs', fn () => $this->programs->map(fn ($program) => [
                'id' => $program->id,
                'name' => $program->name,
                'level' => $program->level,
                'duration' => $program->duration,
                'description' => $program->description,
                'curriculum' => $program->curriculum ? [
                    'id' => $program->curriculum->id,
                    'name' => $program->curriculum->name,
                    'abbreviation' => $program->curriculum->abbreviation,
                ] : null,
            ])->values()),
            'facilities' => $this->whenLoaded('facilities', fn () => $this->facilities->map(fn ($facility) => [
                'id' => $facility->id,
                'name' => $facility->name,
                'category' => $facility->category,
                'icon' => $facility->icon,
            ])->values()),
            'images' => [
                'cover_url' => $cover !== '' ? $cover : null,
                'logo_url' => $logo !== '' ? $logo : null,
                'badge_url' => $badge !== '' ? $badge : null,
                'gallery' => $this->getMedia('gallery')->map(fn ($media) => [
                    'url' => $media->getUrl(),
                    'alt' => $this->name.' school photograph',
                ])->values(),
            ],
            'rating' => [
                'average' => (float) ($this->rating_average ?? 0),
                'reviews_count' => (int) ($this->reviews_count ?? 0),
            ],
            'verified' => $this->verification_status === 'verified',
            'is_featured' => (bool) $this->is_featured,
        ];
    }
}

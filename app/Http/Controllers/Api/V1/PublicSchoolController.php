<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\SchoolDetailResource;
use App\Http\Resources\Api\V1\SchoolSummaryResource;
use App\Http\Resources\Api\V1\SchoolTypeResource;
use App\Models\Curriculum;
use App\Models\District;
use App\Models\Region;
use App\Models\School;
use App\Models\SchoolType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublicSchoolController extends Controller
{
    public function schoolTypes(): JsonResponse
    {
        $types = SchoolType::query()
            ->where('is_active', true)
            ->whereHas('schools', fn (Builder $schools) => $schools->publiclyVisible())
            ->withCount([
                'schools as public_listing_count' => fn (Builder $schools) => $schools->publiclyVisible(),
            ])
            ->orderBy('order')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => SchoolTypeResource::collection($types),
        ]);
    }

    public function filters(): JsonResponse
    {
        $publicSchools = fn (Builder $schools) => $schools->publiclyVisible();

        $types = SchoolType::query()
            ->where('is_active', true)
            ->whereHas('schools', $publicSchools)
            ->withCount(['schools as public_listing_count' => $publicSchools])
            ->orderBy('order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'icon', 'description', 'order', 'is_active']);

        $regions = Region::query()
            ->whereHas('districts.schools', $publicSchools)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $districts = District::query()
            ->whereHas('schools', $publicSchools)
            ->with('region:id,name,slug')
            ->orderBy('name')
            ->get(['id', 'region_id', 'name', 'slug']);

        $curricula = Curriculum::query()
            ->where('is_active', true)
            ->whereHas('schools', $publicSchools)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'abbreviation']);

        return response()->json([
            'data' => [
                'school_types' => SchoolTypeResource::collection($types),
                'regions' => $regions->map(fn (Region $region) => [
                    'id' => $region->id,
                    'name' => $region->name,
                    'slug' => $region->slug,
                ])->values(),
                'districts' => $districts->map(fn (District $district) => [
                    'id' => $district->id,
                    'name' => $district->name,
                    'slug' => $district->slug,
                    'region' => $district->region ? [
                        'id' => $district->region->id,
                        'name' => $district->region->name,
                        'slug' => $district->region->slug,
                    ] : null,
                ])->values(),
                'curricula' => $curricula->map(fn (Curriculum $curriculum) => [
                    'id' => $curriculum->id,
                    'name' => $curriculum->name,
                    'slug' => $curriculum->slug,
                    'abbreviation' => $curriculum->abbreviation,
                ])->values(),
            ],
        ]);
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'integer', Rule::exists('school_types', 'id')->where('is_active', true)],
            'district' => ['nullable', 'integer', 'exists:districts,id'],
            'region' => ['nullable', 'integer', 'exists:regions,id'],
            'curriculum' => ['nullable', 'integer', Rule::exists('curricula', 'id')->where('is_active', true)],
            'boarding' => ['nullable', Rule::in(['day', 'boarding', 'mixed'])],
            'admissions_open' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['newest', 'featured', 'name', 'rating'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = School::query()
            ->publiclyVisible()
            ->with([
                'type:id,name,slug,icon',
                'district:id,region_id,name,slug',
                'district.region:id,name,slug',
                'curricula:id,name,slug,abbreviation',
                'media',
            ]);

        if (filled($filters['q'] ?? null)) {
            $term = '%'.mb_strtolower(trim($filters['q'])).'%';
            $query->where(function (Builder $search) use ($term) {
                $search
                    ->whereRaw('LOWER(schools.name) LIKE ?', [$term])
                    ->orWhereRaw("LOWER(COALESCE(schools.tagline, '')) LIKE ?", [$term])
                    ->orWhereRaw("LOWER(COALESCE(schools.description, '')) LIKE ?", [$term])
                    ->orWhereHas('district', fn (Builder $district) => $district->whereRaw('LOWER(name) LIKE ?', [$term]));
            });
        }

        if (isset($filters['type'])) {
            $query->where('type_id', (int) $filters['type']);
        }

        if (isset($filters['district'])) {
            $query->where('district_id', (int) $filters['district']);
        }

        if (isset($filters['region'])) {
            $query->whereHas('district', fn (Builder $district) => $district->where('region_id', (int) $filters['region']));
        }

        if (isset($filters['curriculum'])) {
            $query->whereHas('curricula', fn (Builder $curriculum) => $curriculum->where('curricula.id', (int) $filters['curriculum']));
        }

        if (isset($filters['boarding'])) {
            $query->where('boarding_type', $filters['boarding']);
        }

        if (filter_var($filters['admissions_open'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $query->where('admissions_open', true);
        }

        match ($filters['sort'] ?? 'newest') {
            'featured' => $query->orderByDesc('is_featured')->latest('created_at'),
            'name' => $query->orderBy('name'),
            'rating' => $query->orderByDesc('rating_average')->latest('created_at'),
            default => $query->latest('created_at'),
        };

        $schools = $query
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->appends($request->query());

        return SchoolSummaryResource::collection($schools);
    }

    public function show(string $slug): SchoolDetailResource
    {
        $school = School::query()
            ->publiclyVisible()
            ->where('slug', $slug)
            ->with([
                'type:id,name,slug,icon',
                'district:id,region_id,name,slug',
                'district.region:id,name,slug',
                'county:id,name,slug,district_id',
                'subCounty:id,name,slug,district_id,county_id',
                'parish:id,name,slug,sub_county_id',
                'curricula:id,name,slug,abbreviation',
                'programs' => fn (Builder $programs) => $programs->where('is_active', true)->orderBy('name'),
                'programs.curriculum:id,name,slug,abbreviation',
                'facilities' => fn (Builder $facilities) => $facilities->where('is_active', true)->orderBy('category')->orderBy('name'),
                'media',
            ])
            ->firstOrFail();

        // Exact application fees and internal owner/moderation fields are deliberately
        // excluded from the public API resource.
        return new SchoolDetailResource($school);
    }
}

<?php

namespace App\Livewire\Home;

use App\Models\Article;
use App\Models\District;
use App\Models\JobListing;
use App\Models\Review;
use App\Models\School;
use App\Models\SchoolPost;
use App\Models\SchoolType;
use App\Models\SchoolVideo;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class HomePage extends Component
{
    public function render()
    {
        $publicSchools = School::query()->publiclyVisible();

        $curationSettings = Setting::query()
            ->whereIn('key', ['homepage_school_selection_mode', 'homepage_featured_school_ids', 'homepage_categories_mode', 'homepage_category_ids'])
            ->pluck('value', 'key');
        $schoolSelectionMode = ($curationSettings['homepage_school_selection_mode'] ?? 'featured') === 'manual' ? 'manual' : 'featured';
        $manualSchoolIds = collect(json_decode((string) ($curationSettings['homepage_featured_school_ids'] ?? '[]'), true) ?: [])
            ->filter(fn ($id) => is_numeric($id) && (int) $id > 0)->map(fn ($id) => (int) $id)->unique()->take(8)->values();

        if ($schoolSelectionMode === 'manual') {
            $selectedSchools = (clone $publicSchools)->with(['district', 'type', 'curricula', 'media'])->whereIn('id', $manualSchoolIds)->get()->keyBy('id');
            $curatedSchools = $manualSchoolIds->map(fn ($id) => $selectedSchools->get($id))->filter()->values();
        } else {
            $curatedSchools = (clone $publicSchools)->with(['district', 'type', 'curricula', 'media'])
                ->where('is_featured', true)
                ->where(fn (Builder $query) => $query->whereNull('featured_until')->orWhereDate('featured_until', '>=', today()))
                ->orderByRaw('CASE WHEN featured_until IS NULL THEN 1 ELSE 0 END')
                ->orderByDesc('featured_until')->latest('created_at')->limit(8)->get();
            // Keep the homepage populated until schools have been deliberately marked Featured.
            if ($curatedSchools->isEmpty()) {
                $curatedSchools = (clone $publicSchools)->with(['district', 'type', 'curricula', 'media'])->latest('created_at')->limit(8)->get();
            }
        }

        $featuredSchools = $curatedSchools->take(6)->values();
        $spotlightSchool = $curatedSchools->get(6);
        $insightSpotlightSchool = $curatedSchools->get(7);

        $schoolTypes = SchoolType::query()
            ->where('is_active', true)
            ->whereHas('schools', fn (Builder $schools) => $schools->publiclyVisible())
            ->withCount(['schools as public_listing_count' => fn (Builder $schools) => $schools->publiclyVisible()])
            ->orderBy('order')->get();

        $categorySelectionMode = ($curationSettings['homepage_categories_mode'] ?? 'all') === 'selected' ? 'selected' : 'all';
        $manualCategoryIds = collect(json_decode((string) ($curationSettings['homepage_category_ids'] ?? '[]'), true) ?: [])
            ->filter(fn ($id) => is_numeric($id) && (int) $id > 0)->map(fn ($id) => (int) $id)->unique()->take(20)->values();
        $homepageSchoolTypes = $schoolTypes;
        if ($categorySelectionMode === 'selected') {
            $typesById = $schoolTypes->keyBy('id');
            $homepageSchoolTypes = $manualCategoryIds->map(fn ($id) => $typesById->get($id))->filter()->values();
        }

        $categorySchoolSections = $homepageSchoolTypes
            ->map(function (SchoolType $schoolType) use ($publicSchools) {
                $schools = (clone $publicSchools)->where('type_id', $schoolType->id)
                    ->with(['district', 'type', 'curricula', 'media'])
                    ->orderByDesc('is_featured')->latest('created_at')->limit(5)->get();
                return ['type' => $schoolType, 'schools' => $schools];
            })
            ->filter(fn (array $section) => $section['schools']->count() >= 4)->values();

        $popularDistricts = District::query()
            ->whereHas('schools', fn (Builder $schools) => $schools->publiclyVisible())
            ->withCount(['schools as public_listing_count' => fn (Builder $schools) => $schools->publiclyVisible()])
            ->orderByDesc('public_listing_count')->orderBy('name')->limit(3)
            ->get(['id', 'name', 'slug', 'region_id']);

        $publishedArticles = Article::query()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true))
            ->with(['category', 'author']);

        $newsArticles = (clone $publishedArticles)
            ->where('content_type', 'news')
            ->orderByDesc('is_featured')
            ->latest('published_at')
            ->limit(6)
            ->get();

        $insightArticles = (clone $publishedArticles)
            ->whereIn('content_type', ['blog', 'article'])
            ->orderByDesc('is_featured')
            ->latest('published_at')
            ->limit(4)
            ->get();

        $partnerSchoolNews = SchoolPost::query()
            ->where('type', 'news')
            ->whereIn('status', ['approved', 'published'])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereHas('school', fn (Builder $school) => $school->publiclyVisible())
            ->with(['school.district', 'school.media'])
            ->latest('published_at')
            ->first();

        $upcomingEvents = SchoolPost::query()
            ->where('type', 'event')
            ->whereIn('status', ['approved', 'published'])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereNotNull('starts_at')
            ->where('starts_at', '>=', now())
            ->whereHas('school', fn (Builder $school) => $school->publiclyVisible())
            ->with('school.district')
            ->orderBy('starts_at')
            ->limit(3)
            ->get();

        $scholarshipCount = SchoolPost::query()
            ->where('type', 'bursary')
            ->whereIn('status', ['approved', 'published'])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(fn (Builder $open) => $open->whereNull('deadline')->orWhereDate('deadline', '>=', today()))
            ->whereHas('school', fn (Builder $school) => $school->publiclyVisible())
            ->count();

        $latestJobs = JobListing::query()
            ->publiclyVisible()
            ->orderByDesc('is_featured')
            ->latest('published_at')
            ->limit(3)
            ->get();

        $videos = SchoolVideo::query()
            ->whereIn('status', ['approved', 'published'])
            ->whereHas('school', fn (Builder $school) => $school->publiclyVisible())
            ->with('school')
            ->latest()
            ->limit(4)
            ->get();

        $reviews = Review::query()
            ->where('status', 'approved')
            ->whereHas('school', fn (Builder $school) => $school->publiclyVisible())
            ->with(['school', 'user'])
            ->latest()
            ->limit(3)
            ->get();

        return view('livewire.home.home-page', compact(
            'featuredSchools',
            'spotlightSchool',
            'insightSpotlightSchool',
            'schoolTypes',
            'homepageSchoolTypes',
            'categorySchoolSections',
            'popularDistricts',
            'newsArticles',
            'insightArticles',
            'partnerSchoolNews',
            'upcomingEvents',
            'scholarshipCount',
            'latestJobs',
            'videos',
            'reviews'
        ))->layout('layouts.app', [
            'title' => 'FindURSCH — Find the right school in Uganda',
            'description' => 'Find the right school for your child. Explore verified school profiles, current school news, events, jobs, videos and scholarship opportunities across Uganda.',
        ]);
    }
}

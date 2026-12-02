<?php

namespace Tests\Feature\Api\V1;

use App\Models\District;
use App\Models\Region;
use App\Models\School;
use App\Models\SchoolType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSchoolDiscoveryApiTest extends TestCase
{
    use RefreshDatabase;

    private Region $region;
    private District $district;
    private SchoolType $type;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->region = Region::query()->create([
            'name' => 'Central',
            'slug' => 'central',
        ]);

        $this->district = District::query()->create([
            'region_id' => $this->region->id,
            'name' => 'Kampala',
            'slug' => 'kampala',
        ]);

        $this->type = SchoolType::query()->create([
            'name' => 'Primary',
            'slug' => 'primary',
            'order' => 1,
            'is_active' => true,
        ]);

        $this->owner = User::query()->create([
            'name' => 'Test School Owner',
            'email' => 'owner@example.test',
            'password' => 'a-secure-password',
        ]);
    }

    public function test_public_school_list_only_returns_active_verified_schools(): void
    {
        $visible = $this->createSchool('Visible Primary School', 'active', 'verified');
        $this->createSchool('Pending Primary School', 'pending', 'verified');
        $this->createSchool('Unverified Primary School', 'active', 'unverified');
        $this->createSchool('Suspended Primary School', 'suspended', 'verified');

        $response = $this->getJson('/api/v1/public/schools');

        $response->assertOk()
            ->assertJsonPath('data.0.id', $visible->id)
            ->assertJsonPath('data.0.slug', $visible->slug)
            ->assertJsonCount(1, 'data')
            ->assertJsonMissing(['name' => 'Pending Primary School'])
            ->assertJsonMissing(['name' => 'Unverified Primary School'])
            ->assertJsonMissing(['name' => 'Suspended Primary School']);
    }

    public function test_school_list_supports_search_and_school_type_filters(): void
    {
        $match = $this->createSchool('Bright Future Primary', 'active', 'verified');
        $this->createSchool('Bright Future Secondary', 'active', 'verified', [
            'type_id' => SchoolType::query()->create([
                'name' => 'Secondary',
                'slug' => 'secondary',
                'order' => 2,
                'is_active' => true,
            ])->id,
        ]);
        $this->createSchool('Another Primary School', 'active', 'verified');

        $this->getJson('/api/v1/public/schools?q=Bright&type='.$this->type->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_school_list_rejects_page_sizes_above_the_api_limit(): void
    {
        $this->getJson('/api/v1/public/schools?per_page=100')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
    }

    public function test_detail_returns_only_public_school_fields_and_omits_exact_application_fee(): void
    {
        $school = $this->createSchool('Public Detail School', 'active', 'verified', [
            'application_fee' => 'UGX 25,000',
            'fees_from' => 450000,
            'fees_to' => 650000,
            'rejection_reason' => 'Internal moderation note',
            'meta_title' => 'Internal SEO title',
        ]);

        $this->getJson('/api/v1/public/schools/'.$school->slug)
            ->assertOk()
            ->assertJsonPath('data.id', $school->id)
            ->assertJsonPath('data.estimated_fees.from', 450000)
            ->assertJsonPath('data.estimated_fees.to', 650000)
            ->assertJsonMissingPath('data.application_fee')
            ->assertJsonMissingPath('data.admissions')
            ->assertJsonMissingPath('data.owner_id')
            ->assertJsonMissingPath('data.rejection_reason')
            ->assertJsonMissingPath('data.meta_title');
    }

    public function test_unpublished_school_detail_returns_not_found(): void
    {
        $school = $this->createSchool('Private Draft School', 'draft', 'unverified');

        $this->getJson('/api/v1/public/schools/'.$school->slug)
            ->assertNotFound();
    }

    public function test_filter_metadata_only_includes_categories_and_locations_with_public_schools(): void
    {
        $this->createSchool('Public Primary School', 'active', 'verified');

        Region::query()->create([
            'name' => 'Eastern',
            'slug' => 'eastern',
        ]);

        $this->getJson('/api/v1/public/filters')
            ->assertOk()
            ->assertJsonPath('data.school_types.0.slug', 'primary')
            ->assertJsonPath('data.school_types.0.public_listing_count', 1)
            ->assertJsonPath('data.regions.0.slug', 'central')
            ->assertJsonPath('data.districts.0.slug', 'kampala')
            ->assertJsonCount(1, 'data.school_types')
            ->assertJsonCount(1, 'data.regions')
            ->assertJsonCount(1, 'data.districts');
    }

    public function test_school_type_endpoint_only_includes_active_types_with_public_schools(): void
    {
        $this->createSchool('Listed Primary School', 'active', 'verified');

        SchoolType::query()->create([
            'name' => 'Inactive Type',
            'slug' => 'inactive-type',
            'order' => 3,
            'is_active' => false,
        ]);

        $this->getJson('/api/v1/public/school-types')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'primary')
            ->assertJsonPath('data.0.public_listing_count', 1);
    }

    private function createSchool(
        string $name,
        string $status,
        string $verificationStatus,
        array $overrides = []
    ): School {
        return School::query()->create(array_merge([
            'owner_id' => $this->owner->id,
            'type_id' => $this->type->id,
            'district_id' => $this->district->id,
            'name' => $name,
            'slug' => str($name)->slug(),
            'status' => $status,
            'verification_status' => $verificationStatus,
            'boarding_type' => 'day',
            'gender_policy' => 'mixed',
            'admissions_open' => false,
            'application_fee' => 'Do not expose this value',
            'fees_from' => null,
            'fees_to' => null,
        ], $overrides));
    }
}

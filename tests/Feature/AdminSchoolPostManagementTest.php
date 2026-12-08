<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminSchoolPostManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveSchool(): int
    {
        $now = now();
        $regionId = DB::table('regions')->insertGetId([
            'name' => 'Central',
            'slug' => 'central-test',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $districtId = DB::table('districts')->insertGetId([
            'region_id' => $regionId,
            'name' => 'Test District',
            'slug' => 'test-district',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $typeId = DB::table('school_types')->insertGetId([
            'name' => 'Primary',
            'slug' => 'primary-test',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return DB::table('schools')->insertGetId([
            'type_id' => $typeId,
            'district_id' => $districtId,
            'name' => 'Test Primary School',
            'slug' => 'test-primary-school',
            'status' => 'active',
            'verification_status' => 'verified',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function test_admin_can_create_and_edit_a_school_event(): void
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $schoolId = $this->createActiveSchool();

        $this->actingAs($admin)
            ->getJson('/api/admin/post-school-options/events')
            ->assertOk()
            ->assertJsonPath('data.0.id', $schoolId)
            ->assertJsonPath('data.0.name', 'Test Primary School');

        $created = $this->postJson('/api/admin/events', [
            'school_id' => $schoolId,
            'title' => 'Open Day',
            'description' => 'Meet the teachers and visit the classrooms.',
            'venue' => 'Main campus',
            'starts_at' => '2027-02-10T09:00:00Z',
            'ends_at' => '2027-02-10T13:00:00Z',
            'status' => 'draft',
        ])->assertCreated()
            ->assertJsonPath('data.type', 'event')
            ->assertJsonPath('data.title', 'Open Day');

        $postId = (int) $created->json('data.id');

        $this->patchJson('/api/admin/events/'.$postId, [
            'title' => 'Updated Open Day',
            'description' => 'Updated event information for families.',
            'venue' => 'New assembly hall',
            'status' => 'published',
        ])->assertOk()
            ->assertJsonPath('data.title', 'Updated Open Day')
            ->assertJsonPath('data.status', 'published');

        $this->assertDatabaseHas('school_posts', [
            'id' => $postId,
            'school_id' => $schoolId,
            'type' => 'event',
            'title' => 'Updated Open Day',
            'venue' => 'New assembly hall',
            'status' => 'published',
        ]);
    }

    public function test_admin_response_is_saved_on_an_enquiry_and_marks_it_responded(): void
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $schoolId = $this->createActiveSchool();

        $inquiry = Inquiry::query()->create([
            'school_id' => $schoolId,
            'parent_name' => 'Test Parent',
            'parent_email' => 'parent@example.test',
            'message' => 'Please share the admission requirements.',
            'status' => 'new',
        ]);

        $this->actingAs($admin)
            ->patchJson('/api/admin/enquiries/'.$inquiry->id, [
                'owner_response' => 'Thank you. Please contact the school office for the current admission requirements.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'responded')
            ->assertJsonPath('data.owner_response', 'Thank you. Please contact the school office for the current admission requirements.');

        $this->assertDatabaseHas('inquiries', [
            'id' => $inquiry->id,
            'status' => 'responded',
            'responded_by' => $admin->id,
        ]);
    }
}

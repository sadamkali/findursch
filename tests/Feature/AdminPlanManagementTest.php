<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPlanManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_create_and_update_a_complete_subscription_plan(): void
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $response = $this->actingAs($admin)->postJson('/api/admin/plans', [
            'name' => 'School Plus',
            'tagline' => 'More tools for growing schools',
            'description' => 'A complete plan for active school profiles.',
            'price' => 120000,
            'currency' => 'UGX',
            'duration_days' => 365,
            'billing_cycle' => 'yearly',
            'features' => ['School profile', 'Photo gallery', 'Admission information'],
            'includes_featured_slot' => true,
            'featured_slot_count' => 2,
            'is_active' => true,
            'order' => 1,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'School Plus')
            ->assertJsonPath('message', 'Plan created.');

        $planId = (int) $response->json('data.id');

        $this->patchJson('/api/admin/plans/'.$planId, [
            'price' => 150000,
            'duration_days' => 180,
            'features' => ['School profile', 'Priority support'],
            'includes_featured_slot' => false,
            'featured_slot_count' => 0,
            'order' => 2,
        ])->assertOk()->assertJsonPath('message', 'Plan updated.');

        $plan = DB::table('plans')->where('id', $planId)->first();

        $this->assertNotNull($plan);
        $this->assertSame(150000.0, (float) $plan->price);
        $this->assertSame(180, (int) $plan->duration_days);
        $this->assertSame(2, (int) $plan->order);
        $this->assertSame(['School profile', 'Priority support'], json_decode($plan->features, true));
        $this->assertFalse((bool) $plan->includes_featured_slot);
    }

    public function test_non_admin_cannot_create_subscription_plans(): void
    {
        Role::findOrCreate('parent', 'web');
        $parent = User::factory()->create();
        $parent->assignRole('parent');

        $this->actingAs($parent)->postJson('/api/admin/plans', [
            'name' => 'Unauthorized plan',
            'price' => 0,
            'currency' => 'UGX',
            'duration_days' => 30,
            'billing_cycle' => 'monthly',
            'features' => [],
            'includes_featured_slot' => false,
            'featured_slot_count' => 0,
            'is_active' => true,
            'order' => 0,
        ])->assertForbidden();

        $this->assertDatabaseMissing('plans', [
            'name' => 'Unauthorized plan',
        ]);
    }
}

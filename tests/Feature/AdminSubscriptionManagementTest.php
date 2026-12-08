<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminSubscriptionManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createSchoolAndPlan(): array
    {
        $now = now();
        $regionId = DB::table('regions')->insertGetId([
            'name' => 'Central',
            'slug' => 'central-subscription-test',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $districtId = DB::table('districts')->insertGetId([
            'region_id' => $regionId,
            'name' => 'Subscription Test District',
            'slug' => 'subscription-test-district',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $typeId = DB::table('school_types')->insertGetId([
            'name' => 'Secondary',
            'slug' => 'secondary-subscription-test',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $schoolId = DB::table('schools')->insertGetId([
            'type_id' => $typeId,
            'district_id' => $districtId,
            'name' => 'Subscription Test School',
            'slug' => 'subscription-test-school',
            'status' => 'active',
            'verification_status' => 'verified',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $planId = DB::table('plans')->insertGetId([
            'name' => 'Subscription Test Plan',
            'slug' => 'subscription-test-plan',
            'price' => 100000,
            'currency' => 'UGX',
            'duration_days' => 365,
            'billing_cycle' => 'yearly',
            'features' => json_encode(['School profile']),
            'includes_featured_slot' => false,
            'featured_slot_count' => 0,
            'is_active' => true,
            'order' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [$schoolId, $planId];
    }

    public function test_billing_manager_can_update_subscription_without_modifying_payment_records(): void
    {
        $permission = Permission::findOrCreate('admin.billing.change_plan', 'web');
        $role = Role::findOrCreate('subscription-manager', 'web');
        $role->givePermissionTo($permission);

        $manager = User::factory()->create();
        $manager->assignRole($role);
        [$schoolId, $planId] = $this->createSchoolAndPlan();

        $subscriptionId = DB::table('subscriptions')->insertGetId([
            'school_id' => $schoolId,
            'plan_id' => $planId,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'pending',
            'auto_renew' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $paymentId = DB::table('payments')->insertGetId([
            'school_id' => $schoolId,
            'subscription_id' => $subscriptionId,
            'amount' => 100000,
            'currency' => 'UGX',
            'transaction_id' => 'subscription-test-transaction',
            'status' => 'completed',
            'gateway' => 'test',
            'paid_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($manager)
            ->getJson('/api/admin/subscription-plan-options')
            ->assertOk()
            ->assertJsonPath('data.0.id', $planId);

        $this->actingAs($manager)
            ->patchJson('/api/admin/subscriptions/'.$subscriptionId, [
                'plan_id' => $planId,
                'start_date' => '2027-01-01',
                'end_date' => '2027-12-31',
                'status' => 'active',
                'auto_renew' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('message', 'Subscription updated. Payment records were not changed.');

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscriptionId,
            'status' => 'active',
            'auto_renew' => true,
            'start_date' => '2027-01-01',
            'end_date' => '2027-12-31',
        ]);
        $this->assertDatabaseHas('payments', [
            'id' => $paymentId,
            'status' => 'completed',
            'transaction_id' => 'subscription-test-transaction',
        ]);
    }

    public function test_payment_view_only_role_cannot_change_subscription(): void
    {
        $permission = Permission::findOrCreate('admin.billing.view_payments', 'web');
        $role = Role::findOrCreate('finance-viewer', 'web');
        $role->givePermissionTo($permission);

        $viewer = User::factory()->create();
        $viewer->assignRole($role);
        [$schoolId, $planId] = $this->createSchoolAndPlan();

        $subscriptionId = DB::table('subscriptions')->insertGetId([
            'school_id' => $schoolId,
            'plan_id' => $planId,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'active',
            'auto_renew' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($viewer)
            ->getJson('/api/admin/subscriptions')
            ->assertOk();

        $this->actingAs($viewer)
            ->patchJson('/api/admin/subscriptions/'.$subscriptionId, [
                'status' => 'cancelled',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscriptionId,
            'status' => 'active',
        ]);
    }
}

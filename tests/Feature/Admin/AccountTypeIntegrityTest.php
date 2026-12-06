<?php

namespace Tests\\Feature\\Admin;

use App\\Models\\User;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Spatie\\Permission\\Models\\Role;
use Tests\\TestCase;

class AccountTypeIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function administrator(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['user_type' => 'admin', 'status' => 'active'])->save();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        return $admin;
    }

    public function test_owner_cannot_be_converted_to_parent(): void
    {
        $owner = User::factory()->create();
        $owner->forceFill(['user_type' => 'school_owner', 'status' => 'active'])->save();
        $owner->assignRole(Role::findOrCreate('school_owner', 'web'));

        $this->actingAs($this->administrator())
            ->patchJson('/api/admin/owners/'.$owner->id, ['account_type' => 'parent'])
            ->assertUnprocessable();

        $this->assertSame('school_owner', $owner->fresh()->user_type);
        $this->assertTrue($owner->fresh()->hasRole('school_owner'));
        $this->assertFalse($owner->fresh()->hasRole('parent'));
    }

    public function test_parent_cannot_be_converted_to_school_owner(): void
    {
        $parent = User::factory()->create();
        $parent->forceFill(['user_type' => 'parent', 'status' => 'active'])->save();
        $parent->assignRole(Role::findOrCreate('parent', 'web'));

        $this->actingAs($this->administrator())
            ->patchJson('/api/admin/parents/'.$parent->id, ['account_type' => 'school_owner'])
            ->assertUnprocessable();

        $this->assertSame('parent', $parent->fresh()->user_type);
        $this->assertTrue($parent->fresh()->hasRole('parent'));
        $this->assertFalse($parent->fresh()->hasRole('school_owner'));
    }

    public function test_account_endpoints_are_scoped_to_their_own_account_type(): void
    {
        $owner = User::factory()->create();
        $owner->forceFill(['user_type' => 'school_owner', 'status' => 'active'])->save();

        $parent = User::factory()->create();
        $parent->forceFill(['user_type' => 'parent', 'status' => 'active'])->save();

        $admin = $this->administrator();
        $this->actingAs($admin)
            ->patchJson('/api/admin/parents/'.$owner->id, ['status' => 'suspended'])
            ->assertNotFound();
        $this->actingAs($admin)
            ->patchJson('/api/admin/owners/'.$parent->id, ['status' => 'suspended'])
            ->assertNotFound();
    }

    public function test_invitation_pending_owner_cannot_be_activated_manually(): void
    {
        $owner = User::factory()->create();
        $owner->forceFill([
            'user_type' => 'school_owner',
            'status' => 'inactive',
            'owner_invitation_pending' => true,
        ])->save();

        $this->actingAs($this->administrator())
            ->patchJson('/api/admin/owners/'.$owner->id, ['status' => 'active'])
            ->assertUnprocessable();

        $this->assertSame('inactive', $owner->fresh()->status);
        $this->assertTrue((bool) $owner->fresh()->owner_invitation_pending);
    }
}

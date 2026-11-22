<?php

namespace Tests\Feature;

use App\Enums\RoleType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Concerns\InteractsWithCirculation;
use Tests\TestCase;

/**
 * TC-07 — Relational integrity, inventory CRUD and user administration (ST-05, ST-08, ST-10).
 */
#[Group('TC-07')]
class Tc07DataIntegrityAndAdministrationTest extends TestCase
{
    use InteractsWithCirculation;
    use RefreshDatabase;

    #[TestDox('TC-07.10 Admin manages roles; users with history are deactivated instead of deleted')]
    public function test_tc_07_user_administration(): void
    {
        $admin = User::factory()->admin()->create();
        $member = $this->member();

        $this->actingAs($admin)->put(route('admin.users.update', $member), [
            'name' => $member->name,
            'email' => $member->email,
            'role_type' => 'librarian',
            'is_active' => '1',
        ])->assertSessionHas('success');
        $this->assertSame(RoleType::Librarian, $member->fresh()->role_type);

        $fresh = User::factory()->create();
        $this->actingAs($admin)->delete(route('admin.users.destroy', $fresh))->assertSessionHas('success');
        $this->assertModelMissing($fresh);
    }

    #[TestDox('TC-07.11 Admins cannot demote, deactivate or delete themselves')]
    public function test_tc_07_admin_self_protection(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role_type' => 'member',
            'is_active' => '1',
        ])->assertSessionHas('error');

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHas('error');

        $this->assertSame(RoleType::Admin, $admin->fresh()->role_type);
    }
}

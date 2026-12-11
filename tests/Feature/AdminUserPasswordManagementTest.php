<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserPasswordManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleName, ?string $displayName = null): User
    {
        $user = User::factory()->create([
            'password' => Hash::make('original-password-123'),
        ]);
        $role = Role::firstOrCreate(
            ['name' => $roleName],
            ['display_name' => $displayName ?? ucfirst($roleName)]
        );
        $user->roles()->attach($role);

        return $user;
    }

    public function test_admin_sees_change_password_action_in_users_and_roles_menu(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');
        $targetUser = $this->createUserWithRole('quality_engineer', 'Quality Engineer');

        $indexResponse = $this->actingAs($admin)->get(route('admin.users.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Change Password');
        $indexResponse->assertSee(route('admin.users.edit', $targetUser) . '#change-password', false);

        $editResponse = $this->actingAs($admin)->get(route('admin.users.edit', $targetUser));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('Change Password');
        $editResponse->assertSee(route('admin.users.password.update', $targetUser), false);
    }

    public function test_admin_can_change_another_users_password(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');
        $targetUser = $this->createUserWithRole('engineering', 'Engineering');

        $response = $this->actingAs($admin)->put(route('admin.users.password.update', $targetUser), [
            'password' => 'new-secure-password-456',
            'password_confirmation' => 'new-secure-password-456',
        ]);

        $response->assertRedirect(route('admin.users.edit', $targetUser));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $targetUser->refresh();
        $this->assertTrue(Hash::check('new-secure-password-456', $targetUser->password));
        $this->assertFalse(Hash::check('original-password-123', $targetUser->password));

        $audit = AuditEvent::where('entity_type', 'User')
            ->where('entity_id', $targetUser->id)
            ->where('action', 'password_changed_by_admin')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame($admin->id, $audit->user_id);
    }

    public function test_non_admin_cannot_change_another_users_password(): void
    {
        $nonAdmin = $this->createUserWithRole('quality_engineer', 'Quality Engineer');
        $targetUser = $this->createUserWithRole('production', 'Production');

        $response = $this->actingAs($nonAdmin)->put(route('admin.users.password.update', $targetUser), [
            'password' => 'new-secure-password-456',
            'password_confirmation' => 'new-secure-password-456',
        ]);

        $response->assertStatus(403);
        $this->assertTrue(Hash::check('original-password-123', $targetUser->refresh()->password));
    }

    public function test_guest_cannot_change_user_password(): void
    {
        $targetUser = $this->createUserWithRole('production', 'Production');

        $response = $this->put(route('admin.users.password.update', $targetUser), [
            'password' => 'new-secure-password-456',
            'password_confirmation' => 'new-secure-password-456',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('original-password-123', $targetUser->refresh()->password));
    }

    public function test_password_update_validates_confirmation_and_minimum_length(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');
        $targetUser = $this->createUserWithRole('engineering', 'Engineering');

        // Mismatch
        $mismatchResponse = $this->actingAs($admin)
            ->from(route('admin.users.edit', $targetUser))
            ->put(route('admin.users.password.update', $targetUser), [
                'password' => 'new-secure-password-456',
                'password_confirmation' => 'different-password-789',
            ]);

        $mismatchResponse->assertRedirect(route('admin.users.edit', $targetUser));
        $mismatchResponse->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('original-password-123', $targetUser->refresh()->password));

        // Too short (< 8 chars)
        $shortResponse = $this->actingAs($admin)
            ->from(route('admin.users.edit', $targetUser))
            ->put(route('admin.users.password.update', $targetUser), [
                'password' => 'short',
                'password_confirmation' => 'short',
            ]);

        $shortResponse->assertRedirect(route('admin.users.edit', $targetUser));
        $shortResponse->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('original-password-123', $targetUser->refresh()->password));
    }
}

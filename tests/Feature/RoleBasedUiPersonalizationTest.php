<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

class RoleBasedUiPersonalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_user_sidebar_hides_engineering_and_admin_links()
    {
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'production'], ['display_name' => 'Production']);
        $user->roles()->attach($role);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Work Instructions');
        $response->assertSee('Process Flows');
        
        // Assert Engineering and Admin links do NOT render for Production user
        $response->assertDontSee('href="' . route('drawings.index') . '"', false);
        $response->assertDontSee('href="' . route('admin.users.index') . '"', false);
    }

    public function test_engineer_user_sidebar_renders_engineering_links_and_hides_admin_users()
    {
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering']);
        $user->roles()->attach($role);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('href="' . route('drawings.index') . '"', false);
        $response->assertSee('href="' . route('change-requests.index') . '"', false);
        
        // Assert Admin Users & Roles link does NOT render
        $response->assertDontSee('href="' . route('admin.users.index') . '"', false);
    }

    public function test_admin_user_sidebar_renders_all_navigation_sections()
    {
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($role);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('href="' . route('drawings.index') . '"', false);
        $response->assertSee('href="' . route('ppap.index') . '"', false);
        $response->assertSee('href="' . route('approvals.index') . '"', false);
        $response->assertSee('href="' . route('admin.users.index') . '"', false);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRolePersonalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_user_sees_supplier_dashboard()
    {
        $supplierUser = User::factory()->create(['name' => 'Acme Vendor']);
        $supplierRole = Role::firstOrCreate(['name' => 'supplier'], ['display_name' => 'Supplier', 'description' => 'Supplier']);
        $supplierUser->roles()->attach($supplierRole);

        $response = $this->actingAs($supplierUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Supplier Portal Dashboard');
        $response->assertSee('Submissions Sent');
        $response->assertSee('Upload New Submission');
        $response->assertDontSee('Total Parts');
        $response->assertDontSee('Recent Audit Activity');
    }

    public function test_internal_user_sees_internal_dashboard()
    {
        $adminUser = User::factory()->create(['name' => 'Internal Admin']);
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin', 'description' => 'Admin']);
        $adminUser->roles()->attach($adminRole);

        $response = $this->actingAs($adminUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Dashboard Overview');
        $response->assertSee('Total Parts');
        $response->assertSee('Recent Audit Activity');
        $response->assertDontSee('Supplier Portal Dashboard');
    }
}

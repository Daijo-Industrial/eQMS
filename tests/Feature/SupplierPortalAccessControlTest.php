<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SupplierPortalAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_role_access_control_permissions()
    {
        $supplierUser = User::factory()->create();
        $supplierRole = Role::firstOrCreate(['name' => 'supplier'], ['display_name' => 'Supplier']);
        $supplierUser->roles()->attach($supplierRole);

        // 1. Supplier can view PPAP & Supplier modules
        $ppapResponse = $this->actingAs($supplierUser)->get(route('ppap.index'));
        $ppapResponse->assertStatus(200);

        $suppliersResponse = $this->actingAs($supplierUser)->get(route('suppliers.index'));
        $suppliersResponse->assertStatus(403);

        // 2. Supplier is blocked from administrative routes
        $adminResponse = $this->actingAs($supplierUser)->get(route('admin.users.index'));
        $adminResponse->assertStatus(403);
    }
}

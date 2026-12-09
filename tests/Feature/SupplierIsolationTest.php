<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\PpapPackage;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\SupplierSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_can_only_access_own_ppap_and_submissions_and_cannot_view_audit_log(): void
    {
        $supplierRole = Role::firstOrCreate(['name' => 'supplier'], ['display_name' => 'Supplier']);

        $supplierA = Supplier::create(['name' => 'Supplier A', 'code' => 'SUP-A', 'status' => 'active']);
        $supplierB = Supplier::create(['name' => 'Supplier B', 'code' => 'SUP-B', 'status' => 'active']);

        $userA = User::factory()->create(['supplier_id' => $supplierA->id]);
        $userA->roles()->attach($supplierRole);

        $partA = Part::create(['part_number' => 'PRT-SUP-A', 'name' => 'Part A', 'supplier_id' => $supplierA->id]);
        $partB = Part::create(['part_number' => 'PRT-SUP-B', 'name' => 'Part B', 'supplier_id' => $supplierB->id]);

        $ppapA = PpapPackage::create(['part_id' => $partA->id, 'supplier_id' => $supplierA->id, 'level' => 3, 'status' => 'draft']);
        $ppapB = PpapPackage::create(['part_id' => $partB->id, 'supplier_id' => $supplierB->id, 'level' => 3, 'status' => 'draft']);

        $subB = SupplierSubmission::create([
            'supplier_id' => $supplierB->id,
            'ppap_package_id' => $ppapB->id,
            'revision' => 'A',
            'status' => 'submitted',
        ]);

        // Supplier A can view own PPAP
        $this->actingAs($userA)->get(route('ppap.show', $ppapA))->assertStatus(200);

        // Supplier A is blocked from Supplier B's PPAP and submission
        $this->actingAs($userA)->get(route('ppap.show', $ppapB))->assertStatus(403);
        $this->actingAs($userA)->get(route('supplier-submissions.show', $subB))->assertStatus(403);

        // Supplier A is blocked from internal audit log
        $this->actingAs($userA)->get(route('audit.index'))->assertStatus(403);
    }
}

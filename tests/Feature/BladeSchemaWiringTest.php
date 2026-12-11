<?php

namespace Tests\Feature;

use App\Enums\RevisionState;
use App\Models\Characteristic;
use App\Models\CharacteristicLink;
use App\Models\ControlPlan;
use App\Models\Customer;
use App\Models\Part;
use App\Models\PartBomItem;
use App\Models\PartRevision;
use App\Models\Pfmea;
use App\Models\PpapPackage;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BladeSchemaWiringTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName],
            ['display_name' => ucwords(str_replace('_', ' ', $roleName)), 'description' => $roleName]
        );
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }

    public function test_ppap_create_and_elements_views_reflect_customer_csr_and_approval_status(): void
    {
        $qe = $this->makeUserWithRole('quality_engineer');
        $customer = Customer::create([
            'name' => 'Apex OEM',
            'code' => 'APEX-1',
            'status' => 'active',
            'ppap_config' => [
                'default_submission_level' => 2,
                'ppk_threshold' => 1.67,
                'imds_required' => true,
            ],
        ]);
        $part = Part::create([
            'part_number' => 'UI-CSR-100',
            'name' => 'CSR UI Part',
            'revision' => 'A',
            'customer_id' => $customer->id,
            'status' => 'active',
        ]);

        // PPAP create view includes dynamic customer default and no static "(Default)" label
        $this->actingAs($qe)
            ->get(route('ppap.create'))
            ->assertOk()
            ->assertSee('Use Customer Default', false)
            ->assertSee('Apex OEM', false)
            ->assertDontSee('(Default)', false);

        // Customer show view exposes CSR profile & matrix inputs
        $this->actingAs($qe)
            ->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('CSR Profile', false)
            ->assertSee('ppk_threshold', false)
            ->assertSee('imds_required', false)
            ->assertSee('default_submission_level', false);

        // PPAP elements view uses approval_status and shows requirement_type badges
        $ppap = $part->primary_ppap_package;
        $ppap->elements()->where('element_type', 'element_1')->update(['approval_status' => 'approved']);

        $this->actingAs($qe)
            ->get(route('ppap.elements', $ppap))
            ->assertOk()
            ->assertSee('Submit (S)', false)
            ->assertSee('Retain (R)', false)
            ->assertSee('Approved', false);

        // PPAP show view renders submission_level and CSR chips
        $this->actingAs($qe)
            ->get(route('ppap.show', $ppap))
            ->assertOk()
            ->assertSee('level_2', false)
            ->assertSee('IMDS Required', false);
    }

    public function test_part_show_renders_bom_hierarchy_readiness_and_where_used(): void
    {
        $qe = $this->makeUserWithRole('quality_engineer');

        $parent = Part::create(['part_number' => 'PAR-UI-1', 'name' => 'Parent UI', 'revision' => 'A', 'status' => 'active']);
        $parentRev = PartRevision::create(['part_id' => $parent->id, 'revision' => 'A', 'state' => RevisionState::DRAFT->value]);
        $child = Part::create(['part_number' => 'CHD-UI-2', 'name' => 'Child UI', 'revision' => 'A', 'status' => 'active']);
        $childPpap = PpapPackage::create(['part_id' => $child->id, 'level' => 3, 'submission_level' => 'level_3', 'status' => 'draft']);

        PartBomItem::create([
            'parent_part_revision_id' => $parentRev->id,
            'child_part_id' => $child->id,
            'sourcing_type' => 'purchased',
            'quantity' => 3,
            'is_ppap_required' => true,
        ]);

        // Parent sees child in BOM tab, URL-synced ?tab=bom, modal trigger, Open PPAP link, and structured blocker
        $this->actingAs($qe)
            ->get(route('parts.show', [$parent, 'tab' => 'bom']))
            ->assertOk()
            ->assertSee("mainTab: 'bom'", false)
            ->assertSee('BOM Hierarchy', false)
            ->assertSee('CHD-UI-2', false)
            ->assertSee('1 Blocking', false)
            ->assertSee('add-bom-modal', false)
            ->assertSee(route('ppap.show', $childPpap), false)
            ->assertSee('Open PPAP', false)
            ->assertSee('View BOM', false)
            ->assertSee('Release Blockers', false);

        // Child sees parent in Where Used table
        $this->actingAs($qe)
            ->get(route('parts.show', $child))
            ->assertOk()
            ->assertSee('Where Used', false)
            ->assertSee('PAR-UI-1', false);
    }

    public function test_review_warning_banners_linked_characteristics_and_acknowledge_endpoint(): void
    {
        $qe = $this->makeUserWithRole('quality_engineer');
        $engineer = $this->makeUserWithRole('engineering');

        $part = Part::create(['part_number' => 'GT-UI-1', 'name' => 'GT UI Part', 'revision' => 'A', 'status' => 'active']);
        $pfmea = Pfmea::create([
            'part_id' => $part->id,
            'title' => 'UI PFMEA',
            'status' => 'draft',
            'needs_review' => true,
            'review_reason' => 'Risk rating increased on Bore Diameter',
        ]);
        $cp = ControlPlan::create([
            'part_id' => $part->id,
            'pfmea_id' => $pfmea->id,
            'title' => 'UI Control Plan',
            'revision' => 'A',
            'type' => 'production',
            'status' => 'draft',
            'needs_review' => true,
            'review_reason' => 'Risk rating increased on Bore Diameter',
        ]);
        $ppap = PpapPackage::create([
            'part_id' => $part->id,
            'level' => 3,
            'submission_level' => 'level_3',
            'status' => 'approved',
            'needs_review' => true,
            'review_reason' => 'Risk rating increased on Bore Diameter',
        ]);

        $char = Characteristic::create([
            'part_id' => $part->id,
            'name' => 'Bore Diameter UI',
            'type' => 'key',
            'specification' => '25.0 mm',
        ]);
        CharacteristicLink::create([
            'characteristic_id' => $char->id,
            'linkable_type' => 'Pfmea',
            'linkable_id' => $pfmea->id,
            'role' => 'controlled',
            'risk_rating' => 240,
        ]);

        // Banner and linked characteristic render on PFMEA show
        $this->actingAs($qe)
            ->get(route('pfmea.show', $pfmea))
            ->assertOk()
            ->assertSee('PFMEA Requires Review', false)
            ->assertSee('Risk rating increased on Bore Diameter', false)
            ->assertSee('Mark Reviewed', false)
            ->assertSee('Bore Diameter UI', false);

        // Banner renders on Control Plan and PPAP show
        $this->actingAs($qe)
            ->get(route('control-plans.show', $cp))
            ->assertOk()
            ->assertSee('Control Plan Requires Review', false);

        $this->actingAs($qe)
            ->get(route('ppap.show', $ppap))
            ->assertOk()
            ->assertSee('PPAP Package Requires Review', false);

        // Non-QE/non-admin is forbidden from acknowledging
        $this->actingAs($engineer)
            ->postJson(route('review-flags.acknowledge'), [
                'entity_type' => 'Pfmea',
                'entity_id' => $pfmea->id,
            ])
            ->assertForbidden();

        // QE can acknowledge and clear flag with audit event
        $this->actingAs($qe)
            ->post(route('review-flags.acknowledge'), [
                'entity_type' => 'Pfmea',
                'entity_id' => $pfmea->id,
            ])
            ->assertRedirect();

        $this->assertFalse($pfmea->fresh()->needs_review);
        $this->assertNull($pfmea->fresh()->review_reason);
        $this->assertDatabaseHas('audit_events', [
            'action' => 'review_acknowledged',
            'entity_type' => 'Pfmea',
            'entity_id' => $pfmea->id,
        ]);
    }

    public function test_admin_can_access_parts_trash_with_soft_deleted_part(): void
    {
        $admin = $this->makeUserWithRole('admin');
        $part = Part::create(['part_number' => 'DEL-001', 'name' => 'Deleted Part', 'revision' => 'A', 'status' => 'draft']);
        $part->delete();

        $this->actingAs($admin)
            ->get(route('admin.parts.trash'))
            ->assertOk()
            ->assertSee('DEL-001', false);
    }
}

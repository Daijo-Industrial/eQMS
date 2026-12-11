<?php

namespace Tests\Feature;

use App\Models\ControlPlan;
use App\Models\Part;
use App\Models\Pfmea;
use App\Models\PpapPackage;
use App\Models\ProcessFlow;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreToolsHardeningTest extends TestCase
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

    public function test_core_tools_set_owner_id_log_updates_and_block_active_edits_for_non_admins(): void
    {
        $qe = $this->makeUserWithRole('quality_engineer');
        $part = Part::create(['part_number' => 'CT-100', 'name' => 'Core Tool Part', 'revision' => 'A', 'status' => 'active']);

        // ProcessFlow store sets owner_id and update edits expanded fields with audit log
        $this->actingAs($qe)
            ->post(route('process-flows.store'), [
                'part_id' => $part->id,
                'title' => 'Main Flow',
                'description' => 'Initial flow',
                'revision' => 'A',
            ])
            ->assertRedirect();
        $flow = ProcessFlow::where('part_id', $part->id)->firstOrFail();
        $this->assertSame($qe->id, $flow->owner_id);

        $this->actingAs($qe)
            ->put(route('process-flows.update', $flow), [
                'title' => 'Updated Flow',
                'description' => 'Updated description',
                'revision' => 'A.1',
            ])
            ->assertRedirect();
        $this->assertSame('Updated Flow', $flow->fresh()->title);
        $this->assertDatabaseHas('audit_events', ['action' => 'updated', 'entity_type' => 'ProcessFlow', 'entity_id' => $flow->id]);

        // Active ProcessFlow blocks non-admin update & delete
        $flow->update(['status' => 'active']);
        $this->actingAs($qe)
            ->put(route('process-flows.update', $flow), ['title' => 'Illegal Edit'])
            ->assertSessionHas('error');
        $this->assertSame('Updated Flow', $flow->fresh()->title);

        $this->actingAs($qe)
            ->delete(route('process-flows.destroy', $flow))
            ->assertSessionHas('error');
        $this->assertNotSoftDeleted($flow);

        // ControlPlan store sets owner_id and update allows title/description/type/process_flow_id
        $this->actingAs($qe)
            ->post(route('control-plans.store'), [
                'part_id' => $part->id,
                'title' => 'Main CP',
                'revision' => 'A',
                'type' => 'prototype',
            ])
            ->assertRedirect();
        $cp = ControlPlan::where('part_id', $part->id)->firstOrFail();
        $this->assertSame($qe->id, $cp->owner_id);

        $this->actingAs($qe)
            ->put(route('control-plans.update', $cp), [
                'title' => 'Production CP',
                'description' => 'Updated CP',
                'type' => 'production',
                'process_flow_id' => $flow->id,
            ])
            ->assertRedirect();
        $this->assertSame('Production CP', $cp->fresh()->title);
        $this->assertSame($flow->id, $cp->fresh()->process_flow_id);
    }

    public function test_core_tools_request_approval_and_reopen_lifecycle(): void
    {
        $qe = $this->makeUserWithRole('quality_engineer');
        $this->makeUserWithRole('admin');
        $part = Part::create(['part_number' => 'CT-200', 'name' => 'Lifecycle Part', 'revision' => 'A', 'status' => 'active']);

        $pfmea = Pfmea::create(['part_id' => $part->id, 'title' => 'Lifecycle PFMEA', 'status' => 'draft']);

        // Show page exposes Submit for Approval button
        $this->actingAs($qe)
            ->get(route('pfmea.show', $pfmea))
            ->assertOk()
            ->assertSee('Submit for Approval', false);

        // Submit for approval transitions to pending_approval and logs audit
        $this->actingAs($qe)
            ->post(route('pfmea.request-approval', $pfmea))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame('pending_approval', $pfmea->fresh()->status->value);
        $this->assertDatabaseHas('audit_events', ['action' => 'approval_requested', 'entity_type' => 'Pfmea', 'entity_id' => $pfmea->id]);

        // Rejected record can be reopened as draft
        $pfmea->update(['status' => 'rejected']);
        $this->actingAs($qe)
            ->post(route('pfmea.reopen', $pfmea))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame('draft', $pfmea->fresh()->status->value);
        $this->assertDatabaseHas('audit_events', ['action' => 'reopened', 'entity_type' => 'Pfmea', 'entity_id' => $pfmea->id]);
    }

    public function test_pfmea_revision_auto_flags_downstream_when_initial_rpn_high_or_rpn_changes(): void
    {
        $qe = $this->makeUserWithRole('quality_engineer');
        $part = Part::create(['part_number' => 'CT-300', 'name' => 'RPN Part', 'revision' => 'A', 'status' => 'active']);
        $pfmea = Pfmea::create(['part_id' => $part->id, 'title' => 'RPN PFMEA', 'status' => 'draft']);
        $cp = ControlPlan::create([
            'part_id' => $part->id,
            'pfmea_id' => $pfmea->id,
            'title' => 'Linked CP',
            'revision' => 'A',
            'type' => 'production',
            'status' => 'draft',
        ]);
        $ppap = PpapPackage::create(['part_id' => $part->id, 'level' => 3, 'submission_level' => 'level_3', 'status' => 'approved']);

        // Initial low RPN (2*2*2 = 8 < 100) must NOT flag downstream
        $this->actingAs($qe)
            ->post(route('pfmea.revisions.store', $pfmea), [
                'revision' => '1',
                'severity' => 2,
                'occurrence' => 2,
                'detection' => 2,
            ])
            ->assertRedirect();
        $this->assertFalse($cp->fresh()->needs_review);
        $this->assertFalse($ppap->fresh()->needs_review);

        // Second revision changes RPN (8 -> 125) -> MUST flag ControlPlan & PpapPackage
        $this->actingAs($qe)
            ->post(route('pfmea.revisions.store', $pfmea), [
                'revision' => '2',
                'severity' => 5,
                'occurrence' => 5,
                'detection' => 5,
            ])
            ->assertRedirect();
        $this->assertTrue($cp->fresh()->needs_review);
        $this->assertStringContainsString('8 to 125', $cp->fresh()->review_reason);
        $this->assertTrue($ppap->fresh()->needs_review);
        $this->assertDatabaseHas('audit_events', ['action' => 'review_flagged', 'entity_type' => 'Pfmea', 'entity_id' => $pfmea->id]);
    }
}

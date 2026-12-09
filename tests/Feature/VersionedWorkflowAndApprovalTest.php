<?php

namespace Tests\Feature;

use App\Enums\RevisionState;
use App\Models\Part;
use App\Models\PartRevision;
use App\Models\Role;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowInstance;
use App\Services\ApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VersionedWorkflowAndApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_parallel_approvals_and_workflow_definition_versioning(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin']);
        $admin = User::factory()->create();
        $admin->roles()->attach($adminRole);

        $approver1 = User::factory()->create();
        $approver2 = User::factory()->create();

        $workflow = Workflow::create([
            'name' => 'Part Release Gate',
            'trigger_entity_type' => 'PartRevision',
            'trigger_event' => 'submitted',
            'is_active' => true,
            'version' => 1,
        ]);

        $instance = WorkflowInstance::create([
            'workflow_id' => $workflow->id,
            'workflow_definition_version' => 1,
            'trigger_entity_type' => 'PartRevision',
            'trigger_entity_id' => 1,
            'started_by' => $admin->id,
            'started_at' => now(),
            'status' => 'active',
        ]);

        $part = Part::create(['part_number' => 'PRT-WF-01', 'name' => 'Valve', 'status' => 'draft', 'owner_id' => $admin->id]);
        $rev = PartRevision::create(['part_id' => $part->id, 'revision' => 'A', 'state' => RevisionState::IN_REVIEW->value, 'created_by' => $admin->id]);

        $approvalService = app(ApprovalService::class);
        $approvals = $approvalService->requestStepApprovals(
            $rev,
            collect([$approver1, $approver2]),
            'parallel',
            $instance,
            'gate_6',
            'Parallel Gate 6 Approval'
        );

        $this->assertCount(2, $approvals);

        // Approving 1 of 2 keeps PartRevision in IN_REVIEW
        $this->actingAs($approver1);
        $approvalService->approve($approvals[0], 'QE OK');
        $this->assertEquals(RevisionState::IN_REVIEW, $rev->fresh()->state);

        // Approving 2 of 2 transitions PartRevision to APPROVED
        $this->actingAs($approver2);
        $approvalService->approve($approvals[1], 'Eng OK');
        $this->assertEquals(RevisionState::APPROVED, $rev->fresh()->state);

        // Editing workflow with existing instance creates v2 without altering v1 instance
        $this->actingAs($admin)->put(route('admin.workflows.update', $workflow), [
            'name' => 'Part Release Gate v2',
            'trigger_entity_type' => 'PartRevision',
            'trigger_event' => 'submitted',
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertFalse((bool) $workflow->fresh()->is_active);
        $this->assertEquals(1, $instance->fresh()->workflow_definition_version);
        $this->assertDatabaseHas('workflows', ['name' => 'Part Release Gate v2', 'version' => 2, 'is_active' => true]);
    }
}

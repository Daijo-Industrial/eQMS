<?php

namespace Tests\Feature;

use App\Models\Drawing;
use App\Models\Part;
use App\Models\Role;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DrawingApprovalSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_approving_drawing_syncs_drawing_and_revision_status_to_released()
    {
        $engineer = User::factory()->create();
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering', 'description' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $approver = User::factory()->create();
        $approverRole = Role::firstOrCreate(['name' => 'quality_engineer'], ['display_name' => 'Quality Engineer', 'description' => 'QE']);
        $approver->roles()->attach($approverRole);

        $part = Part::create([
            'part_number' => 'SYNC-001',
            'name' => 'Sync Test Part',
            'revision' => 'A.1',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $drawing = Drawing::create([
            'part_id' => $part->id,
            'drawing_number' => 'DRW-SYNC-01',
            'title' => 'Sync Blueprint',
            'status' => 'draft',
            'owner_id' => $engineer->id,
        ]);

        $revision = $drawing->revisions()->create([
            'revision' => 'A.1',
            'status' => 'draft',
            'approval_state' => 'draft',
            'notes' => 'Initial release',
            'uploaded_by' => $engineer->id,
        ]);

        // Submit for approval
        $this->actingAs($engineer)->post(route('drawings.request-approval', $drawing));

        $this->assertDatabaseHas('drawings', [
            'id' => $drawing->id,
            'status' => 'pending_approval',
        ]);
        $this->assertDatabaseHas('drawing_revisions', [
            'id' => $revision->id,
            'approval_state' => 'pending',
        ]);

        // Approve ticket
        $approval = $drawing->approvals()->first();
        $approvalService = app(ApprovalService::class);
        $this->actingAs($approver);
        $approvalService->approve($approval, 'Approved for production use');

        // Verify BOTH drawing status and revision status are updated
        $this->assertDatabaseHas('drawings', [
            'id' => $drawing->id,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('drawing_revisions', [
            'id' => $revision->id,
            'approval_state' => 'approved',
            'status' => 'released',
        ]);
    }
}

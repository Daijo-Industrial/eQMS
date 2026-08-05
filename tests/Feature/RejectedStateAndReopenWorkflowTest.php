<?php

namespace Tests\Feature;

use App\Models\Drawing;
use App\Models\Part;
use App\Models\Role;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RejectedStateAndReopenWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejection_preserves_rejected_status_and_allows_reopening_to_draft()
    {
        $engineer = User::factory()->create(['name' => 'Carl Engineer']);
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering', 'description' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $reviewer = User::factory()->create(['name' => 'Lead Auditor']);
        $reviewerRole = Role::firstOrCreate(['name' => 'quality_engineer'], ['display_name' => 'Quality Engineer', 'description' => 'QE']);
        $reviewer->roles()->attach($reviewerRole);

        $part = Part::create([
            'part_number' => 'REJ-WORK-01',
            'name' => 'Engine Block Casting',
            'revision' => 'A.1',
            'status' => 'draft',
            'owner_id' => $engineer->id,
        ]);

        // 1. Request Approval
        $this->actingAs($engineer)->post(route('parts.request-approval', $part));
        $this->assertDatabaseHas('parts', ['id' => $part->id, 'status' => 'pending_approval']);

        // 2. Reject request
        $approval = $part->approvals()->first();
        $approvalService = app(ApprovalService::class);
        $this->actingAs($reviewer);
        $approvalService->reject($approval, 'Missing porosity inspection spec in quality control plan.');

        // 3. Document status MUST be 'rejected'
        $this->assertDatabaseHas('parts', ['id' => $part->id, 'status' => 'rejected']);

        // 4. View show page -- asserts Rejected Banner callout is visible
        $response = $this->actingAs($engineer)->get(route('parts.show', $part));
        $response->assertStatus(200);
        $response->assertSee('Approval Request Rejected (Document Locked)');
        $response->assertSee('Missing porosity inspection spec in quality control plan.');
        $response->assertSee('Re-Open as Draft (Unlock for Editing)');

        // 5. Engineer clicks "Re-Open as Draft"
        $response = $this->actingAs($engineer)->post(route('parts.reopen', $part));
        $response->assertRedirect();
        $this->assertDatabaseHas('parts', ['id' => $part->id, 'status' => 'draft']);
    }
}

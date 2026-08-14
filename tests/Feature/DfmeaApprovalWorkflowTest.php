<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\Dfmea;
use App\Models\Approval;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DfmeaApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $engineer;
    protected User $qualityLead;

    protected function setUp(): void
    {
        parent::setUp();
        
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineer']);
        $qualRole = Role::firstOrCreate(['name' => 'quality_engineer'], ['display_name' => 'Quality Engineer']);

        $this->engineer = User::create([
            'name' => 'Authoring Engineer',
            'email' => 'author_' . time() . '@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->engineer->roles()->attach($engRole);

        $this->qualityLead = User::create([
            'name' => 'Quality Lead',
            'email' => 'qual_lead_' . time() . '@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->qualityLead->roles()->attach($qualRole);
    }

    public function test_can_submit_dfmea_for_approval_and_approve_it()
    {
        $part = Part::create(['part_number' => 'APPROVAL-DFMEA-001', 'name' => 'Crankshaft', 'status' => 'active', 'owner_id' => $this->engineer->id]);
        $dfmea = Dfmea::create(['part_id' => $part->id, 'number' => 'DFMEA-CRANK-001', 'title' => 'Crankshaft Risk Analysis', 'status' => 'draft', 'owner_id' => $this->engineer->id]);

        // Add risk revision
        $dfmea->revisions()->create([
            'revision' => 'A.1',
            'severity' => 8,
            'occurrence' => 4,
            'detection' => 3,
            'rpn' => 96,
            'content' => ['failure_mode' => 'Journal wear', 'cause' => 'Oil starvation', 'effect' => 'Engine seizure'],
            'reviewed_by' => $this->engineer->id,
            'status' => 'draft',
            'approval_state' => 'pending'
        ]);

        // Submit for approval
        $response = $this->actingAs($this->engineer)->post(route('dfmea.request-approval', $dfmea));
        $response->assertRedirect(route('dfmea.show', $dfmea));

        $dfmea->refresh();
        $this->assertEquals('pending_approval', is_object($dfmea->status) ? $dfmea->status->value : (string) $dfmea->status);

        // Check approval record exists in central queue
        $approval = Approval::where('approvable_id', $dfmea->id)->latest()->first();
        $this->assertNotNull($approval);
        $this->assertEquals('pending', $approval->status?->value ?? (string) $approval->status);

        // Quality Lead Approves
        $approveResponse = $this->actingAs($this->qualityLead)->post(route('approvals.approve', $approval), [
            'comments' => 'Approved. RPN score of 96 has valid mitigation controls.',
        ]);
        $approveResponse->assertRedirect(route('approvals.index'));

        $dfmea->refresh();
        $approval->refresh();
        $this->assertEquals('active', is_object($dfmea->status) ? $dfmea->status->value : (string) $dfmea->status);
        $this->assertEquals('approved', $approval->status?->value ?? (string) $approval->status);
    }

    public function test_can_reject_dfmea_with_feedback_comments()
    {
        $part = Part::create(['part_number' => 'REJECT-DFMEA-001', 'name' => 'Brake Line', 'status' => 'active', 'owner_id' => $this->engineer->id]);
        $dfmea = Dfmea::create(['part_id' => $part->id, 'number' => 'DFMEA-BRAKE-001', 'title' => 'Brake Line Risk Analysis', 'status' => 'draft', 'owner_id' => $this->engineer->id]);

        $dfmea->revisions()->create([
            'revision' => 'A.1',
            'severity' => 10,
            'occurrence' => 5,
            'detection' => 6,
            'rpn' => 300,
            'content' => ['failure_mode' => 'Fluid leak', 'cause' => 'Corrosion', 'effect' => 'Brake failure'],
            'reviewed_by' => $this->engineer->id,
            'status' => 'draft',
            'approval_state' => 'pending'
        ]);

        $this->actingAs($this->engineer)->post(route('dfmea.request-approval', $dfmea));

        $approval = Approval::where('approvable_id', $dfmea->id)->latest()->first();
        $this->assertNotNull($approval);
        
        // Quality Lead Rejects with required reason
        $rejectResponse = $this->actingAs($this->qualityLead)->post(route('approvals.reject', $approval), [
            'comments' => 'RPN of 300 is too high. High severity (10) requires secondary safety valve.',
        ]);

        $dfmea->refresh();
        $approval->refresh();
        $this->assertEquals('rejected', is_object($dfmea->status) ? $dfmea->status->value : (string) $dfmea->status);
        $this->assertEquals('rejected', $approval->status?->value ?? (string) $approval->status);
    }
}

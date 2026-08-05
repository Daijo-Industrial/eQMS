<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\Drawing;
use App\Models\Approval;
use App\Models\Role;
use Illuminate\Http\Testing\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DraftInitialApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_drawing_can_be_submitted_for_approval_and_activated()
    {
        Storage::fake('local');

        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $admin->roles()->attach($adminRole);

        $engineer = User::factory()->create();
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $part = Part::create(['part_number' => 'PRT-DRAFT-01', 'name' => 'Draft Part', 'status' => 'draft', 'owner_id' => $engineer->id]);

        $file = File::create('drawing.pdf', 200);

        // 1. Create Draft Drawing
        $this->actingAs($engineer)->post(route('drawings.store'), [
            'part_id' => $part->id,
            'title' => 'Draft Engine Bracket Drawing',
            'initial_revision' => 'A.1',
            'file' => $file
        ]);

        $drawing = Drawing::where('title', 'Draft Engine Bracket Drawing')->firstOrFail();
        $this->assertEquals('draft', $drawing->status?->value ?? $drawing->status);

        // 2. Submit Draft Drawing for Initial Approval
        $submitResponse = $this->actingAs($engineer)->post(route('drawings.request-approval', $drawing));
        $submitResponse->assertRedirect();

        $drawing->refresh();
        $this->assertEquals('pending_approval', $drawing->status?->value ?? $drawing->status);

        // 3. Verify Approval Request created in /approvals
        $approval = Approval::where('approvable_type', 'App\Models\Drawing')
            ->where('approvable_id', $drawing->id)
            ->firstOrFail();

        $this->assertEquals('pending', $approval->status?->value ?? $approval->status);

        // 4. Admin approves request
        $approveResponse = $this->actingAs($admin)->post(route('approvals.approve', $approval), [
            'comments' => 'Initial release approved by Admin'
        ]);

        $approveResponse->assertRedirect(route('approvals.index'));

        $drawing->refresh();
        $this->assertEquals('active', $drawing->status?->value ?? $drawing->status);
    }

    public function test_draft_part_can_be_submitted_for_approval_and_activated()
    {
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $admin->roles()->attach($adminRole);

        $engineer = User::factory()->create();
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $part = Part::create(['part_number' => 'PRT-DRAFT-PART', 'name' => 'Draft Component', 'status' => 'draft', 'owner_id' => $engineer->id]);

        // Submit Draft Part for Approval
        $response = $this->actingAs($engineer)->post(route('parts.request-approval', $part));
        $response->assertRedirect();

        $part->refresh();
        $this->assertEquals('pending_approval', $part->status?->value ?? $part->status);

        // Verify Pending Approval badge renders on show page
        $showView = $this->actingAs($engineer)->get(route('parts.show', $part));
        $showView->assertSee('Pending Approval');

        // Approve in /approvals
        $approval = Approval::where('approvable_type', 'App\Models\Part')
            ->where('approvable_id', $part->id)
            ->firstOrFail();

        $this->actingAs($admin)->post(route('approvals.approve', $approval), [
            'comments' => 'Part initial release approved'
        ]);

        $part->refresh();
        $this->assertEquals('active', $part->status?->value ?? $part->status);
    }
}

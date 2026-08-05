<?php

namespace Tests\Feature;

use App\Models\Drawing;
use App\Models\Part;
use App\Models\Role;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RejectionFeedbackBannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejection_banner_displays_only_when_document_is_in_rejected_status()
    {
        $engineer = User::factory()->create(['name' => 'Bob Engineer']);
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering', 'description' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $reviewer = User::factory()->create(['name' => 'Sarah Quality Lead']);
        $reviewerRole = Role::firstOrCreate(['name' => 'quality_engineer'], ['display_name' => 'Quality Engineer', 'description' => 'QE']);
        $reviewer->roles()->attach($reviewerRole);

        $part = Part::create([
            'part_number' => 'REJ-TEST-01',
            'name' => 'Rejection Test Part',
            'revision' => 'A.1',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $drawing = Drawing::create([
            'part_id' => $part->id,
            'drawing_number' => 'DRW-REJ-01',
            'title' => 'Rejection Test Blueprint',
            'status' => 'draft',
            'owner_id' => $engineer->id,
        ]);

        // 1. Submit for approval
        $approvalService = app(ApprovalService::class);
        $approval = $approvalService->requestApproval($drawing, $reviewer, 'Approve Blueprint');

        // 2. Reviewer rejects request with feedback
        $this->actingAs($reviewer);
        $approvalService->reject($approval, 'Drawing is missing GD&T datum references on bore hole Op 20.');

        // 3. Engineer opens drawing show page -- Banner MUST show while status is 'rejected'
        $response = $this->actingAs($engineer)->get(route('drawings.show', $drawing));
        $response->assertStatus(200);
        $response->assertSee('Approval Request Rejected (Document Locked)');
        $response->assertSee('Sarah Quality Lead');
        $response->assertSee('Drawing is missing GD&T datum references on bore hole Op 20.');

        // 4. Engineer clicks "Re-Open as Draft" -- Banner MUST disappear when status resets to 'draft'
        $this->actingAs($engineer)->post(route('drawings.reopen', $drawing));
        $response = $this->actingAs($engineer)->get(route('drawings.show', $drawing));
        $response->assertStatus(200);
        $response->assertDontSee('Approval Request Rejected (Document Locked)');
    }
}

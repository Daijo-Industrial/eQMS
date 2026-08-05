<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\ChangeRequest;
use App\Models\Approval;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

class EcrApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_ecr_creation_spawns_approval_request_and_updates_status()
    {
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $admin->roles()->attach($adminRole);

        $engineer = User::factory()->create();
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $part = Part::create([
            'part_number' => 'PRT-APPR-' . time(),
            'name' => 'Approval Test Part',
            'status' => 'active',
            'owner_id' => $engineer->id
        ]);

        // 1. Create ECR
        $response = $this->actingAs($engineer)->post(route('change-requests.store'), [
            'title' => 'Modify Part Hole Spec',
            'description' => 'Changing diameter from 5mm to 6mm',
            'priority' => 'high',
            'entity_type' => 'App\Models\Part',
            'entity_id' => $part->id
        ]);

        $cr = ChangeRequest::where('title', 'Modify Part Hole Spec')->firstOrFail();
        $this->assertEquals('pending', $cr->status?->value ?? $cr->status);

        // 2. Check linked Approval record
        $approval = Approval::where('approvable_type', 'App\Models\ChangeRequest')
            ->where('approvable_id', $cr->id)
            ->firstOrFail();

        $this->assertEquals('pending', $approval->status?->value ?? $approval->status);

        // 3. Approve via ApprovalService endpoint
        $approveResponse = $this->actingAs($admin)->post(route('approvals.approve', $approval), [
            'comments' => 'ECR approved by Quality Admin'
        ]);

        $approveResponse->assertRedirect(route('approvals.index'));

        $cr->refresh();
        $this->assertEquals('approved', $cr->status?->value ?? $cr->status);

        // 4. Resolve the approved ECR
        $resolveResponse = $this->actingAs($admin)->post(route('change-requests.resolve', $cr), [
            'resolution' => 'Executed update and released drawing B.1'
        ]);

        $resolveResponse->assertRedirect();
        $cr->refresh();
        $this->assertEquals('resolved', $cr->status?->value ?? $cr->status);
    }
}

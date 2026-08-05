<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_workflows_index_and_show_page()
    {
        $admin = User::factory()->create();
        $role = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator', 'description' => 'Admin']);
        $admin->roles()->attach($role);

        $workflow = Workflow::create([
            'name' => 'APQP Standard Flow',
            'description' => 'Test flow',
            'trigger_entity_type' => 'Part',
            'trigger_event' => 'approval_requested',
            'is_active' => true,
        ]);

        WorkflowStep::create([
            'workflow_id' => $workflow->id,
            'sequence' => 1,
            'name' => 'Engineering Signoff',
            'description' => 'Signoff step',
            'action_type' => 'approval',
            'target_entity_type' => 'Part',
            'target_status' => 'pending_approval',
            'assignee_role' => 'engineering',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.workflows.show', $workflow));

        $response->assertStatus(200);
        $response->assertSee('APQP Standard Flow');
        $response->assertSee('Engineering Signoff');
    }
}

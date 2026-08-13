<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\Dfmea;
use App\Models\Pfmea;
use App\Models\ProcessFlow;
use App\Models\ControlPlan;
use App\Models\WorkInstruction;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class IndustrialAuthoringFormsTest extends TestCase
{
    use RefreshDatabase;

    protected User $engineer;

    protected function setUp(): void
    {
        parent::setUp();
        
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineer']);
        $this->engineer = User::create([
            'name' => 'Industrial Form User',
            'email' => 'industrial_user_' . time() . '@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->engineer->roles()->attach($engRole);
    }

    public function test_can_author_dfmea_risk_revision_with_rpn_calculation()
    {
        $part = Part::create(['part_number' => 'DFMEA-PART-001', 'name' => 'DFMEA Test Part', 'status' => 'active', 'owner_id' => $this->engineer->id]);
        $dfmea = Dfmea::create(['part_id' => $part->id, 'title' => 'Rotor Design Risk', 'revision' => 'A.1', 'status' => 'active', 'owner_id' => $this->engineer->id]);

        $response = $this->actingAs($this->engineer)->post(route('dfmea.revisions.store', $dfmea), [
            'revision' => 'A.2',
            'failure_mode' => 'Thermal cracking under continuous braking',
            'cause' => 'High friction heat build-up',
            'effect' => 'Reduced braking efficiency',
            'severity' => 8,
            'occurrence' => 4,
            'detection' => 3,
            'recommended_actions' => 'Upgrade alloy composition to high-carbon gray iron.',
        ]);

        $response->assertRedirect(route('dfmea.show', $dfmea));

        $dfmea->refresh();
        $this->assertCount(1, $dfmea->revisions);
        $rev = $dfmea->revisions->first();
        $this->assertEquals(96, $rev->rpn); // 8 * 4 * 3 = 96
        $this->assertEquals('Thermal cracking under continuous braking', $rev->content['failure_mode']);
    }

    public function test_can_add_control_plan_line_item()
    {
        $part = Part::create(['part_number' => 'CP-PART-001', 'name' => 'Control Plan Test Part', 'status' => 'active', 'owner_id' => $this->engineer->id]);
        $cp = ControlPlan::create(['part_id' => $part->id, 'title' => 'Control Plan Rotor Line', 'revision' => 'A.1', 'status' => 'active', 'owner_id' => $this->engineer->id]);

        $response = $this->actingAs($this->engineer)->post(route('control-plans.items.store', $cp), [
            'operation' => 'Op 010 Stamping',
            'characteristic' => 'Outer Flange Diameter',
            'specification' => '150.00 ± 0.05 mm',
            'method' => 'Air Plug Gage',
            'frequency' => '5 parts per hour',
            'control_method' => 'SPC X-bar Chart',
            'reaction_plan' => 'Quarantine lot and notify Quality Lead',
        ]);

        $response->assertRedirect(route('control-plans.show', $cp));

        $cp->refresh();
        $rows = is_array($cp->content) ? $cp->content : json_decode($cp->content, true);
        $this->assertCount(1, $rows);
        $this->assertEquals('Op 010 Stamping', $rows[0]['operation']);
        $this->assertEquals('Air Plug Gage', $rows[0]['method']);
    }

    public function test_can_add_process_flow_operation_step()
    {
        $part = Part::create(['part_number' => 'PF-PART-001', 'name' => 'Process Flow Part', 'status' => 'active', 'owner_id' => $this->engineer->id]);
        $pf = ProcessFlow::create(['part_id' => $part->id, 'title' => 'Machining Sequence', 'revision' => 'A.1', 'status' => 'active', 'owner_id' => $this->engineer->id]);

        $response = $this->actingAs($this->engineer)->post(route('process-flows.steps.store', $pf), [
            'step_number' => 'Op 020',
            'operation_name' => 'CNC Face Milling',
            'operation_type' => 'Operation',
            'workstation' => 'CNC-Line-3',
            'description' => 'Mill top face to 12.5mm depth',
        ]);

        $response->assertRedirect(route('process-flows.show', $pf));

        $pf->refresh();
        $steps = is_array($pf->content) ? $pf->content : json_decode($pf->content, true);
        $this->assertCount(1, $steps);
        $this->assertEquals('Op 020', $steps[0]['step_number']);
        $this->assertEquals('CNC Face Milling', $steps[0]['operation_name']);
    }

    public function test_can_add_work_instruction_sop_step()
    {
        $part = Part::create(['part_number' => 'WI-PART-001', 'name' => 'Work Instruction Part', 'status' => 'active', 'owner_id' => $this->engineer->id]);
        $wi = WorkInstruction::create(['part_id' => $part->id, 'title' => 'Station 1 SOP', 'revision' => 'A.1', 'status' => 'active', 'owner_id' => $this->engineer->id]);

        $response = $this->actingAs($this->engineer)->post(route('work-instructions.steps.store', $wi), [
            'step_number' => 'Step 01',
            'title' => 'Deburr Inner Rim Edge',
            'procedure' => 'Use deburring tool along full 360 degree rim edge.',
            'safety_notes' => 'Wear cut-resistant safety gloves.',
            'quality_check' => 'Visual inspection for zero remaining burr.',
        ]);

        $response->assertRedirect(route('work-instructions.show', $wi));

        $wi->refresh();
        $steps = is_array($wi->content) ? $wi->content : json_decode($wi->content, true);
        $this->assertCount(1, $steps);
        $this->assertEquals('Step 01', $steps[0]['step_number']);
    }
}

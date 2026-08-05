<?php

namespace Tests\Feature;

use App\Models\ControlPlan;
use App\Models\Dfmea;
use App\Models\Drawing;
use App\Models\Part;
use App\Models\Pfmea;
use App\Models\ProcessFlow;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkInstruction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApqpTraceabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_apqp_pipeline_renders_across_quality_documents()
    {
        $engineer = User::factory()->create();
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering', 'description' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $part = Part::create([
            'part_number' => 'TRACE-001',
            'name' => 'Traceability Test Part',
            'revision' => 'A.1',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $drawing = Drawing::create([
            'part_id' => $part->id,
            'drawing_number' => 'DWG-TRACE-001',
            'title' => 'Blueprint',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $dfmea = Dfmea::create([
            'part_id' => $part->id,
            'drawing_id' => $drawing->id,
            'title' => 'DFMEA Test',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $pfmea = Pfmea::create([
            'part_id' => $part->id,
            'dfmea_id' => $dfmea->id,
            'title' => 'PFMEA Test',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $processFlow = ProcessFlow::create([
            'part_id' => $part->id,
            'title' => 'Flow Test',
            'revision' => 'A',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $controlPlan = ControlPlan::create([
            'part_id' => $part->id,
            'pfmea_id' => $pfmea->id,
            'process_flow_id' => $processFlow->id,
            'title' => 'Control Plan Test',
            'revision' => 'A',
            'type' => 'production',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $workInstruction = WorkInstruction::create([
            'part_id' => $part->id,
            'control_plan_id' => $controlPlan->id,
            'title' => 'Op 10 WI',
            'revision' => 'A',
            'content' => 'Step 1: Test',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        // 1. Part Show Page
        $response = $this->actingAs($engineer)->get(route('parts.show', $part));
        $response->assertStatus(200);
        $response->assertSee('DWG-TRACE-001');

        // 2. DFMEA Show Page
        $response = $this->actingAs($engineer)->get(route('dfmea.show', $dfmea));
        $response->assertStatus(200);
        $response->assertSee('DWG-TRACE-001');

        // 3. PFMEA Show Page
        $response = $this->actingAs($engineer)->get(route('pfmea.show', $pfmea));
        $response->assertStatus(200);
        $response->assertSee('DFMEA Test');

        // 4. Control Plan Show Page
        $response = $this->actingAs($engineer)->get(route('control-plans.show', $controlPlan));
        $response->assertStatus(200);
        $response->assertSee('PFMEA Test');
        $response->assertSee('Flow Test');

        // 5. Work Instruction Show Page
        $response = $this->actingAs($engineer)->get(route('work-instructions.show', $workInstruction));
        $response->assertStatus(200);
        $response->assertSee('Control Plan Test');
    }
}

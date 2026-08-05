<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\Drawing;
use App\Models\Dfmea;
use App\Models\Pfmea;
use App\Models\ControlPlan;
use App\Models\WorkInstruction;
use App\Models\PpapPackage;
use App\Services\WorkflowEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductionReleaseBlockerTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_release_blockers_return_explicit_quality_gaps()
    {
        $workflowEngine = app(WorkflowEngine::class);
        $user = User::factory()->create();

        $part = Part::create(['part_number' => 'PRT-REL-' . time(), 'name' => 'Release Test Part', 'status' => 'draft', 'owner_id' => $user->id]);

        // 1. Incomplete part -> Expect blockers
        $result = $workflowEngine->canReleaseProduction($part);
        $this->assertFalse($result['can_release']);
        $this->assertNotEmpty($result['blockers']);
        $this->assertContains('Engineering Drawing is missing.', $result['blockers']);

        // 2. Add approved Drawing, DFMEA, PFMEA, Control Plan, Work Instruction, PPAP
        Drawing::create(['drawing_number' => 'DRW-REL-001', 'title' => 'Blueprint', 'part_id' => $part->id, 'status' => 'active', 'owner_id' => $user->id]);
        Dfmea::create(['title' => 'Design FMEA', 'part_id' => $part->id, 'status' => 'active', 'owner_id' => $user->id]);
        Pfmea::create(['title' => 'Process FMEA', 'part_id' => $part->id, 'status' => 'active', 'owner_id' => $user->id]);
        ControlPlan::create(['title' => 'Control Plan', 'part_id' => $part->id, 'status' => 'active', 'owner_id' => $user->id]);
        WorkInstruction::create(['title' => 'Shopfloor SOP', 'content' => 'Step 1...', 'part_id' => $part->id, 'status' => 'active', 'locked' => false, 'owner_id' => $user->id]);
        PpapPackage::create(['part_id' => $part->id, 'level' => '3', 'status' => 'approved', 'owner_id' => $user->id]);

        $part = $part->fresh(['drawings', 'dfmeas', 'pfmeas', 'controlPlans', 'workInstructions', 'ppapPackages']);

        // 3. Complete pillars -> Expect 0 blockers
        $cleanResult = $workflowEngine->canReleaseProduction($part);
        $this->assertTrue($cleanResult['can_release']);
        $this->assertEmpty($cleanResult['blockers']);
    }
}

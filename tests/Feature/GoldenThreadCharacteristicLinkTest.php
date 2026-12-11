<?php

namespace Tests\Feature;

use App\Models\Characteristic;
use App\Models\CharacteristicLink;
use App\Models\ControlPlan;
use App\Models\Part;
use App\Models\Pfmea;
use App\Models\PpapPackage;
use App\Models\ProcessFlow;
use App\Models\WorkInstruction;
use App\Services\DependencyGraphService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoldenThreadCharacteristicLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_characteristic_links_sync_to_dependency_graph_and_flag_downstream_for_review(): void
    {
        $part = Part::create([
            'part_number' => 'GT-100',
            'name' => 'Golden Thread Part',
            'revision' => 'A',
            'status' => 'active',
        ]);

        $flow = ProcessFlow::create([
            'part_id' => $part->id,
            'title' => 'Main Process Flow',
            'revision' => 'A',
            'status' => 'draft',
        ]);

        $pfmea = Pfmea::create([
            'part_id' => $part->id,
            'title' => 'Main PFMEA',
            'status' => 'draft',
        ]);

        $controlPlan = ControlPlan::create([
            'part_id' => $part->id,
            'pfmea_id' => $pfmea->id,
            'process_flow_id' => $flow->id,
            'title' => 'Production Control Plan',
            'revision' => 'A',
            'type' => 'production',
            'status' => 'draft',
        ]);

        $wi = WorkInstruction::create([
            'part_id' => $part->id,
            'control_plan_id' => $controlPlan->id,
            'title' => 'Op 20 Inspection WI',
            'revision' => 'A',
            'status' => 'draft',
        ]);

        $ppap = PpapPackage::create([
            'part_id' => $part->id,
            'level' => 3,
            'submission_level' => 'level_3',
            'status' => 'approved',
        ]);

        $char = Characteristic::create([
            'part_id' => $part->id,
            'name' => 'Bore Diameter',
            'type' => 'key',
            'specification' => '25.00 mm',
            'tolerance' => '+/- 0.05',
            'measurement_method' => 'CMM',
        ]);

        CharacteristicLink::create([
            'characteristic_id' => $char->id,
            'linkable_type' => 'ProcessFlow',
            'linkable_id' => $flow->id,
            'role' => 'monitored',
        ]);
        CharacteristicLink::create([
            'characteristic_id' => $char->id,
            'linkable_type' => 'Pfmea',
            'linkable_id' => $pfmea->id,
            'role' => 'controlled',
            'risk_rating' => 160,
        ]);
        CharacteristicLink::create([
            'characteristic_id' => $char->id,
            'linkable_type' => 'WorkInstruction',
            'linkable_id' => $wi->id,
            'role' => 'verified',
        ]);

        $graphService = app(DependencyGraphService::class);
        $graphService->syncPartChain($part);

        // Verify ProcessFlow -> Pfmea edge and Characteristic -> linkable edges
        $this->assertDatabaseHas('artifact_dependencies', [
            'source_entity_type' => 'ProcessFlow',
            'source_entity_id' => $flow->id,
            'target_entity_type' => 'Pfmea',
            'target_entity_id' => $pfmea->id,
            'dependency_type' => 'process_flow_to_pfmea',
        ]);
        $this->assertDatabaseHas('artifact_dependencies', [
            'source_entity_type' => 'Characteristic',
            'source_entity_id' => $char->id,
            'target_entity_type' => 'Pfmea',
            'target_entity_id' => $pfmea->id,
            'dependency_type' => 'characteristic_controlled',
        ]);
        $this->assertDatabaseHas('artifact_dependencies', [
            'source_entity_type' => 'Characteristic',
            'source_entity_id' => $char->id,
            'target_entity_type' => 'WorkInstruction',
            'target_entity_id' => $wi->id,
            'dependency_type' => 'characteristic_verified',
        ]);

        // Flag downstream for review when special characteristic / risk rating changes
        $graphService->flagDownstreamForReview($char, 'PFMEA RPN increased from 160 to 240');

        $this->assertTrue($pfmea->fresh()->needs_review);
        $this->assertSame('PFMEA RPN increased from 160 to 240', $pfmea->fresh()->review_reason);

        // ControlPlan inherits flag via pfmea_id even without a direct CharacteristicLink
        $this->assertTrue($controlPlan->fresh()->needs_review);
        $this->assertTrue($ppap->fresh()->needs_review);
        $this->assertSame('PFMEA RPN increased from 160 to 240', $ppap->fresh()->review_reason);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\RevisionState;
use App\Models\Characteristic;
use App\Models\ControlPlan;
use App\Models\Dfmea;
use App\Models\Drawing;
use App\Models\Part;
use App\Models\PartRevision;
use App\Models\Pfmea;
use App\Models\PpapPackage;
use App\Models\User;
use App\Models\WorkInstruction;
use App\Services\ChangeRequestService;
use App\Services\DependencyGraphService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DependencyGraphAndChangeImpactTest extends TestCase
{
    use RefreshDatabase;

    public function test_drawing_ecr_propagates_through_dependency_graph_and_blocks_released_revision(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $part = Part::create(['part_number' => 'PRT-DEP-01', 'name' => 'Shaft', 'revision' => 'A', 'status' => 'active', 'owner_id' => $user->id]);
        $rev = PartRevision::create(['part_id' => $part->id, 'revision' => 'A', 'state' => RevisionState::RELEASED->value, 'created_by' => $user->id]);
        $drawing = Drawing::create(['drawing_number' => 'DRW-DEP-01', 'title' => 'Shaft Drawing', 'part_id' => $part->id, 'status' => 'active', 'owner_id' => $user->id]);
        Characteristic::create(['part_id' => $part->id, 'name' => 'OD', 'type' => 'critical', 'specification' => '25.0 +/- 0.05']);
        $dfmea = Dfmea::create(['title' => 'DFMEA', 'part_id' => $part->id, 'drawing_id' => $drawing->id, 'status' => 'active', 'owner_id' => $user->id]);
        $pfmea = Pfmea::create(['title' => 'PFMEA', 'part_id' => $part->id, 'dfmea_id' => $dfmea->id, 'status' => 'active', 'owner_id' => $user->id]);
        $cp = ControlPlan::create(['title' => 'CP', 'part_id' => $part->id, 'pfmea_id' => $pfmea->id, 'status' => 'active', 'owner_id' => $user->id]);
        $wi = WorkInstruction::create(['title' => 'WI', 'content' => 'Steps', 'part_id' => $part->id, 'control_plan_id' => $cp->id, 'status' => 'active', 'locked' => false, 'owner_id' => $user->id]);
        $ppap = PpapPackage::create(['part_id' => $part->id, 'part_revision_id' => $rev->id, 'level' => 3, 'status' => 'approved', 'owner_id' => $user->id]);

        $graph = app(DependencyGraphService::class);
        $graph->syncPartChain($part);
        $downstream = $graph->getDownstreamGraph('Drawing', $drawing->id);
        $this->assertTrue($downstream->contains(fn ($n) => $n['entity_type'] === 'Dfmea' && $n['entity_id'] === $dfmea->id));
        $this->assertTrue($downstream->contains(fn ($n) => $n['entity_type'] === 'WorkInstruction' && $n['entity_id'] === $wi->id));

        // Create ECR targeting Drawing
        app(ChangeRequestService::class)->create([
            'title' => 'Tolerance tightening on OD',
            'description' => 'Update OD tolerance',
            'affected_entity_type' => Drawing::class,
            'affected_entity_id' => $drawing->id,
        ]);

        $this->assertEquals(RevisionState::REVIEW_REQUIRED, $rev->fresh()->state);
        $this->assertEquals('review_required', $dfmea->fresh()->status->value);
        $this->assertEquals('review_required', $pfmea->fresh()->status->value);
        $this->assertEquals('outdated', $cp->fresh()->status->value);
        $this->assertTrue((bool) $wi->fresh()->locked);
        $this->assertEquals('review_required', $ppap->fresh()->status->value);
    }
}

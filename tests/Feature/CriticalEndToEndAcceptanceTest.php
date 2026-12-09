<?php

namespace Tests\Feature;

use App\Enums\RevisionState;
use App\Models\AuditEvent;
use App\Models\Characteristic;
use App\Models\ControlPlan;
use App\Models\Dfmea;
use App\Models\Drawing;
use App\Models\Part;
use App\Models\PartRevision;
use App\Models\Pfmea;
use App\Models\PpapPackage;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkInstruction;
use App\Services\ChangeRequestService;
use App\Services\ReleaseControlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CriticalEndToEndAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_spec_001_critical_end_to_end_lifecycle(): void
    {
        $qeRole = Role::firstOrCreate(['name' => 'quality_engineer'], ['display_name' => 'Quality Engineer']);
        $prodRole = Role::firstOrCreate(['name' => 'production'], ['display_name' => 'Production']);

        $qe = User::factory()->create();
        $qe->roles()->attach($qeRole);
        $prod = User::factory()->create();
        $prod->roles()->attach($prodRole);

        $this->actingAs($qe);

        // 1. Create Part + release Revision A
        $part = Part::create(['part_number' => 'PRT-E2E-01', 'name' => 'Caliper', 'revision' => 'A', 'status' => 'draft', 'owner_id' => $qe->id]);
        $revA = PartRevision::create(['part_id' => $part->id, 'revision' => 'A', 'state' => RevisionState::APPROVED->value, 'created_by' => $qe->id]);

        $drawing = Drawing::create(['drawing_number' => 'DRW-E2E', 'title' => 'Caliper Blueprint', 'part_id' => $part->id, 'status' => 'active', 'owner_id' => $qe->id]);
        $char = Characteristic::create(['part_id' => $part->id, 'name' => 'Bore', 'type' => 'critical', 'specification' => '32.0 +/- 0.02']);
        $dfmea = Dfmea::create(['title' => 'DFMEA', 'part_id' => $part->id, 'drawing_id' => $drawing->id, 'status' => 'active', 'owner_id' => $qe->id]);
        $pfmea = Pfmea::create(['title' => 'PFMEA', 'part_id' => $part->id, 'dfmea_id' => $dfmea->id, 'status' => 'active', 'owner_id' => $qe->id]);
        $cp = ControlPlan::create(['title' => 'CP', 'part_id' => $part->id, 'pfmea_id' => $pfmea->id, 'status' => 'active', 'owner_id' => $qe->id]);
        $wi = WorkInstruction::create(['title' => 'WI', 'content' => 'Op 10', 'part_id' => $part->id, 'control_plan_id' => $cp->id, 'status' => 'active', 'locked' => false, 'owner_id' => $qe->id]);
        $ppap = PpapPackage::create(['part_id' => $part->id, 'part_revision_id' => $revA->id, 'level' => 3, 'status' => 'approved', 'owner_id' => $qe->id]);

        $releaseService = app(ReleaseControlService::class);
        $releaseService->releaseRevision($revA, $qe);
        $this->assertEquals(RevisionState::RELEASED, $revA->fresh()->state);

        // 2. Create Revision B & ECR on Characteristic X
        $revB = PartRevision::create(['part_id' => $part->id, 'revision' => 'B', 'state' => RevisionState::APPROVED->value, 'created_by' => $qe->id]);
        $cr = app(ChangeRequestService::class)->create([
            'title' => 'Change Characteristic KPC-1',
            'description' => 'Tighten bore tolerance',
            'affected_entity_type' => Characteristic::class,
            'affected_entity_id' => $char->id,
        ]);

        // 3. Downstream artifacts flagged and Revision B release BLOCKED
        $this->assertEquals('review_required', $dfmea->fresh()->status->value);
        $this->assertTrue((bool) $wi->fresh()->locked);
        $blocked = $releaseService->canReleaseRevision($revB);
        $this->assertFalse($blocked['can_release']);

        // 4. Engineers update & Quality approves all artifacts + resolves ECR
        $dfmea->refresh()->update(['status' => 'active']);
        $pfmea->refresh()->update(['status' => 'active']);
        $cp->refresh()->update(['status' => 'active']);
        $wi->refresh()->update(['status' => 'active', 'locked' => false]);
        $ppap->refresh()->update(['status' => 'approved']);
        app(ChangeRequestService::class)->resolve($cr, 'All artifacts updated and verified');

        // 5. Release Revision B -> supersedes Revision A
        $releaseService->releaseRevision($revB, $qe);
        $this->assertEquals(RevisionState::RELEASED, $revB->fresh()->state);
        $this->assertEquals(RevisionState::SUPERSEDED, $revA->fresh()->state);
        $this->assertEquals('B', $part->fresh()->revision);

        // 6. Production sees Revision B
        $this->actingAs($prod)->get(route('parts.show', $part))->assertStatus(200)->assertSee('B');

        // 7. Auditor can reconstruct lifecycle from AuditEvents
        $this->assertGreaterThan(0, AuditEvent::where('entity_type', 'PartRevision')->where('entity_id', $revB->id)->count());
    }
}

<?php

namespace Tests\Feature;

use App\Enums\RevisionState;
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
use App\Services\ReleaseControlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartRevisionAndReleaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_atomic_release_supersedes_prior_revision_and_restricts_production_visibility(): void
    {
        $qeRole = Role::firstOrCreate(['name' => 'quality_engineer'], ['display_name' => 'Quality Engineer']);
        $prodRole = Role::firstOrCreate(['name' => 'production'], ['display_name' => 'Production']);

        $qe = User::factory()->create();
        $qe->roles()->attach($qeRole);

        $prodUser = User::factory()->create();
        $prodUser->roles()->attach($prodRole);

        $part = Part::create([
            'part_number' => 'PRT-REV-001',
            'name' => 'Rotor Assembly',
            'revision' => 'A',
            'status' => 'draft',
            'owner_id' => $qe->id,
        ]);

        $revA = PartRevision::create([
            'part_id' => $part->id,
            'revision' => 'A',
            'state' => RevisionState::APPROVED->value,
            'created_by' => $qe->id,
        ]);

        // Production cannot view unreleased part
        $this->actingAs($prodUser)->get(route('parts.show', $part))->assertStatus(403);

        // Missing APQP artifacts block release
        $releaseService = app(ReleaseControlService::class);
        $checkBlocked = $releaseService->canReleaseRevision($revA);
        $this->assertFalse($checkBlocked['can_release']);

        // Add all required approved artifacts
        Drawing::create(['drawing_number' => 'DRW-1', 'title' => 'D1', 'part_id' => $part->id, 'status' => 'active', 'owner_id' => $qe->id]);
        Dfmea::create(['title' => 'DF1', 'part_id' => $part->id, 'status' => 'active', 'owner_id' => $qe->id]);
        Pfmea::create(['title' => 'PF1', 'part_id' => $part->id, 'status' => 'active', 'owner_id' => $qe->id]);
        ControlPlan::create(['title' => 'CP1', 'part_id' => $part->id, 'status' => 'active', 'owner_id' => $qe->id]);
        WorkInstruction::create(['title' => 'WI1', 'content' => 'Run', 'part_id' => $part->id, 'status' => 'active', 'locked' => false, 'owner_id' => $qe->id]);
        $ppap = PpapPackage::create(['part_id' => $part->id, 'part_revision_id' => $revA->id, 'level' => 3, 'status' => 'approved', 'owner_id' => $qe->id]);

        $this->actingAs($qe)->post(route('part-revisions.release', $revA))->assertRedirect();

        $revA->refresh();
        $this->assertEquals(RevisionState::RELEASED, $revA->state);
        $this->assertTrue($revA->isImmutable());

        // Production can now view the part
        $this->actingAs($prodUser)->get(route('parts.show', $part))->assertStatus(200);

        // Create and release Revision B -> supersedes Revision A
        $revB = PartRevision::create([
            'part_id' => $part->id,
            'revision' => 'B',
            'state' => RevisionState::APPROVED->value,
            'created_by' => $qe->id,
        ]);

        $releaseService->releaseRevision($revB, $qe);

        $revA->refresh();
        $revB->refresh();
        $this->assertEquals(RevisionState::SUPERSEDED, $revA->state);
        $this->assertEquals($revB->id, $revA->superseded_by_id);
        $this->assertEquals(RevisionState::RELEASED, $revB->state);
        $this->assertEquals('B', $part->fresh()->revision);
    }
}

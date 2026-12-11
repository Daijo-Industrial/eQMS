<?php

namespace Tests\Feature;

use App\Enums\RevisionState;
use App\Models\ChangeRequest;
use App\Models\Part;
use App\Models\PartBomItem;
use App\Models\PartRevision;
use App\Models\PpapPackage;
use App\Models\Role;
use App\Models\User;
use App\Services\ChangeRequestService;
use App\Services\ReleaseControlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BomChangeImpactPropagationTest extends TestCase
{
    use RefreshDatabase;

    public function test_child_part_ecr_recursively_populates_deduplicated_parent_impacts_and_blocks_parent_release(): void
    {
        $role = Role::firstOrCreate(['name' => 'quality_engineer'], ['display_name' => 'QE', 'description' => 'QE']);
        $user = User::factory()->create();
        $user->roles()->attach($role);
        $this->actingAs($user);

        // 3-level BOM: parent -> sub -> leaf
        $parent = Part::create(['part_number' => 'PAR-100', 'name' => 'Top Assembly', 'revision' => 'A', 'status' => 'active']);
        $parentRev = PartRevision::create(['part_id' => $parent->id, 'revision' => 'A', 'state' => RevisionState::APPROVED->value]);
        $parentPpap = PpapPackage::create(['part_id' => $parent->id, 'part_revision_id' => $parentRev->id, 'level' => 3, 'status' => 'approved']);

        $sub = Part::create(['part_number' => 'SUB-200', 'name' => 'Sub Assembly', 'revision' => 'A', 'status' => 'active']);
        $subRev = PartRevision::create(['part_id' => $sub->id, 'revision' => 'A', 'state' => RevisionState::APPROVED->value]);
        PpapPackage::create(['part_id' => $sub->id, 'part_revision_id' => $subRev->id, 'level' => 3, 'status' => 'approved']);

        $leaf = Part::create(['part_number' => 'T3-300', 'name' => 'Tier-3 Material', 'revision' => 'A', 'status' => 'active']);
        $leafRev = PartRevision::create(['part_id' => $leaf->id, 'revision' => 'A', 'state' => RevisionState::APPROVED->value]);
        PpapPackage::create(['part_id' => $leaf->id, 'part_revision_id' => $leafRev->id, 'level' => 3, 'status' => 'approved']);

        PartBomItem::create([
            'parent_part_revision_id' => $parentRev->id,
            'child_part_id' => $sub->id,
            'child_part_revision_id' => $subRev->id,
            'is_ppap_required' => true,
        ]);
        PartBomItem::create([
            'parent_part_revision_id' => $subRev->id,
            'child_part_id' => $leaf->id,
            'child_part_revision_id' => $leafRev->id,
            'is_ppap_required' => true,
        ]);

        /** @var ChangeRequestService $crService */
        $crService = app(ChangeRequestService::class);
        $cr = $crService->create([
            'title' => 'Tier-3 Resin Formulation Change',
            'affected_entity_type' => 'Part',
            'affected_entity_id' => $leaf->id,
            'category_4m' => 'material',
            'change_nature' => 'permanent',
        ]);

        // Impacts should include sub, parent, and parent's PPAP package
        $impactKeys = $cr->impacts()
            ->get()
            ->map(fn ($i) => "{$i->entity_type}:{$i->entity_id}")
            ->all();

        $this->assertContains("Part:{$sub->id}", $impactKeys);
        $this->assertContains("Part:{$parent->id}", $impactKeys);
        $this->assertContains("PpapPackage:{$parentPpap->id}", $impactKeys);

        // Ensure strict deduplication
        $this->assertSame(count($impactKeys), count(array_unique($impactKeys)));

        // Parent release must be blocked while child ECR is unresolved
        $releaseService = app(ReleaseControlService::class);
        $blocked = $releaseService->canReleaseRevision($parentRev);
        $this->assertFalse($blocked['can_release']);
        $this->assertTrue(collect($blocked['blockers'])->contains(fn ($b) => str_contains($b, 'BOM child Engineering Change Request')));

        // Resolving child ECR removes that blocker
        $crService->resolve($cr, 'Approved after Tier-3 PPAP resubmission');
        $afterResolve = $releaseService->canReleaseRevision($parentRev);
        $this->assertFalse(collect($afterResolve['blockers'])->contains(fn ($b) => str_contains($b, 'BOM child Engineering Change Request')));
    }
}

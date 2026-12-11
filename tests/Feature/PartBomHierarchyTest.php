<?php

namespace Tests\Feature;

use App\Enums\RevisionState;
use App\Models\Part;
use App\Models\PartBomItem;
use App\Models\PartRevision;
use App\Models\PpapPackage;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\BomHierarchyService;
use App\Services\ReleaseControlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PartBomHierarchyTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName],
            ['display_name' => ucwords(str_replace('_', ' ', $roleName)), 'description' => $roleName]
        );
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }

    public function test_sqe_can_add_update_and_delete_bom_items_with_cycle_protection(): void
    {
        $sqe = $this->makeUserWithRole('quality_engineer');

        $parent = Part::create(['part_number' => 'ASM-100', 'name' => 'Parent Assembly', 'revision' => 'A', 'status' => 'draft']);
        $parentRev = PartRevision::create(['part_id' => $parent->id, 'revision' => 'A', 'state' => RevisionState::DRAFT->value]);

        $sub = Part::create(['part_number' => 'SUB-200', 'name' => 'Sub Assembly', 'revision' => 'A', 'status' => 'draft']);
        $subRev = PartRevision::create(['part_id' => $sub->id, 'revision' => 'A', 'state' => RevisionState::DRAFT->value]);

        $leaf = Part::create(['part_number' => 'RAW-300', 'name' => 'Tier-3 Component', 'revision' => 'A', 'status' => 'draft']);

        // Add sub to parent
        $this->actingAs($sqe)
            ->postJson(route('parts.bom.store', [$parent, $parentRev]), [
                'child_part_id' => $sub->id,
                'child_part_revision_id' => $subRev->id,
                'quantity' => 2,
                'unit' => 'pcs',
                'sourcing_type' => 'in_house',
                'is_ppap_required' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('child_part_id', $sub->id);

        // Add leaf to sub
        $this->actingAs($sqe)
            ->postJson(route('parts.bom.store', [$sub, $subRev]), [
                'child_part_id' => $leaf->id,
                'sourcing_type' => 'purchased',
            ])
            ->assertCreated();

        // Reject self-reference
        $this->actingAs($sqe)
            ->postJson(route('parts.bom.store', [$parent, $parentRev]), [
                'child_part_id' => $parent->id,
            ])
            ->assertStatus(422);

        // Reject multi-level circular reference (leaf -> parent)
        $leafRev = PartRevision::create(['part_id' => $leaf->id, 'revision' => 'A', 'state' => RevisionState::DRAFT->value]);
        $this->actingAs($sqe)
            ->postJson(route('parts.bom.store', [$leaf, $leafRev]), [
                'child_part_id' => $parent->id,
            ])
            ->assertStatus(422);

        // Update quantity and waiver flag
        $item = PartBomItem::where('parent_part_revision_id', $parentRev->id)->firstOrFail();
        $this->actingAs($sqe)
            ->patchJson(route('parts.bom.update', [$parent, $parentRev, $item]), [
                'quantity' => 4,
                'is_ppap_required' => false,
                'ppap_waiver_reason' => 'Legacy commercial off-the-shelf component',
            ])
            ->assertOk()
            ->assertJsonPath('is_ppap_required', false);

        // Recursive upward traversal from leaf finds both sub and parent
        $bomService = app(BomHierarchyService::class);
        $ancestorPartIds = $bomService->getAncestorParts($leaf->id)->pluck('part.id')->unique()->values()->all();
        $this->assertEqualsCanonicalizing([$sub->id, $parent->id], $ancestorPartIds);

        // Delete item
        $this->actingAs($sqe)
            ->deleteJson(route('parts.bom.destroy', [$parent, $parentRev, $item]))
            ->assertOk();
        $this->assertDatabaseMissing('part_bom_items', ['id' => $item->id]);
    }

    public function test_required_child_ppap_blocks_parent_release_until_approved_or_non_required(): void
    {
        $parent = Part::create(['part_number' => 'ASM-500', 'name' => 'Parent', 'revision' => 'A', 'status' => 'active']);
        $parentRev = PartRevision::create(['part_id' => $parent->id, 'revision' => 'A', 'state' => RevisionState::APPROVED->value]);

        $child = Part::create(['part_number' => 'T3-501', 'name' => 'Tier-3 Bolt', 'revision' => 'A', 'status' => 'active']);
        $bomItem = PartBomItem::create([
            'parent_part_revision_id' => $parentRev->id,
            'child_part_id' => $child->id,
            'sourcing_type' => 'purchased',
            'is_ppap_required' => true,
        ]);

        $releaseService = app(ReleaseControlService::class);

        // Missing child PPAP blocks parent release
        $check = $releaseService->canReleaseRevision($parentRev);
        $this->assertFalse($check['can_release']);
        $this->assertTrue(collect($check['blockers'])->contains(fn ($b) => str_contains($b, 'T3-501')));
        $this->assertSame(0, $parentRev->bom_readiness['percent']);

        // Draft/pending child PPAP still blocks
        $childPpap = PpapPackage::create([
            'part_id' => $child->id,
            'level' => 3,
            'status' => 'draft',
        ]);
        $checkDraft = $releaseService->canReleaseRevision($parentRev);
        $this->assertTrue(collect($checkDraft['blockers'])->contains(fn ($b) => str_contains($b, 'T3-501')));

        // Approved child PPAP clears BOM blocker
        $childPpap->update(['status' => 'approved']);
        $checkApproved = $releaseService->canReleaseRevision($parentRev);
        $this->assertFalse(collect($checkApproved['blockers'])->contains(fn ($b) => str_contains($b, 'T3-501')));
        $this->assertSame(100, $parentRev->bom_readiness['percent']);

        // Missing PPAP does NOT block when is_ppap_required is false
        $childPpap->delete();
        $bomItem->update(['is_ppap_required' => false]);
        $checkOptional = $releaseService->canReleaseRevision($parentRev);
        $this->assertFalse(collect($checkOptional['blockers'])->contains(fn ($b) => str_contains($b, 'T3-501')));
    }

    public function test_sqe_can_upload_tier3_document_directly_without_supplier_login(): void
    {
        Storage::fake('local');

        $sqe = $this->makeUserWithRole('quality_engineer');
        $supplier = Supplier::create([
            'name' => 'Small Machine Shop LLC',
            'code' => 'SMS-01',
            'contact_email' => 'shop@example.test',
        ]);
        $childPart = Part::create([
            'part_number' => 'T3-900',
            'name' => 'Purchased Bracket',
            'revision' => 'A',
            'supplier_id' => $supplier->id,
            'status' => 'draft',
        ]);

        $ppap = $childPart->primary_ppap_package;
        $element = $ppap->elements()->firstOrFail();

        $this->actingAs($sqe)
            ->put(route('ppap.elements.update', [$ppap, $element]), [
                'file' => UploadedFile::fake()->create('tier3-coc.pdf', 120, 'application/pdf'),
                'status' => 'pending',
                'document_tag' => 'CoC',
                'comments' => 'Uploaded by SQE on behalf of Tier-3 vendor',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('ppap_element_files', [
            'ppap_element_id' => $element->id,
            'file_name' => 'tier3-coc.pdf',
            'uploaded_by' => $sqe->id,
        ]);
    }
}

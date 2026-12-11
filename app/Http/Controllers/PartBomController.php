<?php

namespace App\Http\Controllers;

use App\Models\Part;
use App\Models\PartBomItem;
use App\Models\PartRevision;
use App\Services\AuditService;
use App\Services\BomHierarchyService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class PartBomController extends Controller
{
    public function __construct(
        protected BomHierarchyService $bomHierarchy,
        protected AuditService $auditService
    ) {}

    public function store(Request $request, Part $part, PartRevision $partRevision)
    {
        abort_unless((int) $partRevision->part_id === (int) $part->id, 404);

        $data = $request->validate([
            'child_part_id' => 'required|exists:parts,id',
            'child_part_revision_id' => 'nullable|exists:part_revisions,id',
            'quantity' => 'nullable|numeric|min:0.0001',
            'unit' => 'nullable|string|max:30',
            'sourcing_type' => 'nullable|in:purchased,in_house,assembly',
            'is_ppap_required' => 'nullable|boolean',
            'ppap_waiver_reason' => 'nullable|string|max:1000',
            'sort_order' => 'nullable|integer|min:0',
            'notes' => 'nullable|string|max:2000',
        ]);

        try {
            $item = $this->bomHierarchy->addBomItem($partRevision, $data);
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['child_part_id' => $e->getMessage()])->withInput();
        }

        if ($request->expectsJson()) {
            return response()->json($item->load('childPart', 'childRevision'), 201);
        }

        return back()->with('success', 'BOM child part added.');
    }

    public function update(Request $request, Part $part, PartRevision $partRevision, PartBomItem $bomItem)
    {
        abort_unless(
            (int) $partRevision->part_id === (int) $part->id
            && (int) $bomItem->parent_part_revision_id === (int) $partRevision->id,
            404
        );

        $data = $request->validate([
            'child_part_revision_id' => 'nullable|exists:part_revisions,id',
            'quantity' => 'nullable|numeric|min:0.0001',
            'unit' => 'nullable|string|max:30',
            'sourcing_type' => 'nullable|in:purchased,in_house,assembly',
            'is_ppap_required' => 'nullable|boolean',
            'ppap_waiver_reason' => 'nullable|string|max:1000',
            'sort_order' => 'nullable|integer|min:0',
            'notes' => 'nullable|string|max:2000',
        ]);

        $bomItem->update($data);

        $this->auditService->log(
            'bom_item_updated',
            'PartRevision',
            $partRevision->id,
            null,
            "Updated BOM child item #{$bomItem->id} (part #{$bomItem->child_part_id})"
        );

        if ($request->expectsJson()) {
            return response()->json($bomItem->fresh(['childPart', 'childRevision']));
        }

        return back()->with('success', 'BOM item updated.');
    }

    public function destroy(Request $request, Part $part, PartRevision $partRevision, PartBomItem $bomItem)
    {
        abort_unless(
            (int) $partRevision->part_id === (int) $part->id
            && (int) $bomItem->parent_part_revision_id === (int) $partRevision->id,
            404
        );

        $childPartId = $bomItem->child_part_id;
        $bomItem->delete();

        $this->auditService->log(
            'bom_item_removed',
            'PartRevision',
            $partRevision->id,
            null,
            "Removed BOM child part #{$childPartId}"
        );

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return back()->with('success', 'BOM child part removed.');
    }
}

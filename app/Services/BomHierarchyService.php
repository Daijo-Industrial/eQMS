<?php

namespace App\Services;

use App\Models\Part;
use App\Models\PartBomItem;
use App\Models\PartRevision;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class BomHierarchyService
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Add a child part to a parent PartRevision BOM with cycle protection.
     */
    public function addBomItem(PartRevision $parentRevision, array $data): PartBomItem
    {
        $childPartId = (int) $data['child_part_id'];

        if ((int) $parentRevision->part_id === $childPartId) {
            throw new InvalidArgumentException('A part cannot be added as a BOM child of itself.');
        }

        if ($this->wouldCreateCycle((int) $parentRevision->part_id, $childPartId)) {
            throw new InvalidArgumentException('Adding this child part would create a circular BOM reference.');
        }

        $bomItem = PartBomItem::create([
            'parent_part_revision_id' => $parentRevision->id,
            'child_part_id' => $childPartId,
            'child_part_revision_id' => $data['child_part_revision_id'] ?? null,
            'quantity' => $data['quantity'] ?? 1,
            'unit' => $data['unit'] ?? 'ea',
            'sourcing_type' => $data['sourcing_type'] ?? PartBomItem::SOURCING_PURCHASED,
            'is_ppap_required' => array_key_exists('is_ppap_required', $data) ? (bool) $data['is_ppap_required'] : true,
            'ppap_waiver_reason' => $data['ppap_waiver_reason'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'notes' => $data['notes'] ?? null,
        ]);

        $this->auditService->log(
            'bom_item_added',
            'PartRevision',
            $parentRevision->id,
            null,
            "Added BOM child part #{$childPartId} ({$bomItem->sourcing_type}, qty {$bomItem->quantity})"
        );

        return $bomItem;
    }

    /**
     * Check whether linking parentPartId -> childPartId introduces a cycle anywhere in the BOM.
     */
    public function wouldCreateCycle(int $parentPartId, int $childPartId): bool
    {
        if ($parentPartId === $childPartId) {
            return true;
        }

        $queue = [$childPartId];
        $visited = [$childPartId => true];

        while (! empty($queue)) {
            $currentPartId = array_shift($queue);

            $childIds = PartBomItem::query()
                ->whereHas('parentRevision', fn ($q) => $q->where('part_id', $currentPartId))
                ->pluck('child_part_id');

            foreach ($childIds as $nextId) {
                $nextId = (int) $nextId;
                if ($nextId === $parentPartId) {
                    return true;
                }
                if (! isset($visited[$nextId])) {
                    $visited[$nextId] = true;
                    $queue[] = $nextId;
                }
            }
        }

        return false;
    }

    /**
     * Recursively find all ancestor parent Parts/PartRevisions that use the given child part.
     *
     * @return Collection<int, array{part: Part, part_revision: PartRevision, bom_item: PartBomItem}>
     */
    public function getAncestorParts(int $childPartId): Collection
    {
        $queue = [$childPartId];
        $visitedParts = [$childPartId => true];
        $ancestors = collect();

        while (! empty($queue)) {
            $currentChildId = array_shift($queue);

            $items = PartBomItem::query()
                ->with('parentRevision.part')
                ->where('child_part_id', $currentChildId)
                ->get();

            foreach ($items as $item) {
                $parentRev = $item->parentRevision;
                $parentPart = $parentRev?->part;
                if (! $parentRev || ! $parentPart) {
                    continue;
                }

                $ancestors->push([
                    'part' => $parentPart,
                    'part_revision' => $parentRev,
                    'bom_item' => $item,
                ]);

                if (! isset($visitedParts[$parentPart->id])) {
                    $visitedParts[$parentPart->id] = true;
                    $queue[] = (int) $parentPart->id;
                }
            }
        }

        return $ancestors;
    }

    /**
     * Recursively collect all descendant child BOM items beneath a PartRevision.
     *
     * @return Collection<int, PartBomItem>
     */
    public function getDescendantBomItems(PartRevision $revision): Collection
    {
        $queue = [$revision->id];
        $visitedRevisions = [$revision->id => true];
        $results = collect();

        while (! empty($queue)) {
            $currentRevId = array_shift($queue);

            $items = PartBomItem::query()
                ->with(['childPart.revisions', 'childRevision'])
                ->where('parent_part_revision_id', $currentRevId)
                ->get();

            foreach ($items as $item) {
                $results->push($item);

                $childRev = $item->resolvedChildRevision();
                if ($childRev && ! isset($visitedRevisions[$childRev->id])) {
                    $visitedRevisions[$childRev->id] = true;
                    $queue[] = (int) $childRev->id;
                }
            }
        }

        return $results;
    }

    /**
     * Evaluate BOM child PPAP release blockers for a parent PartRevision.
     *
     * @return array<int, string>
     */
    public function getBomBlockers(PartRevision $revision): array
    {
        $blockers = [];

        $bomItems = $revision->bomItems()
            ->with(['childPart.ppapPackages', 'childRevision.ppapPackages'])
            ->orderBy('sort_order')
            ->get();

        foreach ($bomItems as $item) {
            if (! $item->is_ppap_required) {
                continue;
            }

            if (! $item->isSatisfied()) {
                $partNumber = $item->childPart?->part_number ?? "#{$item->child_part_id}";
                $status = $item->childPpapStatus();
                $blockers[] = "Required BOM child part '{$partNumber}' PPAP is not approved or waived (current: {$status}).";
            }
        }

        return $blockers;
    }
}

<?php

namespace App\Services;

use App\Enums\RevisionState;
use App\Models\Characteristic;
use App\Models\Part;
use App\Models\PartRevision;
use App\Models\Drawing;
use App\Models\DrawingRevision;
use App\Models\Dfmea;
use App\Models\Pfmea;
use App\Models\ProcessFlow;
use App\Models\ControlPlan;
use App\Models\WorkInstruction;
use App\Models\PpapPackage;
use App\Models\ChangeRequest;
use App\Models\WorkflowInstance;
use App\Models\WorkflowStep;
use App\Notifications\DownstreamImpactNotification;
use Illuminate\Support\Facades\Notification;

class WorkflowEngine
{
    protected AuditService $auditService;
    protected DependencyGraphService $dependencyGraph;
    protected BomHierarchyService $bomHierarchy;

    public function __construct(
        AuditService $auditService,
        ?DependencyGraphService $dependencyGraph = null,
        ?BomHierarchyService $bomHierarchy = null
    ) {
        $this->auditService = $auditService;
        $this->dependencyGraph = $dependencyGraph ?? app(DependencyGraphService::class);
        $this->bomHierarchy = $bomHierarchy ?? app(BomHierarchyService::class);
    }

    public function trigger(string $entityType, string $event, $entity): void
    {
        if ($entityType === 'Drawing' && in_array($event, ['updated', 'revision_added'])) {
            $this->flagDownstreamEntities($entity, 'review_required');
        } elseif ($entityType === 'ChangeRequest' && $event === 'created') {
            $this->flagDownstreamEntities($entity, 'change_pending');
        } elseif ($entityType === 'PpapPackage' && $event === 'elements_approved') {
            $entity->update(['status' => 'approved']);
            $this->auditService->log('approved', 'PpapPackage', $entity->id, null, 'All elements approved');
        }
    }

    public function canReleaseProduction(Part $part): array
    {
        $blockers = [];

        $isApproved = function($status) {
            $val = is_object($status) && isset($status->value) ? $status->value : (string)$status;
            return in_array($val, ['approved', 'released', 'active']);
        };

        // 1. Drawing Check
        $drawings = $part->drawings;
        if ($drawings->isEmpty()) {
            $blockers[] = 'Engineering Drawing is missing.';
        } else {
            $hasApprovedDrawing = $drawings->contains(fn($d) => $isApproved($d->status));
            if (!$hasApprovedDrawing) {
                $blockers[] = 'Approved Engineering Drawing is required.';
            }
        }

        // 2. DFMEA Check
        $dfmeas = $part->dfmeas;
        if ($dfmeas->isEmpty()) {
            $blockers[] = 'DFMEA documentation is missing.';
        } else {
            $hasApprovedDfmea = $dfmeas->contains(fn($d) => $isApproved($d->status));
            if (!$hasApprovedDfmea) {
                $blockers[] = 'Approved DFMEA is required.';
            }
        }

        // 3. PFMEA Check
        $pfmeas = $part->pfmeas;
        if ($pfmeas->isEmpty()) {
            $blockers[] = 'PFMEA documentation is missing.';
        } else {
            $hasApprovedPfmea = $pfmeas->contains(fn($p) => $isApproved($p->status));
            if (!$hasApprovedPfmea) {
                $blockers[] = 'Approved PFMEA is required.';
            }
        }

        // 4. Control Plan Check
        $controlPlans = $part->controlPlans;
        if ($controlPlans->isEmpty()) {
            $blockers[] = 'Control Plan is missing.';
        } else {
            $hasApprovedControlPlan = $controlPlans->contains(fn($c) => $isApproved($c->status));
            if (!$hasApprovedControlPlan) {
                $blockers[] = 'Approved Control Plan is required.';
            }
        }

        // 5. Work Instructions Check
        $workInstructions = $part->workInstructions;
        if ($workInstructions->isEmpty()) {
            $blockers[] = 'Work Instructions are missing.';
        } else {
            $hasLockedOrUnapproved = $workInstructions->contains(fn($w) => $w->locked || !$isApproved($w->status));
            if ($hasLockedOrUnapproved) {
                $blockers[] = 'All Work Instructions must be unlocked and approved.';
            }
        }

        // 6. PPAP Package Check
        $ppapPackages = $part->ppapPackages;
        if ($ppapPackages->isEmpty()) {
            $blockers[] = 'PPAP Package submission is missing.';
        } else {
            $hasApprovedPpap = $ppapPackages->contains(fn($p) => $isApproved($p->status));
            if (!$hasApprovedPpap) {
                $blockers[] = 'Approved PPAP Package is required.';
            }
        }

        return [
            'can_release' => empty($blockers),
            'blockers' => $blockers
        ];
    }

    public function propagateImpact(string $entityType, int $entityId): array
    {
        $impacted = [];
        $part = $this->resolvePartFromEntity($entityType, $entityId);

        if (! $part) {
            return $impacted;
        }

        // Sync and traverse explicit dependency graph first
        $this->dependencyGraph->syncPartChain($part);
        $graphNodes = $this->dependencyGraph->getDownstreamGraph($entityType, $entityId);
        $seen = [];

        $pushUnique = function (string $type, int $id, string $name, string $details) use (&$impacted, &$seen): void {
            $key = "{$type}:{$id}";
            if (isset($seen[$key])) {
                return;
            }
            $seen[$key] = true;
            $impacted[] = [
                'entity_type' => $type,
                'entity_id' => $id,
                'name' => $name,
                'details' => $details,
            ];
        };

        foreach ($graphNodes as $node) {
            $pushUnique(
                $node['entity_type'],
                (int) $node['entity_id'],
                "{$node['entity_type']} #{$node['entity_id']}",
                "Dependency: {$node['dependency_type']}"
            );
        }

        // Collect downstream entities in dependency chain
        foreach ($part->drawings as $d) {
            $pushUnique('Drawing', (int) $d->id, $d->title ?? "Drawing #{$d->id}", 'Status: '.($d->status?->value ?? (string) $d->status));
        }

        foreach ($part->dfmeas as $df) {
            $pushUnique('DFMEA', (int) $df->id, $df->title ?? "DFMEA #{$df->id}", 'Status: '.($df->status?->value ?? (string) $df->status));
        }

        foreach ($part->pfmeas as $pf) {
            $pushUnique('PFMEA', (int) $pf->id, $pf->title ?? "PFMEA #{$pf->id}", 'Status: '.($pf->status?->value ?? (string) $pf->status));
        }

        foreach ($part->processFlows as $flow) {
            $pushUnique('ProcessFlow', (int) $flow->id, $flow->title ?? "Process Flow #{$flow->id}", "Revision: {$flow->revision}");
        }

        foreach ($part->controlPlans as $cp) {
            $pushUnique('ControlPlan', (int) $cp->id, $cp->title ?? "Control Plan #{$cp->id}", "Type: {$cp->type}");
        }

        foreach ($part->workInstructions as $wi) {
            $pushUnique('WorkInstruction', (int) $wi->id, $wi->title ?? "Work Instruction #{$wi->id}", $wi->locked ? 'Locked' : 'Unlocked');
        }

        foreach ($part->ppapPackages as $ppap) {
            $pushUnique('PpapPackage', (int) $ppap->id, "PPAP Level {$ppap->level} Package", 'Status: '.($ppap->status?->value ?? (string) $ppap->status));
        }

        // Recursively propagate upward through BOM to parent assemblies and their PPAP packages
        $ancestors = $this->bomHierarchy->getAncestorParts($part->id);
        foreach ($ancestors as $ancestor) {
            $parentPart = $ancestor['part'];
            $parentRev = $ancestor['part_revision'];
            $reason = "Parent assembly impacted via BOM from Part {$part->part_number}";

            $pushUnique('Part', (int) $parentPart->id, $parentPart->part_number, $reason);
            $pushUnique('PartRevision', (int) $parentRev->id, "{$parentPart->part_number} Rev {$parentRev->revision}", $reason);

            foreach ($parentPart->ppapPackages as $parentPpap) {
                $pushUnique(
                    'PpapPackage',
                    (int) $parentPpap->id,
                    "PPAP Level {$parentPpap->level} ({$parentPart->part_number})",
                    $reason
                );
            }
        }

        return $impacted;
    }

    protected function resolvePartFromEntity(string $entityType, int $entityId): ?Part
    {
        $type = class_basename($entityType);

        return match ($type) {
            'Part' => Part::find($entityId),
            'PartRevision' => PartRevision::find($entityId)?->part,
            'Drawing' => Drawing::find($entityId)?->part,
            'DrawingRevision' => DrawingRevision::find($entityId)?->drawing?->part,
            'Characteristic' => Characteristic::find($entityId)?->part,
            'ChangeRequest' => ($cr = ChangeRequest::find($entityId)) && $cr->affected_entity_type
                ? $this->resolvePartFromEntity($cr->affected_entity_type, (int) $cr->affected_entity_id)
                : null,
            default => null,
        };
    }

    public function flagDownstreamEntities($entity, string $status): void
    {
        $part = null;

        if ($entity instanceof Part) {
            $part = $entity;
        } elseif ($entity instanceof PartRevision) {
            $part = $entity->part;
        } elseif ($entity instanceof Drawing) {
            $part = $entity->part;
        } elseif ($entity instanceof DrawingRevision) {
            $part = $entity->drawing?->part;
        } elseif ($entity instanceof Characteristic) {
            $part = $entity->part;
        } elseif ($entity instanceof ChangeRequest && $entity->affected_entity_type) {
            $part = $this->resolvePartFromEntity($entity->affected_entity_type, (int) $entity->affected_entity_id);
        }

        if (! $part) {
            return;
        }

        // Flag any currently released PartRevision as review_required so production release is blocked
        foreach ($part->revisions()->where('state', RevisionState::RELEASED->value)->get() as $releasedRev) {
            $releasedRev->update(['state' => RevisionState::REVIEW_REQUIRED->value]);
            $this->auditService->log(
                'status_updated',
                'PartRevision',
                $releasedRev->id,
                $releasedRev->revision,
                "Flagged {$status} due to upstream change",
                null,
                null,
                RevisionState::RELEASED->value,
                RevisionState::REVIEW_REQUIRED->value
            );
        }

        // Flag DFMEAs
        foreach ($part->dfmeas as $dfmea) {
            $dfmea->update(['status' => 'review_required']);
            $this->auditService->log('status_updated', 'Dfmea', $dfmea->id, null, "Flagged {$status} due to upstream change");
            $this->notifyOwner($dfmea->owner, 'DFMEA Review Required', "DFMEA #{$dfmea->id} requires review due to upstream drawing/part update.");
        }

        // Flag PFMEAs
        foreach ($part->pfmeas as $pfmea) {
            $pfmea->update(['status' => 'review_required']);
            $this->auditService->log('status_updated', 'Pfmea', $pfmea->id, null, "Flagged {$status} due to upstream change");
            $this->notifyOwner($pfmea->owner, 'PFMEA Review Required', "PFMEA #{$pfmea->id} requires review due to upstream drawing/part update.");
        }

        // Flag Process Flows
        foreach ($part->processFlows as $flow) {
            $flow->update(['status' => 'review_required']);
            $this->auditService->log('status_updated', 'ProcessFlow', $flow->id, null, "Flagged {$status} due to upstream change");
            $this->notifyOwner($flow->owner, 'Process Flow Review Required', "Process Flow #{$flow->id} requires review.");
        }

        // Flag Control Plans
        foreach ($part->controlPlans as $cp) {
            $cp->update(['status' => 'outdated']);
            $this->auditService->log('status_updated', 'ControlPlan', $cp->id, null, "Flagged outdated due to upstream change");
            $this->notifyOwner($cp->owner, 'Control Plan Outdated', "Control Plan #{$cp->id} marked outdated due to upstream engineering change.");
        }

        // Lock Work Instructions
        foreach ($part->workInstructions as $wi) {
            $wi->update([
                'status' => 'review_required',
                'locked' => true,
                'locked_reason' => 'Upstream engineering document update'
            ]);
            $this->auditService->log('locked', 'WorkInstruction', $wi->id, null, 'Work Instruction locked due to upstream change');
            $this->notifyOwner($wi->owner, 'Work Instruction Locked', "Work Instruction #{$wi->id} locked due to upstream change.");
        }

        // Flag PPAP Packages
        foreach ($part->ppapPackages as $ppap) {
            $ppap->update(['status' => 'review_required']);
            $this->auditService->log('status_updated', 'PpapPackage', $ppap->id, null, "PPAP status set to review_required due to upstream change");
            $this->notifyOwner($ppap->owner, 'PPAP Review Required', "PPAP Package #{$ppap->id} requires review due to upstream engineering change.");
        }
    }

    public function executeStep(WorkflowInstance $instance, WorkflowStep $step): void
    {
        $instance->update([
            'current_step_id' => $step->id,
            'status' => 'active'
        ]);

        $this->auditService->log('workflow_step_executed', 'WorkflowInstance', $instance->id, null, "Executed step {$step->sequence}: {$step->name}");
    }

    protected function notifyOwner($owner, string $title, string $message): void
    {
        if ($owner && class_exists(DownstreamImpactNotification::class)) {
            try {
                $owner->notify(new DownstreamImpactNotification($title, $message));
            } catch (\Throwable $e) {
                // Ignore if notification table or mailer is not configured
            }
        }
    }
}

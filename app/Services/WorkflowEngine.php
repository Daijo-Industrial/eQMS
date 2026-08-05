<?php

namespace App\Services;

use App\Models\Part;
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

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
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

        $part = null;

        $type = class_basename($entityType);

        if ($type === 'Part') {
            $part = Part::find($entityId);
        } elseif ($type === 'Drawing') {
            $drawing = Drawing::find($entityId);
            $part = $drawing?->part;
        } elseif ($type === 'ChangeRequest') {
            $cr = ChangeRequest::find($entityId);
            if ($cr && $cr->affected_entity_type) {
                $targetType = class_basename($cr->affected_entity_type);
                if ($targetType === 'Part') {
                    $part = Part::find($cr->affected_entity_id);
                } elseif ($targetType === 'Drawing') {
                    $drawing = Drawing::find($cr->affected_entity_id);
                    $part = $drawing?->part;
                }
            }
        }

        if (!$part) {
            return $impacted;
        }

        // Collect downstream entities in dependency chain
        foreach ($part->drawings as $d) {
            $impacted[] = [
                'entity_type' => 'Drawing',
                'entity_id' => $d->id,
                'name' => $d->title ?? "Drawing #{$d->id}",
                'details' => "Status: " . ($d->status?->value ?? (string)$d->status)
            ];
        }

        foreach ($part->dfmeas as $df) {
            $impacted[] = [
                'entity_type' => 'DFMEA',
                'entity_id' => $df->id,
                'name' => $df->title ?? "DFMEA #{$df->id}",
                'details' => "Status: " . ($df->status?->value ?? (string)$df->status)
            ];
        }

        foreach ($part->pfmeas as $pf) {
            $impacted[] = [
                'entity_type' => 'PFMEA',
                'entity_id' => $pf->id,
                'name' => $pf->title ?? "PFMEA #{$pf->id}",
                'details' => "Status: " . ($pf->status?->value ?? (string)$pf->status)
            ];
        }

        foreach ($part->processFlows as $flow) {
            $impacted[] = [
                'entity_type' => 'ProcessFlow',
                'entity_id' => $flow->id,
                'name' => $flow->title ?? "Process Flow #{$flow->id}",
                'details' => "Revision: {$flow->revision}"
            ];
        }

        foreach ($part->controlPlans as $cp) {
            $impacted[] = [
                'entity_type' => 'ControlPlan',
                'entity_id' => $cp->id,
                'name' => $cp->title ?? "Control Plan #{$cp->id}",
                'details' => "Type: {$cp->type}"
            ];
        }

        foreach ($part->workInstructions as $wi) {
            $impacted[] = [
                'entity_type' => 'WorkInstruction',
                'entity_id' => $wi->id,
                'name' => $wi->title ?? "Work Instruction #{$wi->id}",
                'details' => $wi->locked ? 'Locked' : 'Unlocked'
            ];
        }

        foreach ($part->ppapPackages as $ppap) {
            $impacted[] = [
                'entity_type' => 'PpapPackage',
                'entity_id' => $ppap->id,
                'name' => "PPAP Level {$ppap->level} Package",
                'details' => "Status: " . ($ppap->status?->value ?? (string)$ppap->status)
            ];
        }

        return $impacted;
    }

    public function flagDownstreamEntities($entity, string $status): void
    {
        $part = null;

        if ($entity instanceof Part) {
            $part = $entity;
        } elseif ($entity instanceof Drawing) {
            $part = $entity->part;
        } elseif ($entity instanceof DrawingRevision) {
            $part = $entity->drawing?->part;
        } elseif ($entity instanceof ChangeRequest && $entity->affected_entity_type === 'Part') {
            $part = Part::find($entity->affected_entity_id);
        }

        if (!$part) {
            return;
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

<?php

namespace App\Services;

use App\Models\AuditEvent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class AuditService
{
    public function log(
        string $action,
        string $entityType,
        int $entityId,
        ?string $revision = null,
        ?string $reason = null,
        ?int $changeOrderId = null,
        ?array $metadata = null,
        ?string $previousState = null,
        ?string $newState = null
    ): AuditEvent {
        $req = app()->bound('request') ? request() : null;
        $requestId = $req?->attributes->get('request_id');
        if (! $requestId) {
            $requestId = Str::uuid()->toString();
            $req?->attributes->set('request_id', $requestId);
        }

        return AuditEvent::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()?->name,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'revision' => $revision,
            'previous_state' => $previousState,
            'new_state' => $newState,
            'reason' => $reason,
            'change_order_id' => $changeOrderId,
            'metadata' => $metadata,
            'request_id' => $requestId,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent(),
        ]);
    }

    public function getEntityAudit(string $entityType, int $entityId): Collection
    {
        return AuditEvent::where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getRecent(int $limit = 50): Collection
    {
        return AuditEvent::with('user')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    public function search(array $filters): LengthAwarePaginator
    {
        $query = AuditEvent::with('user');

        if (!empty($filters['entity_type'])) {
            $query->where('entity_type', $filters['entity_type']);
        }

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (!empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query->orderBy('created_at', 'desc')->paginate(15);
    }
}

<?php

namespace App\Traits;

use App\Models\AuditEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait Auditable
{
    public static function bootAuditable()
    {
        static::created(function (Model $model) {
            $model->logAuditEvent('created');
        });

        static::updated(function (Model $model) {
            $model->logAuditEvent('updated');
        });

        static::deleted(function (Model $model) {
            $model->logAuditEvent('deleted');
        });
    }

    protected function logAuditEvent(string $action)
    {
        $user = Auth::user();
        
        AuditEvent::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'System',
            'action' => $action,
            'entity_type' => static::class,
            'entity_id' => $this->id,
            'revision' => $this->revision ?? null,
            'metadata' => $action === 'updated' ? json_encode($this->getDirty()) : json_encode($this->getAttributes()),
            'ip_address' => request()->ip(),
        ]);
    }
}

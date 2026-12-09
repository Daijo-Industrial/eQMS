<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class AuditEvent
 */
class AuditEvent extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'user_name',
        'action',
        'entity_type',
        'entity_id',
        'revision',
        'previous_state',
        'new_state',
        'reason',
        'change_order_id',
        'metadata',
        'request_id',
        'ip_address',
        'user_agent',
    ];

    /**
     * Enforce append-only immutability on audit events.
     */
    protected static function booted(): void
    {
        static::updating(function () {
            throw new \RuntimeException('Audit events are append-only and cannot be modified.');
        });

        static::deleting(function () {
            throw new \RuntimeException('Audit events are append-only and cannot be deleted.');
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    /**
     * Get the user relation.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

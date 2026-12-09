<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApqpGateProgress extends Model
{
    protected $table = 'apqp_gate_progress';

    public const STANDARD_GATES = [
        1 => 'Planning',
        2 => 'Product Design',
        3 => 'Process Design',
        4 => 'Product & Process Validation',
        5 => 'Feedback / Assessment / Corrective Action',
        6 => 'Production Release',
    ];

    protected $fillable = [
        'part_revision_id',
        'gate_number',
        'gate_name',
        'status',
        'completed_at',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    public function partRevision(): BelongsTo
    {
        return $this->belongsTo(PartRevision::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

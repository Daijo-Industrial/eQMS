<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CharacteristicLink extends Model
{
    use HasFactory;

    protected $fillable = [
        'characteristic_id',
        'linkable_type',
        'linkable_id',
        'role',
        'risk_rating',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'risk_rating' => 'integer',
        ];
    }

    public function characteristic(): BelongsTo
    {
        return $this->belongsTo(Characteristic::class);
    }

    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }
}

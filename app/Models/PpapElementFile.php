<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PpapElementFile extends Model
{
    use HasFactory;

    protected $table = 'ppap_element_files';

    protected $fillable = [
        'ppap_element_id',
        'file_path',
        'file_name',
        'file_size',
        'document_tag',
        'expiration_date',
        'uploaded_by'
    ];

    protected $casts = [
        'expiration_date' => 'date',
    ];

    public function ppapElement(): BelongsTo
    {
        return $this->belongsTo(PpapElement::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expiration_date ? $this->expiration_date->isPast() : false;
    }

    public function getExpiresSoonAttribute(): bool
    {
        return $this->expiration_date ? ($this->expiration_date->isFuture() && $this->expiration_date->diffInDays(now()) <= 30) : false;
    }
}

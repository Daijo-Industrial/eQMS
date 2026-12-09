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
        'sha256',
        'mime_type',
        'document_tag',
        'expiration_date',
        'uploaded_by',
        'approval_status',
        'audit_remarks',
        'reviewer_id',
        'reviewed_at',
        'version',
        'is_superseded',
        'is_active',
    ];

    protected $casts = [
        'expiration_date' => 'date',
        'reviewed_at' => 'datetime',
        'is_superseded' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function ppapElement(): BelongsTo
    {
        return $this->belongsTo(PpapElement::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function getIsExpiredAttribute(): bool
    {
        if (!$this->expiration_date) {
            return false;
        }

        return $this->expiration_date->endOfDay()->isPast();
    }

    public function getDaysUntilExpirationAttribute(): ?int
    {
        if (!$this->expiration_date) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->expiration_date->startOfDay(), false);
    }

    public function getExpiresSoonAttribute(): bool
    {
        $days = $this->days_until_expiration;

        return $days !== null && $days >= 0 && $days <= 30 && !$this->is_expired;
    }

    public function getFormattedSizeAttribute(): string
    {
        if (!$this->file_size) {
            return '0 B';
        }

        $bytes = (int) $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 1) . ' ' . $units[$i];
    }

    public function getShortSha256Attribute(): ?string
    {
        return $this->sha256 ? substr($this->sha256, 0, 10) . '...' : null;
    }
}

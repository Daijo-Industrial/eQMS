<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class PpapElementHistory
 */
class PpapElementHistory extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'ppap_element_id',
        'user_id',
        'action',
        'comments'
    ];

    /**
     * Get the ppapElement relation.
     */
    public function ppapElement(): BelongsTo
    {
        return $this->belongsTo(PpapElement::class);
    }

    /**
     * Get the user relation.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

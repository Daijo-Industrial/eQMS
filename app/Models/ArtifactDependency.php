<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArtifactDependency extends Model
{
    protected $fillable = [
        'source_entity_type',
        'source_entity_id',
        'target_entity_type',
        'target_entity_id',
        'dependency_type',
        'required',
    ];

    protected function casts(): array
    {
        return [
            'required' => 'boolean',
        ];
    }
}

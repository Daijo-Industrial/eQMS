<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PpapElementDefinition extends Model
{
    protected $fillable = [
        'element_number',
        'element_key',
        'name',
        'description',
        'default_required',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'default_required' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order');
    }

    /**
     * Return active element definitions as [element_key => name] pairs.
     *
     * @return array<string, string>
     */
    public static function activeElementsMap(): array
    {
        $defs = static::active()->ordered()->get();
        if ($defs->isNotEmpty()) {
            return $defs->pluck('name', 'element_key')->all();
        }

        // Fallback if table has not been seeded yet
        $defaults = [
            'Design Records',
            'Engineering Change Documents',
            'Customer Engineering Approval',
            'Design Failure Mode and Effects Analysis (DFMEA)',
            'Process Flow Diagram',
            'Process Failure Mode and Effects Analysis (PFMEA)',
            'Control Plan',
            'Measurement System Analysis (MSA) Studies',
            'Dimensional Results',
            'Records of Material / Performance Test Results',
            'Initial Process Studies (Capability Studies)',
            'Qualified Laboratory Documentation',
            'Appearance Approval Report (AAR)',
            'Sample Production Parts',
            'Master Sample',
            'Checking Aids',
            'Customer Specific Requirements',
            'Part Submission Warrant (PSW)',
        ];

        $map = [];
        foreach ($defaults as $index => $name) {
            $map['element_'.($index + 1)] = $name;
        }

        return $map;
    }
}

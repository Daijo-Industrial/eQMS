<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDfmeaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'part_id' => 'required|exists:parts,id',
            'number' => 'nullable|string|max:100',
            'title' => 'nullable|string|max:255',
            'revision' => 'nullable|string|max:10',
            'drawing_id' => 'nullable|exists:drawings,id',
            'description' => 'nullable|string',
            'failure_mode' => 'nullable|string',
            'cause' => 'nullable|string',
            'effect' => 'nullable|string',
            'severity' => 'nullable|integer|min:1|max:10',
            'occurrence' => 'nullable|integer|min:1|max:10',
            'detection' => 'nullable|integer|min:1|max:10',
            'recommended_actions' => 'nullable|string',
        ];
    }
}

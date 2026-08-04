<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreChangeRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => 'required|in:low,medium,high,critical',
            'entity_type' => 'nullable|string',
            'entity_id' => 'nullable|integer',
            'affected_entity_type' => 'nullable|string',
            'affected_entity_id' => 'nullable|integer',
        ];
    }
}

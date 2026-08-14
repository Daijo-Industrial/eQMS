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
            'cr_number' => 'nullable|string|max:100|unique:change_requests,cr_number',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'before_condition' => 'nullable|string',
            'after_condition' => 'nullable|string',
            'priority' => 'required|in:low,medium,high,critical',
            'change_type' => 'nullable|string|max:100',
            'category_4m' => 'nullable|in:material,machine,method,man,other',
            'change_nature' => 'nullable|in:permanent,temporary',
            'temp_start_date' => 'nullable|date',
            'temp_end_date' => 'nullable|date',
            'temp_lot_quantity' => 'nullable|string|max:100',
            'customer_id' => 'nullable|exists:customers,id',
            'customer_eo_number' => 'nullable|string|max:100',
            'information_date' => 'nullable|date',
            'training_date' => 'nullable|date',
            'effective_date' => 'nullable|date',
            'customer_notified' => 'nullable|boolean',
            'customer_approval_required' => 'nullable|boolean',
            'customer_approved' => 'nullable|boolean',
            'document_revision' => 'nullable|string|max:100',
            'remarks' => 'nullable|string',
            'entity_type' => 'nullable|string',
            'entity_id' => 'nullable|integer',
            'affected_entity_type' => 'nullable|string',
            'affected_entity_id' => 'nullable|integer',
        ];
    }
}

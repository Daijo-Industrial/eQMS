<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $partId = is_object($this->route('part')) ? $this->route('part')->id : $this->route('part');
        return [
            'part_number' => 'sometimes|string|max:255|unique:parts,part_number,' . $partId,
            'name' => 'sometimes|string|max:255',
            'model' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'revision' => 'sometimes|string|max:10',
            'status' => 'sometimes|in:draft,active,obsolete',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'customer_id' => 'nullable|exists:customers,id',
            'customer_part_number' => 'nullable|string|max:100',
        ];
    }
}

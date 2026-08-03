<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|string|max:255',
            'code' => 'sometimes|string|max:50|unique:suppliers,code,' . $this->route('supplier'),
            'contact_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'status' => 'sometimes|in:active,inactive',
        ];
    }
}

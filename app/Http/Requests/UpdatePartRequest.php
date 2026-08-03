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
        return [
            'number' => 'sometimes|string|max:255|unique:parts,number,' . $this->route('part'),
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'revision' => 'sometimes|string|max:10',
            'status' => 'sometimes|in:draft,active,obsolete',
        ];
    }
}

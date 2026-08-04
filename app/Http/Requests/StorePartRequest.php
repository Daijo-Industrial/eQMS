<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'part_number' => 'required|string|max:255|unique:parts,part_number',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'revision' => 'required|string|max:10',
            'status' => 'required|in:draft,active,obsolete',
        ];
    }
}

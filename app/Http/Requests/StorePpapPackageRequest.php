<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePpapPackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'part_id' => 'required|exists:parts,id',
            'level' => 'nullable|in:1,2,3,4,5',
            'due_date' => 'nullable|date',
        ];
    }
}

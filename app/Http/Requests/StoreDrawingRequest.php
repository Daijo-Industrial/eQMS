<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDrawingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'part_id' => 'required|exists:parts,id',
            'drawing_number' => 'nullable|string|max:255',
            'title' => 'required|string|max:255',
            'initial_revision' => 'required|string|max:10',
            'file' => 'required|file|mimes:pdf,dwg,dxf|max:10240',
        ];
    }
}

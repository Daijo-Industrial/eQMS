<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDrawingRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'revision' => 'required|string|max:10',
            'changes' => 'required|string',
            'file' => 'required|file|mimes:pdf,dwg,dxf|max:10240',
        ];
    }
}

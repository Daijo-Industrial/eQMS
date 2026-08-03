<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePfmeaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'part_id' => 'required|exists:parts,id',
            'title' => 'required|string|max:255',
            'revision' => 'required|string|max:10',
        ];
    }
}

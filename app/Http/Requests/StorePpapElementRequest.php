<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePpapElementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => 'nullable|file|max:10240',
            'status' => 'required|in:pending,submitted,approved,rejected,waived',
            'comments' => 'nullable|string',
        ];
    }
}

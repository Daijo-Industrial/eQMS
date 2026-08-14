<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'part_number' => [
                'required', 'string', 'max:255',
                Rule::unique('parts', 'part_number')->whereNull('deleted_at'),
            ],
            'name'        => 'required|string|max:255',
            'model'       => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'revision'    => 'required|string|max:10',
            'status'      => 'required|in:draft,active,obsolete',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'customer_id' => 'nullable|exists:customers,id',
            'customer_part_number' => 'nullable|string|max:100',
        ];
    }

    /**
     * Add a contextual error when the conflict comes from a soft-deleted part,
     * so the user knows to ask an admin rather than just seeing a generic "taken" message.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $pn = $this->input('part_number');
            if ($pn && \App\Models\Part::withTrashed()
                    ->where('part_number', $pn)
                    ->whereNotNull('deleted_at')
                    ->exists()) {
                $v->errors()->add(
                    'part_number',
                    "Part number \"{$pn}\" was previously used and has been deleted. " .
                    "An administrator can restore it or permanently purge it from the Parts Trash to free this number."
                );
            }
        });
    }
}

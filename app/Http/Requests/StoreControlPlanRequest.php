<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreControlPlanRequest extends FormRequest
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
            'description' => 'nullable|string',
            'type' => 'required|in:prototype,pre_launch,production',
            'revision' => 'required|string|max:10',
            'pfmea_id' => 'nullable|exists:pfmeas,id',
            'process_flow_id' => 'nullable|exists:process_flows,id',
        ];
    }
}

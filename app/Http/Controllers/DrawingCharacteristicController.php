<?php

namespace App\Http\Controllers;

use App\Models\Drawing;
use App\Models\Characteristic;
use App\Services\AuditService;
use Illuminate\Http\Request;

class DrawingCharacteristicController extends Controller
{
    protected AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function store(Request $request, Drawing $drawing)
    {
        $statusVal = $drawing->status?->value ?? (string)$drawing->status;
        if (in_array($statusVal, ['rejected', 'pending_approval'])) {
            return back()->with('error', "Cannot modify characteristics while drawing is {$statusVal}. Re-open as draft first.");
        }
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:key,standard',
            'specification' => 'nullable|string|max:255',
            'tolerance' => 'nullable|string|max:255',
            'measurement_method' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $latestRevision = $drawing->revisions->last();

        $characteristic = Characteristic::create([
            'part_id' => $drawing->part_id,
            'drawing_revision_id' => $latestRevision?->id,
            'name' => $validated['name'],
            'type' => $validated['type'],
            'specification' => $validated['specification'] ?? null,
            'tolerance' => $validated['tolerance'] ?? null,
            'measurement_method' => $validated['measurement_method'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->auditService->log(
            'created',
            'Characteristic',
            $characteristic->id,
            null,
            "Added characteristic '{$characteristic->name}' to Drawing #{$drawing->drawing_number}"
        );

        return back()->with('success', 'Drawing characteristic added successfully.');
    }

    public function update(Request $request, Drawing $drawing, Characteristic $characteristic)
    {
        $statusVal = $drawing->status?->value ?? (string)$drawing->status;
        if (in_array($statusVal, ['rejected', 'pending_approval'])) {
            return back()->with('error', "Cannot modify characteristics while drawing is {$statusVal}. Re-open as draft first.");
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:key,standard',
            'specification' => 'nullable|string|max:255',
            'tolerance' => 'nullable|string|max:255',
            'measurement_method' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $characteristic->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'specification' => $validated['specification'] ?? null,
            'tolerance' => $validated['tolerance'] ?? null,
            'measurement_method' => $validated['measurement_method'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->auditService->log(
            'updated',
            'Characteristic',
            $characteristic->id,
            null,
            "Updated characteristic '{$characteristic->name}' on Drawing #{$drawing->drawing_number}"
        );

        return back()->with('success', 'Characteristic updated successfully.');
    }

    public function destroy(Drawing $drawing, Characteristic $characteristic)
    {
        $statusVal = $drawing->status?->value ?? (string)$drawing->status;
        if (in_array($statusVal, ['rejected', 'pending_approval'])) {
            return back()->with('error', "Cannot modify characteristics while drawing is {$statusVal}. Re-open as draft first.");
        }

        $name = $characteristic->name;
        $characteristic->delete();

        $this->auditService->log(
            'deleted',
            'Characteristic',
            $characteristic->id,
            null,
            "Deleted characteristic '{$name}' from Drawing #{$drawing->drawing_number}"
        );

        return back()->with('success', 'Characteristic removed successfully.');
    }
}

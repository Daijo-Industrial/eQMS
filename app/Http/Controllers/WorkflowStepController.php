<?php

namespace App\Http\Controllers;

use App\Models\Workflow;
use App\Models\WorkflowStep;
use Illuminate\Http\Request;

class WorkflowStepController extends Controller
{
    public function store(Request $request, Workflow $workflow)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'sequence' => 'required|integer|min:1',
            'action_type' => 'required|string|max:255',
            'target_entity_type' => 'required|string|max:255',
            'target_status' => 'required|string|max:255',
            'assignee_role' => 'nullable|string|max:255',
        ]);

        $workflow->steps()->create([
            'sequence' => $request->sequence,
            'name' => $request->name,
            'description' => $request->description,
            'action_type' => $request->action_type,
            'target_entity_type' => $request->target_entity_type,
            'target_status' => $request->target_status,
            'assignee_role' => $request->assignee_role,
        ]);

        return redirect()->route('admin.workflows.show', $workflow)
            ->with('success', 'Step added.');
    }

    public function destroy(Workflow $workflow, WorkflowStep $step)
    {
        if ($step->workflow_id !== $workflow->id) {
            abort(404);
        }
        
        $step->delete();

        return redirect()->route('admin.workflows.show', $workflow)
            ->with('success', 'Step removed.');
    }
}

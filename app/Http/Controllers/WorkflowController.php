<?php

namespace App\Http\Controllers;

use App\Models\Workflow;
use Illuminate\Http\Request;

class WorkflowController extends Controller
{
    public function index()
    {
        $workflows = Workflow::withCount('steps', 'instances')->orderBy('name')->paginate(15);
        return view('workflows.index', compact('workflows'));
    }

    public function create()
    {
        return view('workflows.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'trigger_entity_type' => 'required|string|max:255',
            'trigger_event' => 'required|string|max:255',
            'is_active' => 'boolean'
        ]);

        $workflow = Workflow::create([
            'name' => $request->name,
            'description' => $request->description,
            'trigger_entity_type' => $request->trigger_entity_type,
            'trigger_event' => $request->trigger_event,
            'is_active' => $request->has('is_active')
        ]);

        return redirect()->route('admin.workflows.show', $workflow)
            ->with('success', 'Workflow created. You can now add steps.');
    }

    public function show(Workflow $workflow)
    {
        $workflow->load(['steps' => function ($query) {
            $query->orderBy('sequence');
        }, 'instances']);

        return view('workflows.show', compact('workflow'));
    }

    public function edit(Workflow $workflow)
    {
        return view('workflows.edit', compact('workflow'));
    }

    public function update(Request $request, Workflow $workflow)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'trigger_entity_type' => 'required|string|max:255',
            'trigger_event' => 'required|string|max:255',
            'is_active' => 'boolean'
        ]);

        // If workflow already has instances, clone a new version instead of mutating historical definition
        if ($workflow->instances()->exists()) {
            $newVersion = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $workflow) {
                $workflow->update(['is_active' => false, 'is_locked' => true]);

                $cloned = Workflow::create([
                    'name' => $request->name,
                    'description' => $request->description,
                    'trigger_entity_type' => $request->trigger_entity_type,
                    'trigger_event' => $request->trigger_event,
                    'is_active' => $request->has('is_active'),
                    'version' => ($workflow->version ?? 1) + 1,
                    'parent_workflow_id' => $workflow->parent_workflow_id ?? $workflow->id,
                    'is_locked' => false,
                ]);

                foreach ($workflow->steps as $step) {
                    $cloned->steps()->create($step->only([
                        'sequence',
                        'name',
                        'description',
                        'action_type',
                        'target_entity_type',
                        'target_status',
                        'assignee_role',
                        'approval_mode',
                        'required_approvals',
                    ]));
                }

                return $cloned;
            });

            return redirect()->route('admin.workflows.show', $newVersion)
                ->with('success', "Created Workflow v{$newVersion->version} (preserving prior version for existing instances).");
        }

        $workflow->update([
            'name' => $request->name,
            'description' => $request->description,
            'trigger_entity_type' => $request->trigger_entity_type,
            'trigger_event' => $request->trigger_event,
            'is_active' => $request->has('is_active')
        ]);

        return redirect()->route('admin.workflows.index')
            ->with('success', 'Workflow updated.');
    }

    public function destroy(Workflow $workflow)
    {
        if ($workflow->instances()->count() > 0) {
            return redirect()->route('admin.workflows.index')
                ->with('error', 'Cannot delete a workflow that has active or past instances.');
        }

        $workflow->delete();
        return redirect()->route('admin.workflows.index')
            ->with('success', 'Workflow deleted.');
    }
}

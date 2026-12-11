<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesCoreToolLifecycle;
use App\Models\ControlPlan;
use App\Models\Part;
use App\Http\Requests\StoreControlPlanRequest;
use Illuminate\Http\Request;
use App\Services\AuditService;

class ControlPlanController extends Controller
{
    use ManagesCoreToolLifecycle;

    protected AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function index()
    {
        $controlPlans = ControlPlan::with('part')->paginate(15);
        return view('control-plans.index', compact('controlPlans'));
    }

    public function create()
    {
        $parts = Part::whereNotIn('status', ['rejected', 'archived'])->get();
        return view('control-plans.create', compact('parts'));
    }

    public function store(StoreControlPlanRequest $request)
    {
        $data = $request->validated();
        $data['owner_id'] = $data['owner_id'] ?? auth()->id();

        $controlPlan = ControlPlan::create($data);
        
        $this->auditService->log('created', 'ControlPlan', $controlPlan->id, $controlPlan->revision, 'Control Plan created');

        return redirect()->route('control-plans.show', $controlPlan)->with('success', 'Control Plan created.');
    }

    public function show(ControlPlan $controlPlan)
    {
        $controlPlan->load([
            'part.drawings',
            'part.dfmeas',
            'part.pfmeas',
            'part.processFlows',
            'part.controlPlans',
            'part.workInstructions',
            'part.ppapPackages',
            'pfmea',
            'processFlow',
            'workInstructions',
            'owner'
        ]);
        return view('control-plans.show', compact('controlPlan'));
    }

    public function edit(ControlPlan $controlPlan)
    {
        return view('control-plans.edit', compact('controlPlan'));
    }

    public function update(Request $request, ControlPlan $controlPlan)
    {
        if ($this->isCoreToolLocked($controlPlan)) {
            return back()->with('error', 'Active or approved Control Plans cannot be edited directly. Submit an ECR or reopen a rejected record.');
        }

        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'revision' => 'nullable|string|max:10',
            'type' => 'required|in:prototype,pre_launch,production',
            'pfmea_id' => 'nullable|exists:pfmeas,id',
            'process_flow_id' => 'nullable|exists:process_flows,id',
        ]);
        $controlPlan->update($data);

        $this->auditService->log('updated', 'ControlPlan', $controlPlan->id, $controlPlan->revision, 'Control Plan updated');

        return redirect()->route('control-plans.show', $controlPlan)->with('success', 'Control Plan updated.');
    }

    public function destroy(ControlPlan $controlPlan)
    {
        if ($this->isCoreToolLocked($controlPlan)) {
            return back()->with('error', 'Active or approved Control Plans cannot be deleted directly.');
        }

        $this->auditService->log('deleted', 'ControlPlan', $controlPlan->id, $controlPlan->revision, 'Control Plan deleted');
        $controlPlan->delete();

        return redirect()->route('control-plans.index')->with('success', 'Control Plan deleted.');
    }

    public function requestApproval(ControlPlan $controlPlan)
    {
        return $this->submitCoreToolForApproval($controlPlan, 'ControlPlan', "Control Plan: {$controlPlan->title}");
    }

    public function reopen(ControlPlan $controlPlan)
    {
        return $this->reopenCoreTool($controlPlan, 'ControlPlan', "Control Plan: {$controlPlan->title}");
    }

    public function addItem(Request $request, ControlPlan $controlPlan)
    {
        $request->validate([
            'operation' => 'required|string',
            'characteristic' => 'required|string',
            'specification' => 'nullable|string',
            'method' => 'nullable|string',
            'frequency' => 'nullable|string',
            'control_method' => 'nullable|string',
            'reaction_plan' => 'nullable|string',
        ]);

        $rows = is_array($controlPlan->content) ? $controlPlan->content : json_decode($controlPlan->content ?? '[]', true);
        $rows[] = [
            'operation' => $request->input('operation'),
            'characteristic' => $request->input('characteristic'),
            'specification' => $request->input('specification'),
            'method' => $request->input('method'),
            'frequency' => $request->input('frequency'),
            'control_method' => $request->input('control_method'),
            'reaction_plan' => $request->input('reaction_plan'),
        ];

        $controlPlan->update(['content' => $rows]);

        $this->auditService->log('updated', 'ControlPlan', $controlPlan->id, $controlPlan->revision, 'Control Plan item added');

        return redirect()->route('control-plans.show', $controlPlan)->with('success', 'Control Plan item added successfully.');
    }
}

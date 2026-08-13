<?php

namespace App\Http\Controllers;

use App\Models\ControlPlan;
use App\Models\Part;
use App\Http\Requests\StoreControlPlanRequest;
use Illuminate\Http\Request;
use App\Services\AuditService;

class ControlPlanController extends Controller
{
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
        $controlPlan = ControlPlan::create($request->validated());
        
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
        $controlPlan->update($request->validate(['type' => 'required|in:prototype,pre_launch,production']));
        return redirect()->route('control-plans.show', $controlPlan)->with('success', 'Control Plan updated.');
    }

    public function destroy(ControlPlan $controlPlan)
    {
        $controlPlan->delete();
        return redirect()->route('control-plans.index')->with('success', 'Control Plan deleted.');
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

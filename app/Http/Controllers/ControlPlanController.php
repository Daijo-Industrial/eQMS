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
}

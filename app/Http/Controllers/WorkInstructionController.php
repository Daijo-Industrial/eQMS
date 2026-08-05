<?php

namespace App\Http\Controllers;

use App\Models\WorkInstruction;
use App\Models\Part;
use App\Models\ControlPlan;
use App\Http\Requests\StoreWorkInstructionRequest;
use Illuminate\Http\Request;
use App\Services\AuditService;

class WorkInstructionController extends Controller
{
    protected AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function index()
    {
        $workInstructions = WorkInstruction::with('part')->paginate(15);
        return view('work-instructions.index', compact('workInstructions'));
    }

    public function create()
    {
        $parts = Part::whereNotIn('status', ['rejected', 'archived'])->with('controlPlans')->get();
        $controlPlans = ControlPlan::all();
        return view('work-instructions.create', compact('parts', 'controlPlans'));
    }

    public function store(StoreWorkInstructionRequest $request)
    {
        $workInstruction = WorkInstruction::create($request->validated());
        
        $this->auditService->log('created', 'WorkInstruction', $workInstruction->id, $workInstruction->revision, 'Work Instruction created');

        return redirect()->route('work-instructions.show', $workInstruction)->with('success', 'Work Instruction created.');
    }

    public function show(WorkInstruction $workInstruction)
    {
        $workInstruction->load([
            'part.drawings',
            'part.dfmeas',
            'part.pfmeas',
            'part.processFlows',
            'part.controlPlans',
            'part.workInstructions',
            'part.ppapPackages',
            'controlPlan',
            'owner'
        ]);
        return view('work-instructions.show', compact('workInstruction'));
    }

    public function edit(WorkInstruction $workInstruction)
    {
        return view('work-instructions.edit', compact('workInstruction'));
    }

    public function update(Request $request, WorkInstruction $workInstruction)
    {
        $workInstruction->update($request->validate([
            'title' => 'required|string',
            'content' => 'required|string'
        ]));
        
        return redirect()->route('work-instructions.show', $workInstruction)->with('success', 'Work Instruction updated.');
    }

    public function destroy(WorkInstruction $workInstruction)
    {
        $workInstruction->delete();
        return redirect()->route('work-instructions.index')->with('success', 'Work Instruction deleted.');
    }

    public function lock(WorkInstruction $workInstruction)
    {
        $workInstruction->update(['locked' => true]);
        $this->auditService->log('locked', 'WorkInstruction', $workInstruction->id, null, 'Work Instruction locked');
        return back()->with('success', 'Work Instruction locked.');
    }

    public function unlock(WorkInstruction $workInstruction)
    {
        $workInstruction->update(['locked' => false]);
        $this->auditService->log('unlocked', 'WorkInstruction', $workInstruction->id, null, 'Work Instruction unlocked');
        return back()->with('success', 'Work Instruction unlocked.');
    }
}

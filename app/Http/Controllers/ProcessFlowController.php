<?php

namespace App\Http\Controllers;

use App\Models\ProcessFlow;
use App\Models\Part;
use Illuminate\Http\Request;
use App\Services\AuditService;

class ProcessFlowController extends Controller
{
    protected AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function index()
    {
        $processFlows = ProcessFlow::with('part')->paginate(15);
        return view('process-flows.index', compact('processFlows'));
    }

    public function create()
    {
        $parts = Part::whereNotIn('status', ['rejected', 'archived'])->get();
        return view('process-flows.create', compact('parts'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'part_id' => 'required|exists:parts,id',
            'title' => 'required|string|max:255',
            'revision' => 'required|string|max:10',
        ]);

        $processFlow = ProcessFlow::create($data);
        
        $this->auditService->log('created', 'ProcessFlow', $processFlow->id, $processFlow->revision, 'Process Flow created');

        return redirect()->route('process-flows.show', $processFlow)->with('success', 'Process Flow created.');
    }

    public function show(ProcessFlow $processFlow)
    {
        $processFlow->load([
            'part.drawings',
            'part.dfmeas',
            'part.pfmeas',
            'part.processFlows',
            'part.controlPlans',
            'part.workInstructions',
            'part.ppapPackages',
            'owner'
        ]);
        return view('process-flows.show', compact('processFlow'));
    }

    public function edit(ProcessFlow $processFlow)
    {
        return view('process-flows.edit', compact('processFlow'));
    }

    public function update(Request $request, ProcessFlow $processFlow)
    {
        $processFlow->update($request->validate(['title' => 'required|string']));
        return redirect()->route('process-flows.show', $processFlow)->with('success', 'Process Flow updated.');
    }

    public function destroy(ProcessFlow $processFlow)
    {
        $processFlow->delete();
        return redirect()->route('process-flows.index')->with('success', 'Process Flow deleted.');
    }

    public function addStep(Request $request, ProcessFlow $processFlow)
    {
        $request->validate([
            'step_number' => 'required|string',
            'operation_name' => 'required|string',
            'operation_type' => 'required|string',
            'workstation' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        $steps = is_array($processFlow->content) ? $processFlow->content : json_decode($processFlow->content ?? '[]', true);
        $steps[] = [
            'step_number' => $request->input('step_number'),
            'operation_name' => $request->input('operation_name'),
            'operation_type' => $request->input('operation_type'),
            'workstation' => $request->input('workstation'),
            'description' => $request->input('description'),
        ];

        $processFlow->update(['content' => $steps]);

        $this->auditService->log('updated', 'ProcessFlow', $processFlow->id, $processFlow->revision, 'Process Flow operation step added');

        return redirect()->route('process-flows.show', $processFlow)->with('success', 'Operation step added successfully.');
    }
}

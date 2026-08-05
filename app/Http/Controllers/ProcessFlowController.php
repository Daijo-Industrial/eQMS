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
}

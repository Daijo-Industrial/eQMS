<?php

namespace App\Http\Controllers;

use App\Models\PpapPackage;
use App\Models\PpapElement;
use App\Models\Part;
use App\Models\Supplier;
use App\Http\Requests\StorePpapPackageRequest;
use App\Http\Requests\StorePpapElementRequest;
use Illuminate\Http\Request;
use App\Services\AuditService;
use App\Services\WorkflowEngine;

class PpapPackageController extends Controller
{
    protected AuditService $auditService;
    protected WorkflowEngine $workflowEngine;

    public function __construct(AuditService $auditService, WorkflowEngine $workflowEngine)
    {
        $this->auditService = $auditService;
        $this->workflowEngine = $workflowEngine;
    }

    public function index()
    {
        $packages = PpapPackage::with('part')->paginate(15);
        return view('ppap.index', compact('packages'));
    }

    public function create()
    {
        $parts = Part::whereNotIn('status', ['rejected', 'archived'])->get();
        $suppliers = Supplier::all();
        return view('ppap.create', compact('parts', 'suppliers'));
    }

    public function store(StorePpapPackageRequest $request)
    {
        $ppap = PpapPackage::create(array_merge($request->validated(), [
            'owner_id' => auth()->id() ?? $request->owner_id ?? null,
            'status' => 'draft',
        ]));
        
        $standardElements = [
            'Design Records',
            'Engineering Change Documents',
            'Customer Engineering Approval',
            'Design Failure Mode and Effects Analysis (DFMEA)',
            'Process Flow Diagram',
            'Process Failure Mode and Effects Analysis (PFMEA)',
            'Control Plan',
            'Measurement System Analysis (MSA) Studies',
            'Dimensional Results',
            'Records of Material / Performance Test Results',
            'Initial Process Studies (Capability Studies)',
            'Qualified Laboratory Documentation',
            'Appearance Approval Report (AAR)',
            'Sample Production Parts',
            'Master Sample',
            'Checking Aids',
            'Customer Specific Requirements',
            'Part Submission Warrant (PSW)'
        ];

        foreach ($standardElements as $index => $elementName) {
            $ppap->elements()->create([
                'element_type' => 'element_' . ($index + 1),
                'element_name' => $elementName,
                'approval_status' => 'pending'
            ]);
        }

        $this->auditService->log('created', 'PpapPackage', $ppap->id, null, 'PPAP Package created with 18 standard elements');

        return redirect()->route('ppap.show', $ppap)->with('success', 'PPAP Package created with 18 standard elements.');
    }

    public function show(PpapPackage $ppap)
    {
        $ppap->load([
            'part.drawings', 
            'part.dfmeas', 
            'part.pfmeas', 
            'part.controlPlans', 
            'part.workInstructions', 
            'supplier', 
            'owner', 
            'elements.reviewer'
        ]);
        return view('ppap.show', compact('ppap'));
    }

    public function edit(PpapPackage $ppap)
    {
        return view('ppap.edit', compact('ppap'));
    }

    public function update(Request $request, PpapPackage $ppap)
    {
        $ppap->update($request->validate(['level' => 'required|in:1,2,3,4,5']));
        return redirect()->route('ppap.show', $ppap)->with('success', 'PPAP Package updated.');
    }

    public function destroy(PpapPackage $ppap)
    {
        $ppap->delete();
        return redirect()->route('ppap.index')->with('success', 'PPAP Package deleted.');
    }

    public function manageElements(PpapPackage $ppap)
    {
        $ppap->load('elements');
        return view('ppap.elements', compact('ppap'));
    }

    public function updateElement(StorePpapElementRequest $request, PpapPackage $ppap, PpapElement $element)
    {
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store('ppap_elements', 'public');
            $element->file_path = $path;
            $element->file_name = $file->getClientOriginalName();
        }

        $element->update([
            'approval_status' => $request->status ?? $request->approval_status ?? 'pending',
            'comments' => $request->comments
        ]);

        $this->auditService->log('updated', 'PpapElement', $element->id, null, 'PPAP Element updated: ' . $element->element_name);

        return redirect()->route('ppap.show', $ppap)->with('success', 'PPAP Element updated successfully.');
    }

    public function submitPackage(PpapPackage $ppap)
    {
        $ppap->update(['status' => 'submitted']);
        
        $this->auditService->log('submitted', 'PpapPackage', $ppap->id, null, 'PPAP Package submitted for review');
        
        return redirect()->route('ppap.show', $ppap)->with('success', 'PPAP Package submitted.');
    }
}

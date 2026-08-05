<?php

namespace App\Http\Controllers;

use App\Models\Pfmea;
use App\Models\Part;
use App\Http\Requests\StorePfmeaRequest;
use App\Services\AuditService;
use App\Services\WorkflowEngine;
use Illuminate\Http\Request;

class PfmeaController extends Controller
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
        $pfmeas = Pfmea::with('part')->paginate(15);
        return view('pfmea.index', compact('pfmeas'));
    }

    public function create()
    {
        $parts = Part::whereNotIn('status', ['rejected', 'archived'])->get();
        return view('pfmea.create', compact('parts'));
    }

    public function store(StorePfmeaRequest $request)
    {
        $pfmea = Pfmea::create($request->validated());
        
        $this->auditService->log('created', 'Pfmea', $pfmea->id, $request->revision, 'PFMEA created');

        return redirect()->route('pfmea.show', $pfmea)->with('success', 'PFMEA created.');
    }

    public function show(Pfmea $pfmea)
    {
        $pfmea->load([
            'part.drawings',
            'part.dfmeas',
            'part.pfmeas',
            'part.processFlows',
            'part.controlPlans',
            'part.workInstructions',
            'part.ppapPackages',
            'dfmea',
            'owner',
            'revisions.reviewedBy'
        ]);
        return view('pfmea.show', compact('pfmea'));
    }

    public function edit(Pfmea $pfmea)
    {
        return view('pfmea.edit', compact('pfmea'));
    }

    public function update(Request $request, Pfmea $pfmea)
    {
        $pfmea->update($request->validate(['title' => 'required|string']));
        return redirect()->route('pfmea.show', $pfmea)->with('success', 'PFMEA updated.');
    }

    public function destroy(Pfmea $pfmea)
    {
        $pfmea->delete();
        return redirect()->route('pfmea.index')->with('success', 'PFMEA deleted.');
    }

    public function addRevision(Pfmea $pfmea)
    {
        return view('pfmea.revisions.create', compact('pfmea'));
    }

    public function storeRevision(Request $request, Pfmea $pfmea)
    {
        $data = $request->validate([
            'revision' => 'required|string|max:10',
            'changes' => 'required|string',
        ]);
        
        $pfmea->revisions()->create([
            'revision' => $data['revision'],
            'recommended_actions' => $data['changes'],
            'reviewed_by' => auth()->id(),
            'status' => 'draft',
            'approval_state' => 'pending'
        ]);

        $pfmea->update(['status' => 'review_required']);
        
        $this->auditService->log('revision_added', 'Pfmea', $pfmea->id, $data['revision'], 'PFMEA revision added: ' . $data['changes']);
        $this->workflowEngine->trigger('Pfmea', 'updated', $pfmea);

        return redirect()->route('pfmea.show', $pfmea)->with('success', 'Revision added.');
    }
}

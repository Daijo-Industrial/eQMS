<?php

namespace App\Http\Controllers;

use App\Models\Dfmea;
use App\Models\Part;
use App\Http\Requests\StoreDfmeaRequest;
use App\Services\AuditService;
use App\Services\WorkflowEngine;
use Illuminate\Http\Request;

class DfmeaController extends Controller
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
        $dfmeas = Dfmea::with('part')->paginate(15);
        return view('dfmea.index', compact('dfmeas'));
    }

    public function create()
    {
        $parts = Part::whereNotIn('status', ['rejected', 'archived'])->with(['dfmeas.revisions'])->get();

        $partsMetadata = [];
        foreach ($parts as $part) {
            $existingDfmea = $part->dfmeas->first();
            $latestRev = $existingDfmea?->revisions?->last();

            $partsMetadata[$part->id] = [
                'id' => $part->id,
                'part_number' => $part->part_number,
                'name' => $part->name,
                'status' => $part->status?->value ?? (string) $part->status,
                'has_active_dfmea' => (bool) $existingDfmea,
                'existing_dfmea_id' => $existingDfmea?->id,
                'existing_dfmea_code' => $existingDfmea ? ($existingDfmea->document_number ?? ('DFMEA-' . str_pad($existingDfmea->id, 4, '0', STR_PAD_LEFT))) : null,
                'existing_dfmea_rev' => $latestRev?->revision ?? 'A.1',
            ];
        }

        return view('dfmea.create', compact('parts', 'partsMetadata'));
    }

    public function store(StoreDfmeaRequest $request)
    {
        $dfmea = Dfmea::create($request->validated());
        
        $this->auditService->log('created', 'Dfmea', $dfmea->id, $request->revision, 'DFMEA created');

        return redirect()->route('dfmea.show', $dfmea)->with('success', 'DFMEA created.');
    }

    public function show(Dfmea $dfmea)
    {
        $dfmea->load([
            'part.drawings',
            'part.dfmeas',
            'part.pfmeas',
            'part.processFlows',
            'part.controlPlans',
            'part.workInstructions',
            'part.ppapPackages',
            'drawing',
            'owner',
            'revisions.reviewedBy'
        ]);
        return view('dfmea.show', compact('dfmea'));
    }

    public function edit(Dfmea $dfmea)
    {
        return view('dfmea.edit', compact('dfmea'));
    }

    public function update(Request $request, Dfmea $dfmea)
    {
        $dfmea->update($request->validate(['title' => 'required|string']));
        return redirect()->route('dfmea.show', $dfmea)->with('success', 'DFMEA updated.');
    }

    public function destroy(Dfmea $dfmea)
    {
        $dfmea->delete();
        return redirect()->route('dfmea.index')->with('success', 'DFMEA deleted.');
    }

    public function addRevision(Dfmea $dfmea)
    {
        return view('dfmea.revisions.create', compact('dfmea'));
    }

    public function storeRevision(Request $request, Dfmea $dfmea)
    {
        $data = $request->validate([
            'revision' => 'required|string|max:10',
            'changes' => 'required|string',
        ]);
        
        $dfmea->revisions()->create([
            'revision' => $data['revision'],
            'recommended_actions' => $data['changes'],
            'reviewed_by' => auth()->id(),
            'status' => 'draft',
            'approval_state' => 'pending'
        ]);

        $dfmea->update(['status' => 'review_required']);
        
        $this->auditService->log('revision_added', 'Dfmea', $dfmea->id, $data['revision'], 'DFMEA revision added: ' . $data['changes']);
        $this->workflowEngine->trigger('Dfmea', 'updated', $dfmea);

        return redirect()->route('dfmea.show', $dfmea)->with('success', 'Revision added.');
    }
}

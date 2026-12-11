<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesCoreToolLifecycle;
use App\Models\ControlPlan;
use App\Models\Pfmea;
use App\Models\Part;
use App\Http\Requests\StorePfmeaRequest;
use App\Services\AuditService;
use App\Services\WorkflowEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PfmeaController extends Controller
{
    use ManagesCoreToolLifecycle;

    protected AuditService $auditService;
    protected WorkflowEngine $workflowEngine;

    public function __construct(AuditService $auditService, WorkflowEngine $workflowEngine)
    {
        $this->auditService = $auditService;
        $this->workflowEngine = $workflowEngine;
    }

    public function index()
    {
        $pfmeas = Pfmea::with(['part', 'revisions'])->paginate(15);
        return view('pfmea.index', compact('pfmeas'));
    }

    public function create()
    {
        $parts = Part::whereNotIn('status', ['rejected', 'archived'])->get();
        return view('pfmea.create', compact('parts'));
    }

    public function store(StorePfmeaRequest $request)
    {
        $data = $request->validated();
        $data['owner_id'] = $data['owner_id'] ?? auth()->id();

        $pfmea = DB::transaction(function () use ($data) {
            $data['number'] = 'PFMEA-TEMP';
            $record = Pfmea::create($data);
            $record->update(['number' => 'PFMEA-' . str_pad($record->id, 4, '0', STR_PAD_LEFT)]);

            return $record;
        });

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
        if ($this->isCoreToolLocked($pfmea)) {
            return back()->with('error', 'Active or approved PFMEAs cannot be edited directly. Submit an ECR or reopen a rejected record.');
        }

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'dfmea_id' => 'nullable|exists:dfmeas,id',
        ]);
        $pfmea->update($data);

        $this->auditService->log('updated', 'Pfmea', $pfmea->id, null, 'PFMEA updated');

        return redirect()->route('pfmea.show', $pfmea)->with('success', 'PFMEA updated.');
    }

    public function destroy(Pfmea $pfmea)
    {
        if ($this->isCoreToolLocked($pfmea)) {
            return back()->with('error', 'Active or approved PFMEAs cannot be deleted directly.');
        }

        $this->auditService->log('deleted', 'Pfmea', $pfmea->id, null, 'PFMEA deleted');
        $pfmea->delete();

        return redirect()->route('pfmea.index')->with('success', 'PFMEA deleted.');
    }

    public function requestApproval(Pfmea $pfmea)
    {
        return $this->submitCoreToolForApproval($pfmea, 'Pfmea', "PFMEA: {$pfmea->title}");
    }

    public function reopen(Pfmea $pfmea)
    {
        return $this->reopenCoreTool($pfmea, 'Pfmea', "PFMEA: {$pfmea->title}");
    }

    public function addRevision(Pfmea $pfmea)
    {
        return view('pfmea.revisions.create', compact('pfmea'));
    }

    public function storeRevision(Request $request, Pfmea $pfmea)
    {
        $data = $request->validate([
            'revision' => 'required|string|max:10',
            'failure_mode' => 'nullable|string',
            'cause' => 'nullable|string',
            'effect' => 'nullable|string',
            'severity' => 'required|integer|min:1|max:10',
            'occurrence' => 'required|integer|min:1|max:10',
            'detection' => 'required|integer|min:1|max:10',
            'recommended_actions' => 'nullable|string',
            'changes' => 'nullable|string',
        ]);
        
        $s = (int)$request->input('severity', 1);
        $o = (int)$request->input('occurrence', 1);
        $d = (int)$request->input('detection', 1);
        $rpn = $s * $o * $d;

        $previousRevision = $pfmea->revisions()->latest('id')->first();
        $previousRpn = $previousRevision?->rpn;

        $pfmea->revisions()->create([
            'revision' => $data['revision'],
            'severity' => $s,
            'occurrence' => $o,
            'detection' => $d,
            'rpn' => $rpn,
            'content' => [
                'failure_mode' => $request->input('failure_mode') ?? 'Process Risk Analysis',
                'cause' => $request->input('cause') ?? '',
                'effect' => $request->input('effect') ?? '',
            ],
            'recommended_actions' => $request->input('recommended_actions') ?? $request->input('changes') ?? 'Initial process risk evaluation',
            'reviewed_by' => auth()->id(),
            'status' => 'draft',
            'approval_state' => 'pending'
        ]);

        // Auto-flag downstream Control Plans & PPAPs when RPN changes or initial RPN >= 100
        $shouldFlag = ($previousRpn !== null && (int) $previousRpn !== $rpn)
            || ($previousRpn === null && $rpn >= 100);

        if ($shouldFlag) {
            $reason = $previousRpn !== null
                ? "PFMEA Rev {$data['revision']} RPN changed from {$previousRpn} to {$rpn}"
                : "PFMEA Rev {$data['revision']} high initial RPN ({$rpn})";

            ControlPlan::where('pfmea_id', $pfmea->id)->update([
                'needs_review' => true,
                'review_reason' => $reason,
            ]);

            if ($pfmea->part) {
                $pfmea->part->ppapPackages()->update([
                    'needs_review' => true,
                    'review_reason' => $reason,
                ]);
            }

            $this->auditService->log('review_flagged', 'Pfmea', $pfmea->id, $data['revision'], $reason);
        }

        $pfmea->update(['status' => 'review_required']);
        
        $this->auditService->log('revision_added', 'Pfmea', $pfmea->id, $data['revision'], 'PFMEA revision added with RPN: ' . $rpn);
        $this->workflowEngine->trigger('Pfmea', 'updated', $pfmea);

        return redirect()->route('pfmea.show', $pfmea)->with('success', 'PFMEA Risk Revision added with RPN score ' . $rpn . '.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Approval;
use App\Services\ApprovalService;
use Illuminate\Http\Request;

class ApprovalController extends Controller
{
    protected ApprovalService $approvalService;

    public function __construct(ApprovalService $approvalService)
    {
        $this->approvalService = $approvalService;
    }

    public function index()
    {
        $approvals = $this->approvalService->getPendingForUser(auth()->user());
        return view('approvals.index', compact('approvals'));
    }

    public function show(Approval $approval)
    {
        $approval->load(['approvable', 'requestedBy', 'assignedTo', 'histories']);

        if ($approval->approvable instanceof \App\Models\Drawing) {
            $approval->approvable->load(['part', 'revisions.characteristics', 'owner']);
        } elseif ($approval->approvable instanceof \App\Models\Part) {
            $approval->approvable->load(['drawings', 'dfmeas', 'pfmeas', 'processFlows', 'controlPlans', 'workInstructions', 'ppapPackages', 'owner']);
        } elseif ($approval->approvable instanceof \App\Models\Dfmea) {
            $approval->approvable->load(['part', 'drawing', 'revisions.reviewedBy', 'owner']);
        } elseif ($approval->approvable instanceof \App\Models\ChangeRequest) {
            $approval->approvable->load(['user']);
        }

        return view('approvals.show', compact('approval'));
    }

    public function approve(Request $request, Approval $approval)
    {
        $request->validate(['comments' => 'nullable|string']);
        
        $this->approvalService->approve($approval, $request->comments ?? '');

        return redirect()->route('approvals.index')->with('success', 'Approved successfully.');
    }

    public function reject(Request $request, Approval $approval)
    {
        $request->validate(['comments' => 'required|string']);
        
        $this->approvalService->reject($approval, $request->comments);

        return redirect()->route('approvals.index')->with('success', 'Rejected successfully.');
    }
}

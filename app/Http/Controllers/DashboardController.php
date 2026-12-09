<?php

namespace App\Http\Controllers;

use App\Models\Part;
use App\Models\Approval;
use App\Models\ChangeRequest;
use App\Models\PpapPackage;
use App\Models\SupplierSubmission;
use App\Services\ApprovalService;
use App\Services\AuditService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(AuditService $auditService, ApprovalService $approvalService)
    {
        $user = auth()->user();

        // 1. Supplier Role Specific Dashboard Data
        if ($user?->hasRole('supplier')) {
            $mySubmissionsCount = SupplierSubmission::where('submitted_by', $user->id)->count();
            $approvedSubmissionsCount = SupplierSubmission::where('submitted_by', $user->id)->where('status', 'approved')->count();
            $pendingSubmissionsCount = SupplierSubmission::where('submitted_by', $user->id)->where('status', 'submitted')->count();
            $assignedPpapCount = $user->supplier_id
                ? PpapPackage::where(function ($q) use ($user) {
                    $q->where('supplier_id', $user->supplier_id)
                        ->orWhereHas('part', fn ($p) => $p->where('supplier_id', $user->supplier_id));
                })->count()
                : 0;

            $recentSubmissions = SupplierSubmission::with('ppapPackage.part')
                ->where('submitted_by', $user->id)
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get();

            return view('dashboard', [
                'roleType' => 'supplier',
                'kpis' => [
                    'my_submissions' => $mySubmissionsCount,
                    'approved_submissions' => $approvedSubmissionsCount,
                    'pending_submissions' => $pendingSubmissionsCount,
                    'assigned_ppap' => $assignedPpapCount,
                ],
                'recentSubmissions' => $recentSubmissions,
            ]);
        }

        // 2. Production Floor Role Specific Data
        $isProductionOnly = $user && $user->hasRole('production') && ! $user->hasAnyRole(['admin', 'engineering', 'quality_engineer']);
        if ($isProductionOnly) {
            $releasedParts = Part::with(['customer', 'revisions' => fn ($q) => $q->where('state', \App\Enums\RevisionState::RELEASED->value)])
                ->whereHas('revisions', fn ($q) => $q->where('state', \App\Enums\RevisionState::RELEASED->value))
                ->latest('updated_at')
                ->take(10)
                ->get();

            $workInstructions = \App\Models\WorkInstruction::with('part')
                ->orderByDesc('locked')
                ->latest('updated_at')
                ->take(10)
                ->get();

            $kpis = [
                'total_parts' => $releasedParts->count(),
                'locked_work_instructions' => \App\Models\WorkInstruction::where('locked', true)->count(),
                'active_work_instructions' => \App\Models\WorkInstruction::where('locked', false)->where('status', 'active')->count(),
            ];

            return view('dashboard', [
                'roleType' => 'production',
                'kpis' => $kpis,
                'releasedParts' => $releasedParts,
                'workInstructions' => $workInstructions,
                'recentAudits' => collect(),
            ]);
        }

        // 3. Internal Roles (Admin, Engineering, Quality Engineer)
        $pendingApprovals = $approvalService->getPendingForUser($user);
        $pendingApprovalsCount = $pendingApprovals->count();

        $kpis = [
            'total_parts' => Part::count(),
            'released_parts' => \App\Models\PartRevision::where('state', \App\Enums\RevisionState::RELEASED->value)->count(),
            'pending_approvals' => $pendingApprovalsCount,
            'active_change_requests' => ChangeRequest::whereIn('status', ['open', 'pending', 'under_review'])->count(),
            'ppap_status' => PpapPackage::selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status'),
            'pending_supplier_submissions' => SupplierSubmission::where('status', 'submitted')->count(),
        ];

        $recentAudits = $auditService->getRecent(10);

        return view('dashboard', [
            'roleType' => 'internal',
            'kpis' => $kpis,
            'pendingApprovals' => $pendingApprovals->take(5),
            'recentAudits' => $recentAudits,
        ]);
    }
}

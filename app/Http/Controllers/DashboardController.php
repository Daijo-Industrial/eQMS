<?php

namespace App\Http\Controllers;

use App\Models\Part;
use App\Models\Approval;
use App\Models\ChangeRequest;
use App\Models\PpapPackage;
use App\Services\AuditService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(AuditService $auditService)
    {
        $kpis = [
            'total_parts' => Part::count(),
            'pending_approvals' => Approval::where('status', 'pending')->count(),
            'active_change_requests' => ChangeRequest::where('status', 'open')->count(),
            'ppap_status' => PpapPackage::selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status'),
        ];

        $recentAudits = $auditService->getRecent(10);
        $recentActivity = []; // Additional recent activity if needed

        return view('dashboard', compact('kpis', 'recentAudits', 'recentActivity'));
    }
}

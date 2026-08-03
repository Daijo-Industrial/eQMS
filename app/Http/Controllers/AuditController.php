<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Services\AuditService;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    protected AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function index(Request $request)
    {
        $filters = $request->only(['entity_type', 'user_id', 'action', 'date_from', 'date_to']);
        
        $audits = $this->auditService->search($filters);
        
        return view('audit.index', compact('audits'));
    }

    public function show(AuditEvent $audit)
    {
        $audit->load('user');
        return view('audit.show', compact('audit'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChangeRequestRequest;
use App\Models\ChangeRequest;
use App\Models\Drawing;
use App\Models\Part;
use App\Services\AuditService;
use App\Services\ChangeRequestService;
use Illuminate\Http\Request;

class ChangeRequestController extends Controller
{
    protected ChangeRequestService $changeRequestService;

    protected AuditService $auditService;

    public function __construct(ChangeRequestService $changeRequestService, AuditService $auditService)
    {
        $this->changeRequestService = $changeRequestService;
        $this->auditService = $auditService;
    }

    public function index()
    {
        $changeRequests = ChangeRequest::with(['affected', 'initiator'])->latest()->paginate(15);

        return view('change-requests.index', compact('changeRequests'));
    }

    public function create()
    {
        $parts = Part::whereIn('status', ['active', 'released', 'review_required'])->get();
        $drawings = Drawing::whereIn('status', ['active', 'released', 'review_required'])->get();

        return view('change-requests.create', compact('parts', 'drawings'));
    }

    public function store(StoreChangeRequestRequest $request)
    {
        $changeRequest = $this->changeRequestService->create($request->validated());

        return redirect()->route('change-requests.show', $changeRequest)->with('success', 'Change Request created.');
    }

    public function show(ChangeRequest $changeRequest)
    {
        $changeRequest->load(['approvals.assignedTo', 'approvals.requestedBy', 'approvals.histories', 'affected', 'initiator']);
        $impacts = $this->changeRequestService->analyzeImpact($changeRequest);

        return view('change-requests.show', compact('changeRequest', 'impacts'));
    }

    public function edit(ChangeRequest $changeRequest)
    {
        return view('change-requests.edit', compact('changeRequest'));
    }

    public function update(Request $request, ChangeRequest $changeRequest)
    {
        $changeRequest->update($request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
        ]));

        return redirect()->route('change-requests.show', $changeRequest)->with('success', 'Change Request updated.');
    }

    public function destroy(ChangeRequest $changeRequest)
    {
        $changeRequest->delete();

        return redirect()->route('change-requests.index')->with('success', 'Change Request deleted.');
    }

    public function resolve(Request $request, ChangeRequest $changeRequest)
    {
        $request->validate(['resolution' => 'required|string']);

        $this->changeRequestService->resolve($changeRequest, $request->resolution);

        return redirect()->route('change-requests.show', $changeRequest)->with('success', 'Change Request resolved.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDrawingRequest;
use App\Http\Requests\StoreDrawingRevisionRequest;
use App\Models\Drawing;
use App\Models\DrawingRevision;
use App\Models\Part;
use App\Services\AuditService;
use App\Services\WorkflowEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

use App\Services\ApprovalService;

class DrawingController extends Controller
{
    protected AuditService $auditService;
    protected WorkflowEngine $workflowEngine;
    protected ApprovalService $approvalService;

    public function __construct(AuditService $auditService, WorkflowEngine $workflowEngine, ApprovalService $approvalService)
    {
        $this->auditService = $auditService;
        $this->workflowEngine = $workflowEngine;
        $this->approvalService = $approvalService;
    }

    public function index()
    {
        $drawings = Drawing::with(['part', 'revisions', 'owner'])->latest()->paginate(15);
        return view('drawings.index', compact('drawings'));
    }

    public function create(Request $request)
    {
        $parts = Part::whereNotIn('status', ['rejected', 'archived'])->get();

        return view('drawings.create', compact('parts'));
    }

    public function store(StoreDrawingRequest $request)
    {
        $path = $request->file('file')->store('drawings');
        $fileName = $request->file('file')->getClientOriginalName();
        $fileSize = $request->file('file')->getSize();

        $drawing = Drawing::create([
            'drawing_number' => $request->drawing_number ?? 'DRW-'.strtoupper(substr(uniqid(), -6)),
            'part_id' => $request->part_id,
            'title' => $request->title,
            'status' => 'draft',
            'owner_id' => auth()->id(),
        ]);

        $drawing->revisions()->create([
            'revision' => $request->initial_revision ?? 'A.1',
            'file_path' => $path,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'status' => 'draft',
            'approval_state' => 'draft',
            'notes' => 'Initial release',
            'uploaded_by' => auth()->id(),
        ]);

        $this->auditService->log('created', 'Drawing', $drawing->id, $request->initial_revision, 'Drawing uploaded');

        return redirect()->route('drawings.show', $drawing)->with('success', 'Drawing created.');
    }

    public function show(Drawing $drawing)
    {
        $drawing->load(['revisions.characteristics', 'part.characteristics']);

        return view('drawings.show', compact('drawing'));
    }

    public function edit(Drawing $drawing)
    {
        $statusVal = $drawing->status?->value ?? (string)$drawing->status;
        if ($statusVal === 'rejected') {
            return redirect()->route('drawings.show', $drawing)->with('error', 'This drawing is currently in Rejected status. Click "Re-Open as Draft" to unlock it for editing.');
        }
        if (in_array($statusVal, ['active', 'released'])) {
            return redirect()->route('drawings.show', $drawing)->with('error', 'Released drawings cannot be edited directly. Please submit an Engineering Change Request (ECR).');
        }

        return view('drawings.edit', compact('drawing'));
    }

    public function update(Request $request, Drawing $drawing)
    {
        $statusVal = $drawing->status?->value ?? (string)$drawing->status;
        if ($statusVal === 'rejected') {
            return redirect()->route('drawings.show', $drawing)->with('error', 'This drawing is currently in Rejected status. Click "Re-Open as Draft" to unlock it for editing.');
        }
        if (in_array($statusVal, ['active', 'released'])) {
            return redirect()->route('drawings.show', $drawing)->with('error', 'Released drawings cannot be edited directly. Please submit an Engineering Change Request (ECR).');
        }

        $drawing->update($request->validate(['title' => 'required|string|max:255']));

        return redirect()->route('drawings.show', $drawing)->with('success', 'Drawing updated.');
    }

    public function destroy(Drawing $drawing)
    {
        $drawing->delete();

        return redirect()->route('drawings.index')->with('success', 'Drawing deleted.');
    }

    public function addRevision(Drawing $drawing)
    {
        return view('drawings.revisions.create', compact('drawing'));
    }

    public function storeRevision(StoreDrawingRevisionRequest $request, Drawing $drawing)
    {
        $path = $request->file('file')->store('drawings');
        $fileName = $request->file('file')->getClientOriginalName();
        $fileSize = $request->file('file')->getSize();

        $drawing->revisions()->create([
            'revision' => $request->revision,
            'file_path' => $path,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'notes' => $request->changes,
            'uploaded_by' => auth()->id(),
        ]);

        $drawing->update(['status' => 'review_required']);

        $this->auditService->log('revision_added', 'Drawing', $drawing->id, $request->revision, 'New revision uploaded: '.$request->changes);
        $this->workflowEngine->trigger('Drawing', 'updated', $drawing);

        return redirect()->route('drawings.show', $drawing)->with('success', 'Revision added successfully.');
    }

    public function updateDraftFile(Request $request, Drawing $drawing)
    {
        $statusVal = $drawing->status?->value ?? (string)$drawing->status;
        if (!in_array($statusVal, ['draft', 'review_required'])) {
            return back()->with('error', 'Only draft drawings can have their file replaced directly.');
        }

        $request->validate([
            'file' => 'required|file|mimes:pdf,png,jpg,jpeg,gif,svg,dwg,dxf|max:20480',
            'notes' => 'nullable|string',
        ]);

        $path = $request->file('file')->store('drawings');
        $fileName = $request->file('file')->getClientOriginalName();
        $fileSize = $request->file('file')->getSize();

        $latestRev = $drawing->revisions()->latest()->first();

        if ($latestRev) {
            $latestRev->update([
                'file_path' => $path,
                'file_name' => $fileName,
                'file_size' => $fileSize,
                'notes' => $request->notes ?: $latestRev->notes,
                'uploaded_by' => auth()->id(),
            ]);
        } else {
            $drawing->revisions()->create([
                'revision' => 'A.1',
                'file_path' => $path,
                'file_name' => $fileName,
                'file_size' => $fileSize,
                'notes' => $request->notes ?: 'Initial upload',
                'uploaded_by' => auth()->id(),
                'status' => 'draft',
                'approval_state' => 'draft',
            ]);
        }

        $this->auditService->log('updated', 'Drawing', $drawing->id, null, 'Draft file replaced');

        return redirect()->route('drawings.show', $drawing)->with('success', 'Draft drawing file updated successfully.');
    }

    public function downloadRevision(DrawingRevision $revision)
    {
        if (! $revision->file_path || ! Storage::exists($revision->file_path)) {
            return back()->with('error', 'File not found on server.');
        }

        return Storage::download($revision->file_path, $revision->file_name ?? basename($revision->file_path));
    }

    public function previewRevision(DrawingRevision $revision)
    {
        if (! $revision->file_path || ! Storage::exists($revision->file_path)) {
            abort(404, 'Drawing file not found.');
        }

        $fullPath = Storage::path($revision->file_path);
        $mimeType = Storage::mimeType($revision->file_path) ?? 'application/octet-stream';

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.($revision->file_name ?? basename($revision->file_path)).'"',
        ]);
    }

    public function requestApproval(Drawing $drawing)
    {
        if (!in_array($drawing->status?->value ?? $drawing->status, ['draft', 'review_required'])) {
            return back()->with('error', 'Only draft or review-required drawings can be submitted for approval.');
        }

        $drawing->update(['status' => 'pending_approval']);
        $drawing->revisions()->latest()->first()?->update(['approval_state' => 'pending']);

        $approver = \App\Models\User::whereHas('roles', fn($q) => $q->whereIn('name', ['admin', 'quality_engineer', 'engineering']))
            ->where('id', '!=', auth()->id())
            ->first() ?? \App\Models\User::first();

        $this->approvalService->requestApproval($drawing, $approver, "Initial Release Approval: {$drawing->drawing_number}");
        $this->auditService->log('approval_requested', 'Drawing', $drawing->id, null, 'Submitted for initial release approval');

        return back()->with('success', 'Drawing submitted for approval.');
    }

    public function reopen(Drawing $drawing)
    {
        $statusVal = $drawing->status?->value ?? (string)$drawing->status;
        if ($statusVal !== 'rejected') {
            return back()->with('error', 'Only rejected drawings can be re-opened as draft.');
        }

        $drawing->update(['status' => 'draft']);
        $drawing->revisions()->latest()->first()?->update([
            'approval_state' => 'draft',
            'status' => 'draft',
        ]);
        $this->auditService->log('reopened', 'Drawing', $drawing->id, null, 'Re-opened rejected drawing back to draft state for editing.');

        return back()->with('success', 'Drawing reset to Draft state. You may now edit and re-submit.');
    }
}

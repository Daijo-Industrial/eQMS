<?php

namespace App\Http\Controllers;

use App\Models\Drawing;
use App\Models\Part;
use App\Http\Requests\StoreDrawingRequest;
use App\Http\Requests\StoreDrawingRevisionRequest;
use App\Services\AuditService;
use App\Services\WorkflowEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DrawingController extends Controller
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
        $drawings = Drawing::with('part')->paginate(15);
        return view('drawings.index', compact('drawings'));
    }

    public function create(Request $request)
    {
        $parts = Part::all();
        return view('drawings.create', compact('parts'));
    }

    public function store(StoreDrawingRequest $request)
    {
        $path = $request->file('file')->store('drawings');
        
        $drawing = Drawing::create([
            'part_id' => $request->part_id,
            'title' => $request->title,
            'status' => 'draft',
        ]);
        
        $drawing->revisions()->create([
            'revision' => $request->initial_revision,
            'file_path' => $path,
            'changes' => 'Initial release',
            'created_by' => auth()->id()
        ]);

        $this->auditService->log('created', 'Drawing', $drawing->id, $request->initial_revision, 'Drawing uploaded');

        return redirect()->route('drawings.show', $drawing)->with('success', 'Drawing created.');
    }

    public function show(Drawing $drawing)
    {
        $drawing->load('revisions', 'part');
        return view('drawings.show', compact('drawing'));
    }

    public function edit(Drawing $drawing)
    {
        return view('drawings.edit', compact('drawing'));
    }

    public function update(Request $request, Drawing $drawing)
    {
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
        
        $drawing->revisions()->create([
            'revision' => $request->revision,
            'file_path' => $path,
            'changes' => $request->changes,
            'created_by' => auth()->id()
        ]);
        
        $drawing->update(['status' => 'review_required']);

        $this->auditService->log('revision_added', 'Drawing', $drawing->id, $request->revision, 'New revision uploaded: ' . $request->changes);
        $this->workflowEngine->trigger('Drawing', 'updated', $drawing);

        return redirect()->route('drawings.show', $drawing)->with('success', 'Revision added successfully.');
    }
}

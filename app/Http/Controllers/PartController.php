<?php

namespace App\Http\Controllers;

use App\Models\Part;
use App\Http\Requests\StorePartRequest;
use App\Http\Requests\UpdatePartRequest;
use App\Services\AuditService;
use Illuminate\Http\Request;

class PartController extends Controller
{
    protected AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function index(Request $request)
    {
        $parts = Part::query()
            ->when($request->search, function ($query, $search) {
                $query->where('part_number', 'like', "%{$search}%")
                      ->orWhere('name', 'like', "%{$search}%");
            })
            ->paginate(15);
            
        return view('parts.index', compact('parts'));
    }

    public function create()
    {
        return view('parts.create');
    }

    public function store(StorePartRequest $request)
    {
        $part = Part::create(array_merge($request->validated(), [
            'owner_id' => auth()->id() ?? $request->owner_id ?? null,
        ]));
        
        $this->auditService->log('created', 'Part', $part->id, $part->revision, 'Part created');

        return redirect()->route('parts.index')->with('success', 'Part created successfully.');
    }

    public function show(Part $part)
    {
        $part->load(['drawings', 'dfmeas', 'pfmeas', 'controlPlans', 'workInstructions', 'ppapPackages']);
        return view('parts.show', compact('part'));
    }

    public function edit(Part $part)
    {
        if ($part->status === 'active' || $part->status === 'released') {
            return redirect()->route('parts.show', $part)->with('error', 'Released parts cannot be edited directly. Please submit an Engineering Change Request (ECR).');
        }

        return view('parts.edit', compact('part'));
    }

    public function update(UpdatePartRequest $request, Part $part)
    {
        if ($part->status === 'active' || $part->status === 'released') {
            return redirect()->route('parts.show', $part)->with('error', 'Released parts cannot be edited directly. Please submit an Engineering Change Request (ECR).');
        }

        $part->update($request->validated());
        
        $this->auditService->log('updated', 'Part', $part->id, $part->revision, 'Part updated');

        return redirect()->route('parts.show', $part)->with('success', 'Part updated successfully.');
    }

    public function destroy(Part $part)
    {
        $part->delete();
        
        $this->auditService->log('deleted', 'Part', $part->id, null, 'Part deleted');

        return redirect()->route('parts.index')->with('success', 'Part deleted successfully.');
    }
}

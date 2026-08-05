<?php

namespace App\Http\Controllers;

use App\Models\PpapPackage;
use App\Models\Supplier;
use App\Models\SupplierSubmission;
use Illuminate\Http\Request;

class SupplierSubmissionController extends Controller
{
    public function index()
    {
        $submissions = SupplierSubmission::with(['supplier', 'ppapPackage.part', 'submittedBy', 'reviewedBy'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);
            
        return view('supplier-submissions.index', compact('submissions'));
    }

    public function create()
    {
        if (!auth()->user()?->hasRole('supplier')) {
            abort(403, 'Only supplier users are authorized to create new submissions.');
        }

        $suppliers = Supplier::orderBy('name')->get();
        $ppapPackages = PpapPackage::with('part')
            ->whereNotIn('status', ['approved', 'rejected'])
            ->orderBy('created_at', 'desc')
            ->get();
            
        return view('supplier-submissions.create', compact('suppliers', 'ppapPackages'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()?->hasRole('supplier')) {
            abort(403, 'Only supplier users are authorized to create new submissions.');
        }

        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'ppap_package_id' => 'required|exists:ppap_packages,id',
            'revision' => 'required|string|max:255',
            'comments' => 'nullable|string',
        ]);

        SupplierSubmission::create([
            'supplier_id' => $request->supplier_id,
            'ppap_package_id' => $request->ppap_package_id,
            'revision' => $request->revision,
            'status' => 'submitted',
            'submitted_by' => auth()->id(),
            'comments' => $request->comments,
            'submitted_at' => now(),
        ]);

        return redirect()->route('supplier-submissions.index')
            ->with('success', 'Supplier submission created successfully.');
    }

    public function show(SupplierSubmission $supplierSubmission)
    {
        $supplierSubmission->load(['supplier', 'ppapPackage.part', 'submittedBy', 'reviewedBy']);
        
        return view('supplier-submissions.show', compact('supplierSubmission'));
    }

    public function updateStatus(Request $request, SupplierSubmission $submission)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected',
            'comments' => 'nullable|string'
        ]);

        $submission->update([
            'status' => $request->status,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'comments' => $submission->comments . ($request->comments ? "\n\nReviewer Notes: " . $request->comments : '')
        ]);

        return redirect()->route('supplier-submissions.show', $submission)
            ->with('success', 'Submission status updated to ' . ucfirst($request->status) . '.');
    }
}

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
        $user = auth()->user();
        $isSupplier = $user && $user->hasRole('supplier') && ! $user->isAdmin();

        $submissions = SupplierSubmission::with(['supplier', 'ppapPackage.part', 'submittedBy', 'reviewedBy'])
            ->when($isSupplier, function ($q) use ($user) {
                $q->where('supplier_id', $user->supplier_id ?? 0);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('supplier-submissions.index', compact('submissions'));
    }

    public function create()
    {
        $user = auth()->user();
        if (! $user?->hasRole('supplier')) {
            abort(403, 'Only supplier users are authorized to create new submissions.');
        }

        $suppliers = $user->supplier_id
            ? Supplier::where('id', $user->supplier_id)->get()
            : Supplier::orderBy('name')->get();

        $ppapPackages = PpapPackage::with('part')
            ->when($user->supplier_id, function ($q) use ($user) {
                $q->where(function ($sub) use ($user) {
                    $sub->where('supplier_id', $user->supplier_id)
                        ->orWhereHas('part', fn ($p) => $p->where('supplier_id', $user->supplier_id));
                });
            })
            ->whereNotIn('status', ['approved', 'rejected'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('supplier-submissions.create', compact('suppliers', 'ppapPackages'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (! $user?->hasRole('supplier')) {
            abort(403, 'Only supplier users are authorized to create new submissions.');
        }

        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'ppap_package_id' => 'required|exists:ppap_packages,id',
            'revision' => 'required|string|max:255',
            'comments' => 'nullable|string',
        ]);

        if ($user->supplier_id && (int) $request->supplier_id !== (int) $user->supplier_id) {
            abort(403, 'You may only submit for your assigned supplier account.');
        }

        $package = PpapPackage::with('part')->findOrFail($request->ppap_package_id);
        $this->authorize('upload', $package);

        SupplierSubmission::create([
            'supplier_id' => $user->supplier_id ?? $request->supplier_id,
            'ppap_package_id' => $package->id,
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
        $this->authorize('view', $supplierSubmission);
        $supplierSubmission->load(['supplier', 'ppapPackage.part', 'submittedBy', 'reviewedBy']);

        return view('supplier-submissions.show', compact('supplierSubmission'));
    }

    public function updateStatus(Request $request, SupplierSubmission $submission)
    {
        $this->authorize('review', $submission);

        $request->validate([
            'status' => 'required|in:approved,rejected',
            'comments' => $request->input('status') === 'rejected' ? 'required|string|min:3' : 'nullable|string',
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

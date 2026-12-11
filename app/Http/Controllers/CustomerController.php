<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\AuditService;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    protected AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function index()
    {
        $customers = Customer::withCount(['parts', 'ppapPackages'])->paginate(15);
        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:customers,code',
            'contact_name' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'status' => 'required|string|in:active,inactive',
            'notes' => 'nullable|string',
        ]);

        $customer = Customer::create($data);

        $this->auditService->log('created', 'Customer', $customer->id, null, 'Customer created: ' . $customer->name);

        return redirect()->route('customers.show', $customer)->with('success', 'Customer account created successfully.');
    }

    public function show(Customer $customer)
    {
        $customer->load(['parts.ppapPackages', 'parts.drawings', 'parts.dfmeas', 'parts.pfmeas']);
        $csrProfile = $customer->getCsrProfile();
        $elementDefinitions = \App\Models\PpapElementDefinition::activeElementsMap();

        return view('customers.show', compact('customer', 'csrProfile', 'elementDefinitions'));
    }

    public function edit(Customer $customer)
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:customers,code,' . $customer->id,
            'contact_name' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'status' => 'required|string|in:active,inactive',
            'notes' => 'nullable|string',
        ]);

        $customer->update($data);

        $this->auditService->log('updated', 'Customer', $customer->id, null, 'Customer updated: ' . $customer->name);

        return redirect()->route('customers.show', $customer)->with('success', 'Customer profile updated successfully.');
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();
        return redirect()->route('customers.index')->with('success', 'Customer account deleted.');
    }

    public function updatePpapConfig(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'default_submission_level' => 'nullable|integer|min:1|max:5',
            'ppk_threshold' => 'nullable|numeric|min:0',
            'cpk_threshold' => 'nullable|numeric|min:0',
            'psw_format' => 'nullable|string|max:120',
            'imds_required' => 'nullable|boolean',
            'csr_notes' => 'nullable|string|max:2000',
            'ppap_config' => 'nullable|array',
        ]);

        $config = array_merge(
            is_array($customer->ppap_config) ? $customer->ppap_config : [],
            $validated['ppap_config'] ?? []
        );

        foreach (['default_submission_level', 'ppk_threshold', 'cpk_threshold', 'psw_format', 'imds_required', 'csr_notes'] as $key) {
            if (array_key_exists($key, $validated) && $validated[$key] !== null) {
                $config[$key] = $validated[$key];
            }
        }

        $customer->update(['ppap_config' => $config]);

        $syncedCount = 0;
        if ($request->boolean('sync_existing_ppaps')) {
            $syncableStatuses = ['draft', 'pending', 'review_required', 'under_review', 'submitted'];
            $packages = $customer->ppapPackages()
                ->whereIn('ppap_packages.status', $syncableStatuses)
                ->with('elements')
                ->get();

            foreach ($packages as $ppap) {
                $ppap->initializeOrSyncElements($customer);
                $syncedCount++;
            }
        }

        $auditMsg = 'Updated Customer PPAP / CSR configuration'
            .($syncedCount > 0 ? " and synced {$syncedCount} non-approved PPAP package(s)" : '');
        $this->auditService->log('updated', 'Customer', $customer->id, null, $auditMsg);

        $flash = $syncedCount > 0
            ? "Customer PPAP Submission Matrix updated and synced to {$syncedCount} draft/in-review PPAP package(s)."
            : 'Customer PPAP Submission Matrix updated.';

        return back()->with('success', $flash);
    }
}

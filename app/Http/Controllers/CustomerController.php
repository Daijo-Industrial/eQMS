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
        return view('customers.show', compact('customer'));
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
        $config = $request->input('ppap_config', []);
        $customer->update(['ppap_config' => $config]);

        $this->auditService->log('updated', 'Customer', $customer->id, null, 'Updated Customer PPAP matrix configuration');

        return back()->with('success', 'Customer PPAP Submission Matrix updated.');
    }
}

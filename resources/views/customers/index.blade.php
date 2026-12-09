@extends('layouts.app')

@section('title', 'Customers Directory')

@section('content')
<x-page-header title="Customer Directory (OEM Accounts)">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Customers' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('customers.create') }}">
            <x-button variant="primary">+ New Customer Account</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<x-card>
    <x-data-table :headers="['Customer Name / Code', 'Contact Info', 'Assigned Parts', 'PPAP Vaults', 'Status', 'Actions']">
        @forelse($customers as $customer)
            <tr class="hover:bg-slate-700/30 transition-colors">
                <td class="px-6 py-4 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <a href="{{ route('customers.show', $customer) }}" class="text-blue-600 dark:text-blue-400 hover:underline block">
                        {{ $customer->name }}
                    </a>
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-mono block">{{ $customer->code }}</span>
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                    @if($customer->contact_name || $customer->contact_email)
                        <div class="text-slate-800 dark:text-slate-200 font-medium">{{ $customer->contact_name ?? 'N/A' }}</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 font-mono">{{ $customer->contact_email ?? '' }}</div>
                    @else
                        <span class="text-slate-500 italic">No contact specified</span>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono">
                    <span class="px-2.5 py-1 rounded-md bg-white dark:bg-slate-800 text-blue-600 dark:text-blue-400 border border-slate-200 dark:border-slate-700 font-semibold">
                        {{ $customer->parts_count ?? 0 }} Parts
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono">
                    <span class="px-2.5 py-1 rounded-md bg-white dark:bg-slate-800 text-cyan-400 border border-slate-200 dark:border-slate-700 font-semibold">
                        {{ $customer->ppap_packages_count ?? 0 }} Vaults
                    </span>
                </td>
                <td class="px-6 py-4 text-sm">
                    @if($customer->status === 'active')
                        <x-badge type="success">Active</x-badge>
                    @else
                        <x-badge type="neutral">Inactive</x-badge>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm font-medium space-x-3">
                    <a href="{{ route('customers.show', $customer) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-300 font-semibold">
                        View Profile
                    </a>
                    <a href="{{ route('customers.edit', $customer) }}" class="text-slate-500 dark:text-slate-400 hover:text-slate-200">
                        Edit
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                    <x-empty-state 
                        title="No Customer Accounts Registered" 
                        message="Register OEM Customer accounts to manage Customer Part Numbers and PPAP submission levels."
                    />
                </td>
            </tr>
        @endforelse
    </x-data-table>

    @if(isset($customers) && method_exists($customers, 'hasPages') && $customers->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-700/50">
            {{ $customers->links() }}
        </div>
    @endif
</x-card>
@endsection

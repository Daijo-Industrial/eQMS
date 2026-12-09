@extends('layouts.app')

@section('title', 'Customer: ' . $customer->name)

@section('content')
<x-page-header :title="'Customer Profile: ' . $customer->name">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Customers' => route('customers.index'), $customer->name => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('customers.edit', $customer) }}">
            <x-button variant="secondary">Edit Customer Profile</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<div class="space-y-6">
    <!-- Customer Header Details -->
    <x-card header="Customer Account Overview">
        <dl class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Customer Code</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100 font-mono">{{ $customer->code }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Contact Person</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $customer->contact_name ?? 'N/A' }}</dd>
                @if($customer->contact_email)
                    <div class="text-xs text-slate-500 dark:text-slate-400 font-mono">{{ $customer->contact_email }}</div>
                @endif
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Contact Phone</dt>
                <dd class="mt-1 text-sm text-slate-700 dark:text-slate-300 font-mono">{{ $customer->contact_phone ?? 'N/A' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Account Status</dt>
                <dd class="mt-1 text-sm">
                    @if($customer->status === 'active')
                        <x-badge type="success">Active OEM</x-badge>
                    @else
                        <x-badge type="neutral">Inactive</x-badge>
                    @endif
                </dd>
            </div>
        </dl>

        @if($customer->address || $customer->notes)
            <div class="border-t border-slate-200 dark:border-slate-700/50 mt-6 pt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                @if($customer->address)
                    <div>
                        <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Plant Location / Address</dt>
                        <dd class="text-xs text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-900/60 p-3 rounded-lg border border-slate-200 dark:border-slate-700/50">{{ $customer->address }}</dd>
                    </div>
                @endif
                @if($customer->notes)
                    <div>
                        <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Quality Requirements & Notes</dt>
                        <dd class="text-xs text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-900/60 p-3 rounded-lg border border-slate-200 dark:border-slate-700/50">{{ $customer->notes }}</dd>
                    </div>
                @endif
            </div>
        @endif
    </x-card>

    <!-- Customer Associated Parts & Customer Part Numbers -->
    <x-card header="Customer Produced Parts & Cross-References">
        <x-data-table :headers="['Internal Part #', 'Customer Part #', 'Part Name', 'Drawing', 'Quality Vaults', 'Part Status']">
            @forelse($customer->parts as $part)
                <tr class="hover:bg-slate-700/30 transition-colors">
                    <td class="px-6 py-4 text-sm font-mono font-semibold text-slate-900 dark:text-slate-100">
                        <a href="{{ route('parts.show', $part) }}" class="text-blue-600 dark:text-blue-400 hover:underline">
                            {{ $part->part_number }}
                        </a>
                    </td>
                    <td class="px-6 py-4 text-sm font-mono text-cyan-400 font-bold">
                        {{ $part->customer_part_number ?? '—' }}
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-800 dark:text-slate-200">
                        {{ $part->name }}
                    </td>
                    <td class="px-6 py-4 text-sm font-mono text-slate-700 dark:text-slate-300">
                        {{ $part->drawings->first()?->drawing_number ?? '—' }}
                    </td>
                    <td class="px-6 py-4 text-sm font-mono text-slate-700 dark:text-slate-300">
                        @if($part->ppapPackages->count() > 0)
                            <a href="{{ route('ppap.show', $part->ppapPackages->first()) }}" class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                                {{ $part->ppapPackages->first()->document_number ?? ('PPAP-' . $part->part_number) }}
                            </a>
                        @else
                            <span class="text-slate-500 italic">No Vault</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm">
                        <x-badge type="info">{{ is_object($part->status) ? $part->status->label() : ucfirst($part->status) }}</x-badge>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                        <x-empty-state 
                            title="No Parts Linked to Customer" 
                            message="Assign internal parts to this customer account to track Customer Part Numbers."
                        />
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-card>
</div>
@endsection

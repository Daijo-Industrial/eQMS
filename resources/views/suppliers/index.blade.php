@extends('layouts.app')

@section('title', 'Suppliers')

@section('content')
<x-page-header title="Approved Supplier Network">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Suppliers' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('suppliers.create') }}">
            <x-button variant="primary">New Supplier</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<x-card>
    <x-data-table :headers="['Supplier Name', 'Supplier Code', 'Contact Email', 'Status', 'Actions']">
        @forelse($suppliers as $supplier)
            <tr class="hover:bg-slate-700/30 transition-colors">
                <td class="px-6 py-4 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <a href="{{ route('suppliers.show', $supplier) }}" class="text-blue-600 dark:text-blue-400 hover:underline">
                        {{ $supplier->name }}
                    </a>
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono">
                    {{ $supplier->code ?? ('SUP-' . str_pad($supplier->id, 4, '0', STR_PAD_LEFT)) }}
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                    {{ $supplier->email ?? $supplier->contact_email ?? 'N/A' }}
                </td>
                <td class="px-6 py-4 text-sm">
                    @if(($supplier->status ?? 'active') === 'active')
                        <x-badge type="success">Active</x-badge>
                    @else
                        <x-badge type="warning">{{ ucfirst($supplier->status ?? 'Inactive') }}</x-badge>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm font-medium">
                    <a href="{{ route('suppliers.show', $supplier) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-300 font-semibold">
                        View Details
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                    <x-empty-state 
                        title="No Suppliers Found" 
                        message="Add an approved supplier to manage PPAP submissions."
                    />
                </td>
            </tr>
        @endforelse
    </x-data-table>

    @if(isset($suppliers) && method_exists($suppliers, 'hasPages') && $suppliers->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-700/50">
            {{ $suppliers->links() }}
        </div>
    @endif
</x-card>
@endsection

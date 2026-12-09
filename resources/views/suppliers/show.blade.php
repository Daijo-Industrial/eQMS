@extends('layouts.app')

@section('title', 'Supplier Details')

@section('content')
<x-page-header title="Supplier: {{ $supplier->name }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Suppliers' => route('suppliers.index'), $supplier->name => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('suppliers.edit', $supplier) }}">
            <x-button variant="primary">Edit Supplier</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<div class="space-y-6">
    <x-card header="Supplier Overview">
        <dl class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <dt class="text-sm font-medium text-slate-500 dark:text-slate-400">Supplier Name</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $supplier->name }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500 dark:text-slate-400">Vendor Code</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $supplier->code }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500 dark:text-slate-400">Status</dt>
                <dd class="mt-1 text-sm">
                    @if($supplier->status === 'active')
                        <x-badge type="success">Active</x-badge>
                    @else
                        <x-badge type="danger">Inactive</x-badge>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500 dark:text-slate-400">Contact Person</dt>
                <dd class="mt-1 text-sm text-slate-800 dark:text-slate-200">{{ $supplier->contact_name ?? 'N/A' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500 dark:text-slate-400">Contact Email</dt>
                <dd class="mt-1 text-sm text-slate-800 dark:text-slate-200">{{ $supplier->email ?? 'N/A' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500 dark:text-slate-400">Created At</dt>
                <dd class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $supplier->created_at ? $supplier->created_at->format('Y-m-d H:i') : 'N/A' }}</dd>
            </div>
        </dl>
    </x-card>
</div>
@endsection

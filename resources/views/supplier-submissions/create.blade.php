@extends('layouts.app')

@section('title', 'Log Supplier Submission')

@section('content')
<x-page-header title="Log Supplier Submission">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Submissions' => route('supplier-submissions.index'), 'New' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('supplier-submissions.store') }}" method="POST" class="space-y-6">
            @csrf

            <div>
                <label for="supplier_id" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Supplier</label>
                <select name="supplier_id" id="supplier_id" required class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-3 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:border-blue-500">
                    <option value="">Select Supplier...</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}">{{ $supplier->name }} (Code: {{ $supplier->code ?? 'N/A' }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="ppap_package_id" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Target PPAP Package</label>
                <select name="ppap_package_id" id="ppap_package_id" required class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-3 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:border-blue-500">
                    <option value="">Select PPAP Package...</option>
                    @foreach($ppapPackages as $package)
                        <option value="{{ $package->id }}">
                            Package #{{ $package->id }} — Part: {{ $package->part->part_number ?? 'N/A' }} (Level {{ $package->submission_level }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="revision" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Revision Tag</label>
                <x-input type="text" name="revision" id="revision" required placeholder="e.g. Rev A" value="Rev A" class="w-full" />
            </div>

            <div>
                <label for="comments" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Submission Notes / Remarks</label>
                <textarea name="comments" id="comments" rows="3" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-3 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:border-blue-500" placeholder="Notes from supplier or uploading engineer..."></textarea>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-700/50">
                <a href="{{ route('supplier-submissions.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Submit Record</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

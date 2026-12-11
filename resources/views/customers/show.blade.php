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

    <!-- Customer CSR Profile & PPAP Submission Matrix -->
    <x-card header="CSR Profile & PPAP Submission Matrix">
        <form action="{{ route('customers.ppap-config', $customer) }}" method="POST" class="space-y-6">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <x-select id="default_submission_level" name="default_submission_level" label="Default Submission Level">
                    @for($lvl = 1; $lvl <= 5; $lvl++)
                        <option value="{{ $lvl }}" {{ (int) ($csrProfile['default_submission_level'] ?? 3) === $lvl ? 'selected' : '' }}>
                            Level {{ $lvl }}
                        </option>
                    @endfor
                </x-select>
                <x-input id="ppk_threshold" name="ppk_threshold" type="number" step="0.01" min="0" label="Ppk Threshold" value="{{ old('ppk_threshold', $csrProfile['ppk_threshold'] ?? 1.67) }}" />
                <x-input id="cpk_threshold" name="cpk_threshold" type="number" step="0.01" min="0" label="Cpk Threshold" value="{{ old('cpk_threshold', $csrProfile['cpk_threshold'] ?? 1.33) }}" />
                <x-input id="psw_format" name="psw_format" label="PSW Format" value="{{ old('psw_format', $csrProfile['psw_format'] ?? '') }}" placeholder="e.g. AIAG 4th Ed" />
            </div>

            <div class="flex flex-wrap items-center gap-6">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                    <input type="hidden" name="imds_required" value="0">
                    <input type="checkbox" name="imds_required" value="1" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" {{ !empty($csrProfile['imds_required']) ? 'checked' : '' }}>
                    <span>IMDS / Material Reporting Required</span>
                </label>
                <div class="flex-1 min-w-[240px]">
                    <x-input id="csr_notes" name="csr_notes" label="CSR Notes" value="{{ old('csr_notes', $csrProfile['notes'] ?? '') }}" placeholder="Special customer packaging, audit, or labeling notes" />
                </div>
            </div>

            @php $activeLevelKey = 'level_' . ($csrProfile['default_submission_level'] ?? 3); @endphp
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-700 rounded-lg">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/70">
                        <tr>
                            <th class="px-4 py-2 text-left font-medium text-slate-500 dark:text-slate-400">#</th>
                            <th class="px-4 py-2 text-left font-medium text-slate-500 dark:text-slate-400">PPAP Element</th>
                            <th class="px-4 py-2 text-left font-medium text-slate-500 dark:text-slate-400">Requirement ({{ strtoupper(str_replace('_', ' ', $activeLevelKey)) }})</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                        @foreach($elementDefinitions as $elKey => $elName)
                            @php
                                $elNum = $loop->iteration;
                                if (preg_match('/element_(\d+)/', (string) $elKey, $m)) {
                                    $elNum = (int) $m[1];
                                }
                                $currentReq = $customer->getElementRequirementType($elNum, $activeLevelKey);
                            @endphp
                            <tr>
                                <td class="px-4 py-2 font-mono text-slate-500">{{ $elNum }}</td>
                                <td class="px-4 py-2 text-slate-800 dark:text-slate-200">{{ $elName }}</td>
                                <td class="px-4 py-2">
                                    <select name="ppap_config[{{ $activeLevelKey }}][{{ $elNum }}]" class="rounded border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs py-1 px-2">
                                        <option value="submit" {{ $currentReq === 'submit' ? 'selected' : '' }}>Submit (S)</option>
                                        <option value="retain" {{ $currentReq === 'retain' ? 'selected' : '' }}>Retain (R)</option>
                                        <option value="waived" {{ $currentReq === 'waived' ? 'selected' : '' }}>Waived (N/A)</option>
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4">
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                    <input type="checkbox" name="sync_existing_ppaps" value="1" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    <span>Apply changes to existing draft / in-review PPAPs for this customer (approved/released packages are never overwritten)</span>
                </label>
                <x-button variant="primary" type="submit" size="sm">Save CSR Profile & Matrix</x-button>
            </div>
        </form>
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

@extends('layouts.app')

@section('title', 'Process Flow: ' . $processFlow->title)

@section('content')
<x-page-header :title="'Process Flow: ' . $processFlow->title">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Process Flows' => route('process-flows.index'), $processFlow->title => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        @php $pfStatusVal = $processFlow->status instanceof \BackedEnum ? $processFlow->status->value : (string) $processFlow->status; @endphp
        <div class="flex items-center space-x-2">
            @if(in_array($pfStatusVal, ['draft', 'review_required'], true))
                <form action="{{ route('process-flows.request-approval', $processFlow) }}" method="POST" class="inline">
                    @csrf
                    <x-button variant="primary" type="submit" size="sm">Submit for Approval</x-button>
                </form>
            @elseif($pfStatusVal === 'rejected')
                <form action="{{ route('process-flows.reopen', $processFlow) }}" method="POST" class="inline">
                    @csrf
                    <x-button variant="secondary" type="submit" size="sm">Re-Open as Draft</x-button>
                </form>
            @endif
            <x-button variant="secondary" size="sm" x-data x-on:click="$dispatch('open-modal', 'add-step-modal')">
                + Add Operation Step
            </x-button>
            @if(!in_array($pfStatusVal, ['active', 'approved', 'released'], true) || auth()->user()?->isAdmin())
                <a href="{{ route('process-flows.edit', $processFlow) }}">
                    <x-button variant="secondary" size="sm">Edit Process Flow</x-button>
                </a>
            @endif
        </div>
    </x-slot:actions>
</x-page-header>

{{-- APQP Pipeline Traceability Navigation --}}
<x-apqp-pipeline :part="$processFlow->part" currentStage="process_flow" />

<div class="space-y-6">
    <x-card header="Process Flow Overview">
        <dl class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Part Number</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <a href="{{ route('parts.show', $processFlow->part) }}" class="text-blue-600 dark:text-blue-400 hover:underline">
                        {{ $processFlow->part->part_number ?? 'N/A' }}
                    </a>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Revision</dt>
                <dd class="mt-1 text-sm font-semibold font-mono text-slate-900 dark:text-slate-100">{{ $processFlow->revision }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Status</dt>
                <dd class="mt-1 text-sm">
                    <x-badge :type="is_object($processFlow->status) ? $processFlow->status->badgeType() : 'info'">
                        {{ is_object($processFlow->status) ? $processFlow->status->label() : ucfirst($processFlow->status) }}
                    </x-badge>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Owner</dt>
                <dd class="mt-1 text-sm text-slate-700 dark:text-slate-300">{{ $processFlow->owner->name ?? 'System' }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card header="Manufacturing Operation Steps & Flow Sequences">
        <x-slot:action>
            <x-button variant="secondary" class="text-xs" x-data x-on:click="$dispatch('open-modal', 'add-step-modal')">
                + Add Step
            </x-button>
        </x-slot:action>

        <x-data-table :headers="['Op #', 'Operation Name', 'Type / Symbol', 'Workstation / Machine', 'Process Description']">
            @php
                $steps = is_array($processFlow->content) ? $processFlow->content : json_decode($processFlow->content ?? '[]', true);
            @endphp
            @forelse($steps as $step)
                <tr>
                    <td class="px-6 py-4 text-sm font-mono font-bold text-sky-400">{{ $step['step_number'] ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-900 dark:text-slate-100 font-medium">{{ $step['operation_name'] ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm">
                        <span class="px-2 py-0.5 rounded text-xs font-semibold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300">
                            {{ $step['operation_type'] ?? 'Operation' }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono">{{ $step['workstation'] ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400 max-w-xs">{{ $step['description'] ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                        No operation steps configured yet. Click <strong>+ Add Operation Step</strong> to build the manufacturing sequence.
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-card>
</div>

<!-- Add Operation Step Modal -->
<x-modal name="add-step-modal" title="Add Manufacturing Operation Step">
    <form action="{{ route('process-flows.steps.store', $processFlow) }}" method="POST" class="p-6 space-y-4">
        @csrf
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="step_number" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Operation Number *</label>
                <x-input id="step_number" name="step_number" required placeholder="e.g. Op 010" class="w-full" />
            </div>
            <div>
                <label for="operation_name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Operation Name *</label>
                <x-input id="operation_name" name="operation_name" required placeholder="e.g. Blanking / CNC Milling" class="w-full" />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="operation_type" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Operation Type *</label>
                <select id="operation_type" name="operation_type" required class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-2.5 text-xs text-slate-800 dark:text-slate-200">
                    <option value="Operation">Operation (Manufacturing)</option>
                    <option value="Inspection">Inspection / Quality Check</option>
                    <option value="Transportation">Transportation / Move</option>
                    <option value="Storage">Storage / Inventory</option>
                    <option value="Delay">Delay / Buffer</option>
                </select>
            </div>
            <div>
                <label for="workstation" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Workstation / Machine Code</label>
                <x-input id="workstation" name="workstation" placeholder="e.g. Press-04 / CNC Line 2" class="w-full" />
            </div>
        </div>

        <div>
            <label for="description" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Process Description & Parameters</label>
            <textarea id="description" name="description" rows="3" placeholder="Brief process description or machine parameters..." class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500"></textarea>
        </div>

        <div class="pt-4 flex justify-end space-x-3 border-t border-slate-200 dark:border-slate-700">
            <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'add-step-modal')">Cancel</x-button>
            <x-button type="submit" variant="primary">Save Operation Step</x-button>
        </div>
    </form>
</x-modal>
@endsection

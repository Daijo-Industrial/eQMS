@extends('layouts.app')

@section('title', 'Control Plan: ' . $controlPlan->title)

@section('content')
<x-page-header :title="'Control Plan: ' . $controlPlan->title">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Control Plans' => route('control-plans.index'), $controlPlan->title => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        @php $cpStatusVal = $controlPlan->status instanceof \BackedEnum ? $controlPlan->status->value : (string) $controlPlan->status; @endphp
        <div class="flex items-center space-x-2">
            @if(in_array($cpStatusVal, ['draft', 'review_required'], true))
                <form action="{{ route('control-plans.request-approval', $controlPlan) }}" method="POST" class="inline">
                    @csrf
                    <x-button variant="primary" type="submit" size="sm">Submit for Approval</x-button>
                </form>
            @elseif($cpStatusVal === 'rejected')
                <form action="{{ route('control-plans.reopen', $controlPlan) }}" method="POST" class="inline">
                    @csrf
                    <x-button variant="secondary" type="submit" size="sm">Re-Open as Draft</x-button>
                </form>
            @endif
            <x-button variant="secondary" size="sm" x-data x-on:click="$dispatch('open-modal', 'add-item-modal')">
                + Add Control Item
            </x-button>
            @if(!in_array($cpStatusVal, ['active', 'approved', 'released'], true) || auth()->user()?->isAdmin())
                <a href="{{ route('control-plans.edit', $controlPlan) }}">
                    <x-button variant="secondary" size="sm">Edit Control Plan</x-button>
                </a>
            @endif
        </div>
    </x-slot:actions>
</x-page-header>

{{-- APQP Pipeline Traceability Navigation --}}
<x-apqp-pipeline :part="$controlPlan->part" currentStage="control_plan" />

{{-- Approval Rejection Warning Banner --}}
<x-rejection-banner :approvable="$controlPlan" />

{{-- Golden Thread Change Review Warning Banner --}}
<x-review-warning-banner :entity="$controlPlan" entityType="ControlPlan" label="Control Plan" />

<div class="space-y-6">
    <x-card header="Control Plan Information & APQP Traceability">
        <dl class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Part Number</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <a href="{{ route('parts.show', $controlPlan->part) }}" class="text-blue-600 dark:text-blue-400 hover:underline">
                        {{ $controlPlan->part->part_number ?? 'N/A' }}
                    </a>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Upstream PFMEA</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    @if($controlPlan->pfmea)
                        <a href="{{ route('pfmea.show', $controlPlan->pfmea) }}" class="text-purple-400 hover:underline">
                            {{ $controlPlan->pfmea->title }}
                        </a>
                    @else
                        <span class="text-slate-500 italic">None Linked</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Upstream Process Flow</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    @if($controlPlan->processFlow)
                        <a href="{{ route('process-flows.show', $controlPlan->processFlow) }}" class="text-sky-400 hover:underline">
                            {{ $controlPlan->processFlow->title }}
                        </a>
                    @else
                        <span class="text-slate-500 italic">None Linked</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Type / Phase</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200 capitalize">{{ str_replace('_', ' ', $controlPlan->type ?? 'Production') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Revision</dt>
                <dd class="mt-1 text-sm font-semibold font-mono text-slate-900 dark:text-slate-100">{{ $controlPlan->revision }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Document Status</dt>
                <dd class="mt-1 text-sm">
                    <x-badge :type="is_object($controlPlan->status) ? $controlPlan->status->badgeType() : 'info'">
                        {{ is_object($controlPlan->status) ? $controlPlan->status->label() : ucfirst($controlPlan->status) }}
                    </x-badge>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Effective Date</dt>
                <dd class="mt-1 text-sm text-slate-700 dark:text-slate-300">{{ $controlPlan->effective_date ? $controlPlan->effective_date->format('Y-m-d') : 'Immediate' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Owner</dt>
                <dd class="mt-1 text-sm text-slate-700 dark:text-slate-300">{{ $controlPlan->owner->name ?? 'System' }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card header="Process Characteristics & Control Methods">
        <x-slot:action>
            <x-button variant="secondary" class="text-xs" x-data x-on:click="$dispatch('open-modal', 'add-item-modal')">
                + Add Item
            </x-button>
        </x-slot:action>

        <x-data-table :headers="['Operation', 'Characteristic', 'Specification / Tolerance', 'Evaluation Method', 'Sample Freq.', 'Control Method', 'Reaction Plan']">
            @php
                $rows = is_array($controlPlan->content) ? $controlPlan->content : json_decode($controlPlan->content ?? '[]', true);
            @endphp
            @forelse($rows as $row)
                <tr>
                    <td class="px-6 py-4 text-sm font-semibold text-emerald-600 dark:text-emerald-400">{{ $row['operation'] ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-900 dark:text-slate-100 font-medium">{{ $row['characteristic'] ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono">{{ $row['specification'] ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">{{ $row['method'] ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">{{ $row['frequency'] ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono">{{ $row['control_method'] ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-amber-300 text-xs max-w-xs">{{ $row['reaction_plan'] ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                        No control plan items configured yet. Click <strong>+ Add Control Item</strong> to configure operation inspection controls.
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-card>

    {{-- Linked Downstream Work Instructions --}}
    <x-card header="Linked Downstream Work Instructions">
        <x-data-table :headers="['Title', 'Revision', 'Status', 'Shopfloor Lock', 'Action']">
            @forelse($controlPlan->workInstructions as $wi)
                <tr>
                    <td class="px-6 py-4 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $wi->title }}</td>
                    <td class="px-6 py-4 text-sm font-mono text-slate-700 dark:text-slate-300">Rev {{ $wi->revision }}</td>
                    <td class="px-6 py-4 text-sm">
                        <x-badge :type="is_object($wi->status) ? $wi->status->badgeType() : 'info'">
                            {{ is_object($wi->status) ? $wi->status->label() : ucfirst($wi->status) }}
                        </x-badge>
                    </td>
                    <td class="px-6 py-4 text-sm">
                        @if($wi->locked)
                            <x-badge type="danger">Locked (Shopfloor)</x-badge>
                        @else
                            <x-badge type="success">Unlocked</x-badge>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm">
                        <a href="{{ route('work-instructions.show', $wi) }}" class="text-blue-600 dark:text-blue-400 hover:underline">View Instruction</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-6 py-6 text-center text-slate-500 dark:text-slate-400 text-sm">
                        No work instructions linked to this control plan yet.
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-card>

    <x-linked-characteristics-card entityType="ControlPlan" :entityId="$controlPlan->id" />
</div>

<!-- Add Control Item Modal -->
<x-modal name="add-item-modal" title="Add Control Plan Line Item">
    <form action="{{ route('control-plans.items.store', $controlPlan) }}" method="POST" class="p-6 space-y-4">
        @csrf
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="operation" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Operation Step *</label>
                <x-input id="operation" name="operation" required placeholder="e.g. Op 010 Stamping" class="w-full" />
            </div>
            <div>
                <label for="characteristic" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Characteristic (KPC/KCC) *</label>
                <x-input id="characteristic" name="characteristic" required placeholder="e.g. Bore Diameter / Surface Finish" class="w-full" />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="specification" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Specification / Tolerance</label>
                <x-input id="specification" name="specification" placeholder="e.g. 50.00 ± 0.05 mm" class="w-full" />
            </div>
            <div>
                <label for="method" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Evaluation / Measurement Gage</label>
                <x-input id="method" name="method" placeholder="e.g. Air Plug Gage / Optical CMM" class="w-full" />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="frequency" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Sample Size & Frequency</label>
                <x-input id="frequency" name="frequency" placeholder="e.g. 5 parts every 2 hours" class="w-full" />
            </div>
            <div>
                <label for="control_method" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Control Method</label>
                <x-input id="control_method" name="control_method" placeholder="e.g. X-bar & R Chart / Poka-Yoke Sensor" class="w-full" />
            </div>
        </div>

        <div>
            <label for="reaction_plan" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Reaction Plan (Out of Spec Action)</label>
            <textarea id="reaction_plan" name="reaction_plan" rows="2" placeholder="e.g. Quarantine lot, notify Quality Lead, adjust machine offset." class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500"></textarea>
        </div>

        <div class="pt-4 flex justify-end space-x-3 border-t border-slate-200 dark:border-slate-700">
            <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'add-item-modal')">Cancel</x-button>
            <x-button type="submit" variant="primary">Save Control Item</x-button>
        </div>
    </form>
</x-modal>
@endsection

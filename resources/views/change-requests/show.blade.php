@extends('layouts.app')

@section('title', 'Change Request Details')

@section('content')
<x-page-header title="{{ $changeRequest->cr_number ?? 'CR-' . $changeRequest->id }}: {{ $changeRequest->title }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Change Requests' => route('change-requests.index'), 'Logbook' => route('change-requests.logbook'), $changeRequest->cr_number ?? 'CR-' . $changeRequest->id => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <div class="flex space-x-2">
            <a href="{{ route('change-requests.logbook') }}">
                <x-button variant="secondary">Logbook Matrix</x-button>
            </a>
            <a href="{{ route('change-requests.edit', $changeRequest) }}">
                <x-button variant="secondary">Edit</x-button>
            </a>
            @php $crStatus = is_object($changeRequest->status) ? $changeRequest->status->value : ($changeRequest->status ?? ''); @endphp
            @if($crStatus === 'approved')
                <x-button variant="primary" x-data x-on:click="$dispatch('open-modal', 'resolve-modal')">Resolve Change Request</x-button>
            @endif
        </div>
    </x-slot:actions>
</x-page-header>

<div class="space-y-6">
    <!-- Overview & Classification Card -->
    <x-card header="Engineering Change Request Details">
        <dl class="grid grid-cols-1 md:grid-cols-6 gap-6">
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase">CR Number</dt>
                <dd class="mt-1 text-sm font-bold font-mono text-cyan-400">
                    {{ $changeRequest->cr_number ?? 'CR-' . $changeRequest->id }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase">Target Record</dt>
                <dd class="mt-1 text-sm font-semibold">
                    @php
                        $entityType = class_basename($changeRequest->affected_entity_type ?? $changeRequest->entity_type ?? 'Entity');
                    @endphp
                    @if($changeRequest->affected)
                        @if($entityType === 'Part')
                            <a href="{{ route('parts.show', $changeRequest->affected) }}" class="text-blue-600 dark:text-blue-400 hover:underline font-mono">
                                Part: {{ $changeRequest->affected->part_number }}
                            </a>
                        @elseif($entityType === 'Drawing')
                            <a href="{{ route('drawings.show', $changeRequest->affected) }}" class="text-blue-600 dark:text-blue-400 hover:underline font-mono">
                                Drawing: {{ $changeRequest->affected->drawing_number }}
                            </a>
                        @else
                            <span class="text-slate-800 dark:text-slate-200 font-mono">{{ $entityType }} #{{ $changeRequest->affected_entity_id }}</span>
                        @endif
                    @else
                        <span class="text-slate-500 dark:text-slate-400 italic">General Change</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase">4M Category</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300">
                        {{ $changeRequest->category_4m_label }}
                    </span>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase">OEM Customer</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">
                    {{ $changeRequest->customer->name ?? 'General' }}
                    @if($changeRequest->customer_eo_number)
                        <span class="block text-xs font-mono text-cyan-400 font-bold mt-0.5">{{ $changeRequest->customer_eo_number }}</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase">Change Nature</dt>
                <dd class="mt-1 text-sm font-semibold">
                    @if($changeRequest->change_nature === 'temporary')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-500/10 border border-amber-500/30 text-amber-600 dark:text-amber-400">
                            Temporary Deviation
                        </span>
                        @if($changeRequest->temp_lot_quantity)
                            <span class="block text-[11px] font-mono text-amber-300 mt-1">{{ $changeRequest->temp_lot_quantity }}</span>
                        @endif
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-500/10 border border-emerald-500/30 text-emerald-600 dark:text-emerald-400">
                            Permanent ECN
                        </span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase">Status</dt>
                <dd class="mt-1 text-sm">
                    <x-badge :type="is_object($changeRequest->status) ? $changeRequest->status->badgeType() : 'info'">
                        {{ is_object($changeRequest->status) ? $changeRequest->status->label() : ucfirst($changeRequest->status ?? 'Draft') }}
                    </x-badge>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase">Effective Date</dt>
                <dd class="mt-1 text-sm text-slate-800 dark:text-slate-200 font-mono">
                    {{ $changeRequest->effective_date ? $changeRequest->effective_date->format('Y-m-d') : 'Pending Release' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase">Shopfloor Training</dt>
                <dd class="mt-1 text-sm text-slate-800 dark:text-slate-200 font-mono">
                    {{ $changeRequest->training_date ? $changeRequest->training_date->format('Y-m-d') : 'Not Scheduled' }}
                </dd>
            </div>
        </dl>

        <!-- Side-by-Side 4M Delta (Before vs. After) -->
        @if($changeRequest->before_condition || $changeRequest->after_condition)
            <div class="mt-6 pt-4 border-t border-slate-200 dark:border-slate-800">
                <h4 class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-3">4M Specification Delta</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-3.5 rounded-xl bg-rose-500/5 border border-rose-500/20">
                        <span class="text-xs font-bold text-rose-600 dark:text-rose-400 block mb-1 uppercase tracking-wider">Before Condition (Old Condition / Spec)</span>
                        <p class="text-xs text-slate-800 dark:text-slate-200 whitespace-pre-line font-mono">{{ $changeRequest->before_condition ?: 'No previous baseline condition specified.' }}</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-emerald-500/5 border border-emerald-500/20">
                        <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 block mb-1 uppercase tracking-wider">After Condition (New Condition / Spec)</span>
                        <p class="text-xs text-slate-800 dark:text-slate-200 whitespace-pre-line font-mono">{{ $changeRequest->after_condition ?: 'No new condition specified.' }}</p>
                    </div>
                </div>
            </div>
        @endif

        <div class="mt-6 border-t border-slate-200 dark:border-slate-700 pt-4">
            <h4 class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Description & Reason</h4>
            <p class="text-sm text-slate-800 dark:text-slate-200 whitespace-pre-line">{{ $changeRequest->description }}</p>
        </div>

        @if($changeRequest->resolution)
            <div class="mt-6 border-t border-slate-200 dark:border-slate-700 pt-4 bg-emerald-950/20 p-4 rounded-lg">
                <h4 class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider mb-1">Resolution Summary</h4>
                <p class="text-sm text-emerald-200 whitespace-pre-line">{{ $changeRequest->resolution }}</p>
            </div>
        @endif
    </x-card>

    <!-- Persisted Downstream Impact Ledger Card -->
    <x-card header="Downstream Impact Analysis & Ledger (APQP Flowdown)">
        <x-data-table :headers="['Impacted Module', 'Entity ID / Name', 'Impact Description', 'Status']">
            @forelse($changeRequest->impacts as $impact)
                <tr class="hover:bg-slate-700/30 transition-colors">
                    <td class="px-6 py-4 text-sm font-semibold text-blue-600 dark:text-blue-400">
                        {{ $impact->entity_type }}
                    </td>
                    <td class="px-6 py-4 text-sm font-mono text-slate-800 dark:text-slate-200">
                        #{{ $impact->entity_id }}
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                        {{ $impact->impact_description }}
                    </td>
                    <td class="px-6 py-4 text-sm">
                        @php $impactStatus = is_object($impact->status) ? $impact->status->value : ($impact->status ?? ''); @endphp
                        @if($impactStatus === 'resolved')
                            <x-badge type="success">Resolved</x-badge>
                        @else
                            <x-badge type="warning">Pending Review</x-badge>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                        No downstream entity impacts recorded for this change request.
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-card>

    <!-- Formal Approval Workflow Card -->
    <x-card header="Approval Workflow Status">
        @forelse($changeRequest->approvals as $approval)
            <div class="p-4 bg-white dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700/60 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center space-x-2">
                        <span class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $approval->title }}</span>
                        @php $approvalItemStatus = is_object($approval->status) ? $approval->status->value : ($approval->status ?? ''); @endphp
                        @if($approvalItemStatus === 'approved')
                            <x-badge type="success">Approved</x-badge>
                        @elseif($approvalItemStatus === 'rejected')
                            <x-badge type="danger">Rejected</x-badge>
                        @else
                            <x-badge type="warning">Pending Review</x-badge>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Assigned Approver: <span class="text-slate-800 dark:text-slate-200 font-medium">{{ $approval->assignedTo->name ?? 'System Admin' }}</span>
                    </p>
                </div>

                @if($approvalItemStatus === 'pending' && (auth()->id() === $approval->assigned_to || auth()->user()->hasRole('admin')))
                    <div class="flex space-x-2" x-data>
                        <x-button variant="primary" x-on:click="$dispatch('open-modal', 'approve-modal-{{ $approval->id }}')">
                            Approve
                        </x-button>
                        <x-button variant="danger" x-on:click="$dispatch('open-modal', 'reject-modal-{{ $approval->id }}')">
                            Reject
                        </x-button>
                    </div>
                @endif
            </div>
        @empty
            <div class="p-4 bg-white dark:bg-slate-800/40 rounded-xl border border-slate-200 dark:border-slate-700/40 text-center">
                <p class="text-sm text-slate-500 dark:text-slate-400">No formal approval steps initiated for this Change Request.</p>
            </div>
        @endforelse
    </x-card>
</div>

<!-- Modal Dialogs -->
@foreach($changeRequest->approvals as $approval)
    @if($approval->status === 'pending' || (is_object($approval->status) && $approval->status->value === 'pending'))
        <!-- Approve Modal -->
        <x-modal name="approve-modal-{{ $approval->id }}" title="Approve Change Request">
            <form action="{{ route('approvals.approve', $approval) }}" method="POST" class="p-6 space-y-4">
                @csrf
                <x-textarea id="comments-{{ $approval->id }}" name="comments" label="Approval Comments / Recommendations" rows="3" placeholder="Optional comments..."></x-textarea>
                <div class="flex justify-end space-x-3 pt-2">
                    <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'approve-modal-{{ $approval->id }}')">Cancel</x-button>
                    <x-button type="submit" variant="primary">Confirm Approval</x-button>
                </div>
            </form>
        </x-modal>

        <!-- Reject Modal -->
        <x-modal name="reject-modal-{{ $approval->id }}" title="Reject Change Request">
            <form action="{{ route('approvals.reject', $approval) }}" method="POST" class="p-6 space-y-4">
                @csrf
                <x-textarea id="reject-comments-{{ $approval->id }}" name="comments" label="Rejection Reason" rows="3" required placeholder="State reason for rejecting..."></x-textarea>
                <div class="flex justify-end space-x-3 pt-2">
                    <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'reject-modal-{{ $approval->id }}')">Cancel</x-button>
                    <x-button type="submit" variant="danger">Confirm Rejection</x-button>
                </div>
            </form>
        </x-modal>
    @endif
@endforeach

<x-modal name="resolve-modal" title="Resolve Change Request">
    <form action="{{ route('change-requests.resolve', $changeRequest) }}" method="POST" class="p-6 space-y-4">
        @csrf
        <x-textarea id="resolution" name="resolution" label="Resolution Summary & Decisions" rows="4" required></x-textarea>

        <div class="flex justify-end space-x-3 pt-4">
            <x-button type="button" variant="secondary" x-data x-on:click="$dispatch('close-modal', 'resolve-modal')">Cancel</x-button>
            <x-button type="submit" variant="primary">Submit Resolution</x-button>
        </div>
    </form>
</x-modal>
@endsection

@extends('layouts.app')

@section('title', 'Change Request Details')

@section('content')
<x-page-header title="Change Request: {{ $changeRequest->title }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Change Requests' => route('change-requests.index'), $changeRequest->title => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <div class="flex space-x-2">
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
    <x-card header="Request Details">
        <dl class="grid grid-cols-1 md:grid-cols-5 gap-6">
            <div>
                <dt class="text-sm font-medium text-slate-400">Target Record</dt>
                <dd class="mt-1 text-sm font-semibold">
                    @php
                        $entityType = class_basename($changeRequest->affected_entity_type ?? $changeRequest->entity_type ?? 'Entity');
                    @endphp
                    @if($changeRequest->affected)
                        @if($entityType === 'Part')
                            <a href="{{ route('parts.show', $changeRequest->affected) }}" class="text-blue-400 hover:underline">
                                Part: {{ $changeRequest->affected->part_number }}
                            </a>
                        @elseif($entityType === 'Drawing')
                            <a href="{{ route('drawings.show', $changeRequest->affected) }}" class="text-blue-400 hover:underline">
                                Drawing: {{ $changeRequest->affected->drawing_number }}
                            </a>
                        @else
                            <span class="text-slate-200">{{ $entityType }} #{{ $changeRequest->affected_entity_id }}</span>
                        @endif
                    @else
                        <span class="text-slate-400 italic">General System Change</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Status</dt>
                <dd class="mt-1 text-sm">
                            <x-badge :type="is_object($changeRequest->status) ? $changeRequest->status->badgeType() : 'info'">
                        {{ is_object($changeRequest->status) ? $changeRequest->status->label() : ucfirst($changeRequest->status ?? 'Draft') }}
                    </x-badge>
                </dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Priority</dt>
                <dd class="mt-1 text-sm font-semibold capitalize text-slate-200">{{ $changeRequest->priority }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Requester</dt>
                <dd class="mt-1 text-sm text-slate-300">{{ $changeRequest->initiator?->name ?? ($changeRequest->user?->name ?? 'System') }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Submitted At</dt>
                <dd class="mt-1 text-sm text-slate-400">{{ $changeRequest->created_at ? $changeRequest->created_at->format('Y-m-d H:i') : 'N/A' }}</dd>
            </div>
        </dl>

        <div class="mt-6 border-t border-slate-700 pt-4">
            <h4 class="text-sm font-medium text-slate-400 mb-2">Description</h4>
            <p class="text-sm text-slate-200 whitespace-pre-line">{{ $changeRequest->description }}</p>
        </div>

        @if($changeRequest->resolution)
            <div class="mt-6 border-t border-slate-700 pt-4 bg-emerald-950/20 p-4 rounded-lg">
                <h4 class="text-sm font-medium text-emerald-400 mb-2">Resolution Summary</h4>
                <p class="text-sm text-emerald-200 whitespace-pre-line">{{ $changeRequest->resolution }}</p>
            </div>
        @endif
    </x-card>

    <!-- Persisted Downstream Impact Ledger Card -->
    <x-card header="Downstream Impact Analysis & Ledger">
        <x-data-table :headers="['Impacted Module', 'Entity ID / Name', 'Impact Description', 'Status']">
            @forelse($changeRequest->impacts as $impact)
                <tr class="hover:bg-slate-700/30 transition-colors">
                    <td class="px-6 py-4 text-sm font-semibold text-blue-400">
                        {{ $impact->entity_type }}
                    </td>
                    <td class="px-6 py-4 text-sm font-mono text-slate-200">
                        #{{ $impact->entity_id }}
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-300">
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
                    <td colspan="4" class="px-6 py-8 text-center text-slate-400">
                        No downstream entity impacts recorded for this change request.
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-card>

    <!-- Formal Approval Workflow Card -->
    <x-card header="Approval Workflow Status">
        @forelse($changeRequest->approvals as $approval)
            <div class="p-4 bg-slate-800/60 rounded-xl border border-slate-700/60 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center space-x-2">
                        <span class="text-sm font-semibold text-slate-100">{{ $approval->title }}</span>
                        @php $approvalItemStatus = is_object($approval->status) ? $approval->status->value : ($approval->status ?? ''); @endphp
                        @if($approvalItemStatus === 'approved')
                            <x-badge type="success">Approved</x-badge>
                        @elseif($approvalItemStatus === 'rejected')
                            <x-badge type="danger">Rejected</x-badge>
                        @else
                            <x-badge type="warning">Pending Review</x-badge>
                        @endif
                    </div>
                    <p class="text-xs text-slate-400">
                        Assigned Approver: <span class="text-slate-200 font-medium">{{ $approval->assignedTo->name ?? 'System Admin' }}</span>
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

                    <!-- Approve Modal -->
                    <x-modal name="approve-modal-{{ $approval->id }}" title="Approve Change Request">
                        <form action="{{ route('approvals.approve', $approval) }}" method="POST" class="p-6 space-y-4">
                            @csrf
                            <x-textarea id="comments" name="comments" label="Approval Comments / Recommendations" rows="3" placeholder="Optional comments..."></x-textarea>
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
                            <x-textarea id="comments" name="comments" label="Rejection Reason" rows="3" required placeholder="State reason for rejecting..."></x-textarea>
                            <div class="flex justify-end space-x-3 pt-2">
                                <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'reject-modal-{{ $approval->id }}')">Cancel</x-button>
                                <x-button type="submit" variant="danger">Confirm Rejection</x-button>
                            </div>
                        </form>
                    </x-modal>
                @endif
            </div>
        @empty
            <div class="p-4 bg-slate-800/40 rounded-xl border border-slate-700/40 text-center">
                <p class="text-sm text-slate-400">No formal approval steps initiated for this Change Request.</p>
            </div>
        @endforelse
    </x-card>

    <x-card header="Impact Analysis">
        @if(isset($impacts) && $impacts->count() > 0)
            <div class="space-y-3">
                @foreach($impacts as $impact)
                    <div class="p-3 bg-slate-800/80 rounded-xl border border-slate-700/60 flex justify-between items-center text-sm">
                        <span class="font-medium text-slate-200">{{ is_array($impact) ? ($impact['entity_type'] ?? 'Entity') : (is_object($impact) ? class_basename($impact) : 'Impact Item') }}</span>
                        <span class="text-slate-400">{{ is_array($impact) ? ($impact['details'] ?? '') : (is_object($impact) ? ($impact->reason ?? $impact->status ?? '') : (string)$impact) }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <div class="p-4 bg-slate-800/40 rounded-xl border border-slate-700/40 text-center">
                <p class="text-sm text-slate-400">No downstream quality impacts detected for this Change Request.</p>
            </div>
        @endif
    </x-card>
</div>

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

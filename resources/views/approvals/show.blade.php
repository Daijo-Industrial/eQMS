@extends('layouts.app')

@section('title', 'Review Approval Request')

@section('content')
<x-page-header title="{{ $approval->title ?? ('Approval #' . $approval->id) }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Approvals' => route('approvals.index'), 'Review Request' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <x-card header="Approval Request Details">
        <dl class="space-y-4">
            <div>
                <dt class="text-sm font-medium text-slate-400">Target Entity</dt>
                <dd class="mt-1 text-base font-semibold text-slate-100">
                    {{ class_basename($approval->approvable_type) }} #{{ $approval->approvable_id }}
                </dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Requested By</dt>
                <dd class="mt-1 text-sm text-slate-200">
                    {{ $approval->requestedBy?->name ?? 'System User' }} ({{ $approval->requestedBy?->email ?? 'N/A' }})
                </dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Assigned Approver</dt>
                <dd class="mt-1 text-sm text-slate-200">
                    {{ $approval->assignedTo?->name ?? 'Unassigned' }}
                </dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Status</dt>
                <dd class="mt-1">
                    @php $approvalStatus = is_object($approval->status) ? $approval->status->value : ($approval->status ?? ''); @endphp
                    @if($approvalStatus === 'approved')
                        <x-badge type="success">Approved</x-badge>
                    @elseif($approvalStatus === 'rejected')
                        <x-badge type="danger">Rejected</x-badge>
                    @else
                        <x-badge type="warning">Pending Review</x-badge>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Date Requested</dt>
                <dd class="mt-1 text-sm text-slate-300">
                    {{ $approval->created_at ? $approval->created_at->format('M d, Y H:i A') : 'N/A' }}
                </dd>
            </div>
        </dl>
    </x-card>

    <x-card header="Approval Decision">
        @if($approvalStatus === 'pending')
            <div class="space-y-6">
                <!-- Approve Form -->
                <form action="{{ route('approvals.approve', $approval) }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="approve_comments" class="block text-sm font-medium text-slate-300 mb-1">Approval Comments (Optional)</label>
                        <textarea id="approve_comments" name="comments" rows="3" class="w-full bg-slate-800 border border-slate-700 rounded-lg p-2.5 text-sm text-slate-100 focus:ring-2 focus:ring-blue-500" placeholder="Provide sign-off notes..."></textarea>
                    </div>
                    <x-button type="submit" variant="success" class="w-full">
                        <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        Approve Request
                    </x-button>
                </form>

                <div class="border-t border-slate-700/50 pt-4">
                    <!-- Reject Form -->
                    <form action="{{ route('approvals.reject', $approval) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label for="reject_comments" class="block text-sm font-medium text-slate-300 mb-1">Rejection Reason (Required)</label>
                            <textarea id="reject_comments" name="comments" rows="3" required class="w-full bg-slate-800 border border-slate-700 rounded-lg p-2.5 text-sm text-slate-100 focus:ring-2 focus:ring-rose-500" placeholder="Explain why this request is rejected..."></textarea>
                        </div>
                        <x-button type="submit" variant="danger" class="w-full">
                            <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            Reject Request
                        </x-button>
                    </form>
                </div>
            </div>
        @else
            <div class="p-4 bg-slate-800/50 rounded-lg border border-slate-700/50 text-center">
                <p class="text-sm text-slate-300 font-medium">This approval request has been <strong>{{ is_object($approval->status) ? $approval->status->label() : ucfirst($approval->status ?? '') }}</strong>.</p>
            </div>
        @endif
    </x-card>
</div>
@endsection

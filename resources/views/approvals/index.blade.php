@extends('layouts.app')

@section('title', 'Approvals')

@section('content')
<x-page-header title="Pending Approvals Queue">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Approvals' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<x-card>
    <x-data-table :headers="['Approval Title / Target', 'Module', 'Requested By', 'Status', 'Date Requested', 'Actions']">
        @forelse($approvals as $approval)
            <tr class="hover:bg-slate-700/30 transition-colors">
                <td class="px-6 py-4 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <a href="{{ route('approvals.show', $approval) }}" class="text-blue-600 dark:text-blue-400 hover:underline block">
                        {{ $approval->title ?? ('Approval #' . $approval->id) }}
                    </a>
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-mono block">
                        Target #{{ $approval->approvable_id }}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-blue-600 dark:text-blue-400 font-medium">
                    <x-badge type="info">{{ class_basename($approval->approvable_type ?? 'Entity') }}</x-badge>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-700 dark:text-slate-300">
                    {{ $approval->requestedBy?->name ?? ($approval->requester?->name ?? 'System User') }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    @php $approvalStatus = is_object($approval->status) ? $approval->status->value : ($approval->status ?? ''); @endphp
                    @if($approvalStatus === 'approved')
                        <x-badge type="success">Approved</x-badge>
                    @elseif($approvalStatus === 'rejected')
                        <x-badge type="danger">Rejected</x-badge>
                    @else
                        <x-badge type="warning">Pending Review</x-badge>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-slate-400">
                    {{ $approval->created_at ? $approval->created_at->format('M d, Y H:i') : 'N/A' }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <a href="{{ route('approvals.show', $approval) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-300 font-semibold inline-flex items-center">
                        Review Request
                        <svg class="w-4 h-4 ml-1" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                        </svg>
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                    <x-empty-state 
                        title="No Pending Approvals" 
                        message="You have no pending approval requests waiting for your review."
                    />
                </td>
            </tr>
        @endforelse
    </x-data-table>
</x-card>
@endsection

@extends('layouts.app')

@section('title', 'PFMEA: ' . $pfmea->title)

@section('content')
<x-page-header :title="'PFMEA: ' . $pfmea->title">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['PFMEA' => route('pfmea.index'), $pfmea->title => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        @php $pfmeaStatusVal = $pfmea->status instanceof \BackedEnum ? $pfmea->status->value : (string) $pfmea->status; @endphp
        <div class="flex items-center space-x-2">
            @if(in_array($pfmeaStatusVal, ['draft', 'review_required'], true))
                <form action="{{ route('pfmea.request-approval', $pfmea) }}" method="POST" class="inline">
                    @csrf
                    <x-button variant="primary" type="submit" size="sm">Submit for Approval</x-button>
                </form>
            @elseif($pfmeaStatusVal === 'rejected')
                <form action="{{ route('pfmea.reopen', $pfmea) }}" method="POST" class="inline">
                    @csrf
                    <x-button variant="secondary" type="submit" size="sm">Re-Open as Draft</x-button>
                </form>
            @endif
            @if(!in_array($pfmeaStatusVal, ['active', 'approved', 'released'], true) || auth()->user()?->isAdmin())
                <a href="{{ route('pfmea.edit', $pfmea) }}">
                    <x-button variant="secondary" size="sm">Edit Details</x-button>
                </a>
            @endif
            <a href="{{ route('pfmea.revisions.create', $pfmea) }}">
                <x-button variant="secondary" size="sm">Add Revision</x-button>
            </a>
        </div>
    </x-slot:actions>
</x-page-header>

{{-- APQP Pipeline Traceability Navigation --}}
<x-apqp-pipeline :part="$pfmea->part" currentStage="pfmea" />

{{-- Approval Rejection Warning Banner --}}
<x-rejection-banner :approvable="$pfmea" />

{{-- Golden Thread Change Review Warning Banner --}}
<x-review-warning-banner :entity="$pfmea" entityType="Pfmea" label="PFMEA" />

<div class="space-y-6">
    <x-card header="PFMEA Information">
        <dl class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Part Number</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <a href="{{ route('parts.show', $pfmea->part) }}" class="text-blue-600 dark:text-blue-400 hover:underline">
                        {{ $pfmea->part->part_number ?? 'N/A' }}
                    </a>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Upstream DFMEA</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    @if($pfmea->dfmea)
                        <a href="{{ route('dfmea.show', $pfmea->dfmea) }}" class="text-indigo-400 hover:underline">
                            {{ $pfmea->dfmea->title }}
                        </a>
                    @else
                        <span class="text-slate-500 italic">None Linked</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Document Status</dt>
                <dd class="mt-1 text-sm">
                    <x-badge :type="is_object($pfmea->status) ? $pfmea->status->badgeType() : 'info'">
                        {{ is_object($pfmea->status) ? $pfmea->status->label() : ucfirst($pfmea->status) }}
                    </x-badge>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Owner / Engineer</dt>
                <dd class="mt-1 text-sm text-slate-700 dark:text-slate-300">{{ $pfmea->owner->name ?? 'System' }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card header="Process Failure Modes & RPN Scores">
        <x-data-table :headers="['Rev', 'Process Step', 'Failure Mode / Cause', 'Severity', 'Occur.', 'Detect.', 'RPN', 'Recommended Actions', 'Status']">
            @forelse($pfmea->revisions as $rev)
                @php
                    $rpn = $rev->rpn ?? (($rev->severity ?? 1) * ($rev->occurrence ?? 1) * ($rev->detection ?? 1));
                    $rpnColor = $rpn > 100 ? 'text-rose-600 dark:text-rose-400 font-bold' : ($rpn > 50 ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'text-emerald-600 dark:text-emerald-400');
                    $content = is_array($rev->content) ? $rev->content : json_decode($rev->content ?? '{}', true);
                @endphp
                <tr>
                    <td class="px-6 py-4 text-sm font-mono font-bold text-slate-900 dark:text-slate-100">{{ $rev->revision }}</td>
                    <td class="px-6 py-4 text-sm font-semibold text-purple-400">{{ $rev->process_step ?: 'General Operation' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                        <div class="font-medium text-slate-800 dark:text-slate-200">{{ $content['failure_mode'] ?? 'Process Variation' }}</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $content['cause'] ?? '' }}</div>
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono text-center">{{ $rev->severity ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono text-center">{{ $rev->occurrence ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono text-center">{{ $rev->detection ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm font-mono text-center {{ $rpnColor }}">
                        {{ $rpn }}
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 max-w-xs">{{ $rev->recommended_actions ?: 'None recorded.' }}</td>
                    <td class="px-6 py-4 text-sm">
                        <x-badge :type="$rev->approval_state === 'approved' ? 'success' : 'warning'">
                            {{ ucfirst($rev->approval_state ?? $rev->status) }}
                        </x-badge>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                        No revisions recorded for this PFMEA yet.
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-card>

    <x-linked-characteristics-card entityType="Pfmea" :entityId="$pfmea->id" />
</div>
@endsection

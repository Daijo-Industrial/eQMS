@extends('layouts.app')

@section('title', 'DFMEA: ' . $dfmea->title)

@section('content')
<x-page-header :title="'DFMEA: ' . $dfmea->title">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['DFMEA' => route('dfmea.index'), $dfmea->title => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <div class="flex space-x-2">
            @php $statusVal = is_object($dfmea->status) ? $dfmea->status->value : (string) $dfmea->status; @endphp
            @if(in_array($statusVal, ['draft', 'review_required', 'rejected']) && $dfmea->revisions->count() > 0)
                <form action="{{ route('dfmea.request-approval', $dfmea) }}" method="POST">
                    @csrf
                    <x-button variant="success" type="submit">Submit for Approval</x-button>
                </form>
            @endif
            <a href="{{ route('dfmea.edit', $dfmea) }}">
                <x-button variant="secondary">Edit Details</x-button>
            </a>
            <a href="{{ route('dfmea.revisions.create', $dfmea) }}">
                <x-button variant="primary">Add Revision</x-button>
            </a>
        </div>
    </x-slot:actions>
</x-page-header>

{{-- APQP Pipeline Traceability Navigation --}}
<x-apqp-pipeline :part="$dfmea->part" currentStage="dfmea" />

{{-- Approval Rejection Warning Banner --}}
<x-rejection-banner :approvable="$dfmea" />

<div class="space-y-6">
    <x-card header="DFMEA Overview">
        <dl class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Part Number</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <a href="{{ route('parts.show', $dfmea->part) }}" class="text-blue-600 dark:text-blue-400 hover:underline">
                        {{ $dfmea->part->part_number ?? 'N/A' }}
                    </a>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Linked Drawing</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    @if($dfmea->drawing)
                        <a href="{{ route('drawings.show', $dfmea->drawing) }}" class="text-cyan-400 hover:underline font-mono">
                            {{ $dfmea->drawing->drawing_number }}
                        </a>
                    @else
                        <span class="text-slate-500 italic">None Linked</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Document Status</dt>
                <dd class="mt-1 text-sm">
                    <x-badge :type="is_object($dfmea->status) ? $dfmea->status->badgeType() : 'info'">
                        {{ is_object($dfmea->status) ? $dfmea->status->label() : ucfirst($dfmea->status) }}
                    </x-badge>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Author / Owner</dt>
                <dd class="mt-1 text-sm text-slate-700 dark:text-slate-300">{{ $dfmea->owner->name ?? 'System' }}</dd>
            </div>
        </dl>

        @if($dfmea->description)
            <div class="mt-6 border-t border-slate-200 dark:border-slate-700/50 pt-4">
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Description</dt>
                <dd class="text-sm text-slate-800 dark:text-slate-200">{{ $dfmea->description }}</dd>
            </div>
        @endif
    </x-card>

    <x-card header="Revision History & RPN Risk Scores">
        <x-data-table :headers="['Rev', 'Failure Mode / Cause', 'Severity', 'Occur.', 'Detect.', 'RPN', 'Recommended Actions', 'Status']">
            @forelse($dfmea->revisions as $rev)
                @php
                    $rpn = $rev->rpn ?? (($rev->severity ?? 1) * ($rev->occurrence ?? 1) * ($rev->detection ?? 1));
                    $rpnColor = $rpn > 100 ? 'text-rose-600 dark:text-rose-400 font-bold' : ($rpn > 50 ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'text-emerald-600 dark:text-emerald-400');
                    $content = is_array($rev->content) ? $rev->content : json_decode($rev->content ?? '{}', true);
                @endphp
                <tr>
                    <td class="px-6 py-4 text-sm font-mono font-bold text-slate-900 dark:text-slate-100">{{ $rev->revision }}</td>
                    <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                        <div class="font-medium text-slate-800 dark:text-slate-200">{{ $content['failure_mode'] ?? 'General Risk Analysis' }}</div>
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
                    <td colspan="8" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                        No revisions have been created for this DFMEA yet.
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-card>
</div>
@endsection

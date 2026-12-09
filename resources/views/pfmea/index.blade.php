@extends('layouts.app')

@section('title', 'PFMEA')

@section('content')
<x-page-header title="Process Failure Mode and Effects Analysis (PFMEA)">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['PFMEA' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('pfmea.create') }}">
            <x-button variant="primary">New PFMEA</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<x-card>
    <x-data-table :headers="['PFMEA Code / Title', 'Associated Part', 'Revision', 'RPN Max', 'Status', 'Actions']">
        @forelse($pfmeas as $pfmea)
            @php
                $latestRev = $pfmea->revisions?->last();
                $maxRpn = $pfmea->revisions?->max('rpn');
                $rpnColor = $maxRpn > 100 ? 'text-rose-600 dark:text-rose-400 font-bold' : ($maxRpn > 50 ? 'text-amber-600 dark:text-amber-400 font-semibold' : ($maxRpn > 0 ? 'text-emerald-600 dark:text-emerald-400 font-medium' : 'text-slate-500 font-normal'));
            @endphp
            <tr class="hover:bg-slate-700/30 transition-colors">
                <td class="px-6 py-4 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <a href="{{ route('pfmea.show', $pfmea) }}" class="text-blue-600 dark:text-blue-400 hover:underline block">
                        {{ $pfmea->document_number ?? ('PFMEA-' . str_pad($pfmea->id, 4, '0', STR_PAD_LEFT)) }}
                    </a>
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-normal truncate block max-w-xs" title="{{ $pfmea->title ?? '' }}">
                        {{ $pfmea->title ?? 'Process Risk Analysis' }}
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                    @if($pfmea->part)
                        <a href="{{ route('parts.show', $pfmea->part) }}" class="text-slate-800 dark:text-slate-200 hover:text-blue-400 font-medium">
                            {{ $pfmea->part->part_number }}
                        </a>
                        <span class="text-xs text-slate-500 block truncate max-w-xs">{{ $pfmea->part->name }}</span>
                    @else
                        <span class="text-slate-500 italic">No Part</span>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono">
                    {{ $latestRev ? $latestRev->revision : 'A.1' }}
                </td>
                <td class="px-6 py-4 text-sm font-mono {{ $rpnColor }}">
                    {{ $maxRpn ? $maxRpn : '—' }}
                </td>
                <td class="px-6 py-4 text-sm">
                    @php $pfmeaStatus = is_object($pfmea->status) ? $pfmea->status->value : ($pfmea->status ?? ''); @endphp
                    @if($pfmeaStatus === 'active' || $pfmeaStatus === 'approved')
                        <x-badge type="success">Approved</x-badge>
                    @elseif($pfmeaStatus === 'review_required')
                        <x-badge type="warning">Review Required</x-badge>
                    @else
                        <x-badge type="info">{{ is_object($pfmea->status) ? $pfmea->status->label() : ucfirst($pfmea->status ?? 'Draft') }}</x-badge>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm font-medium">
                    <a href="{{ route('pfmea.show', $pfmea) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-300 font-semibold">
                        View PFMEA
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                    <x-empty-state 
                        title="No PFMEAs Created" 
                        message="Create a Process FMEA to analyze manufacturing risks."
                    />
                </td>
            </tr>
        @endforelse
    </x-data-table>

    @if(isset($pfmeas) && method_exists($pfmeas, 'hasPages') && $pfmeas->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-700/50">
            {{ $pfmeas->links() }}
        </div>
    @endif
</x-card>
@endsection

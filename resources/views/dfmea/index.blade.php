@extends('layouts.app')

@section('title', 'DFMEA')

@section('content')
<x-page-header title="Design Failure Mode and Effects Analysis (DFMEA)">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['DFMEA' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('dfmea.create') }}">
            <x-button variant="primary">New DFMEA</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<x-card>
    <x-data-table :headers="['DFMEA Code / Title', 'Associated Part', 'Revision', 'RPN Max', 'Status', 'Actions']">
        @forelse($dfmeas as $dfmea)
            @php
                $latestRev = $dfmea->revisions?->last();
                $maxRpn = $dfmea->revisions?->max('rpn');
                $rpnColor = $maxRpn > 100 ? 'text-rose-600 dark:text-rose-400 font-bold' : ($maxRpn > 50 ? 'text-amber-600 dark:text-amber-400 font-semibold' : ($maxRpn > 0 ? 'text-emerald-600 dark:text-emerald-400 font-medium' : 'text-slate-500 font-normal'));
            @endphp
            <tr class="hover:bg-slate-700/30 transition-colors">
                <td class="px-6 py-4 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <a href="{{ route('dfmea.show', $dfmea) }}" class="text-blue-600 dark:text-blue-400 hover:underline block">
                        {{ $dfmea->document_number ?? ('DFMEA-' . str_pad($dfmea->id, 4, '0', STR_PAD_LEFT)) }}
                    </a>
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-normal truncate block max-w-xs" title="{{ $dfmea->title ?? '' }}">
                        {{ $dfmea->title ?? 'Design Risk Analysis' }}
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                    @if($dfmea->part)
                        <a href="{{ route('parts.show', $dfmea->part) }}" class="text-slate-800 dark:text-slate-200 hover:text-blue-400 font-medium">
                            {{ $dfmea->part->part_number }}
                        </a>
                        <span class="text-xs text-slate-500 block truncate max-w-xs">{{ $dfmea->part->name }}</span>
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
                    @php $dfmeaStatus = is_object($dfmea->status) ? $dfmea->status->value : ($dfmea->status ?? ''); @endphp
                    @if($dfmeaStatus === 'active' || $dfmeaStatus === 'approved')
                        <x-badge type="success">Approved</x-badge>
                    @elseif($dfmeaStatus === 'review_required')
                        <x-badge type="warning">Review Required</x-badge>
                    @else
                        <x-badge type="info">{{ is_object($dfmea->status) ? $dfmea->status->label() : ucfirst($dfmea->status ?? 'Draft') }}</x-badge>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm font-medium">
                    <a href="{{ route('dfmea.show', $dfmea) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-300 font-semibold">
                        View DFMEA
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                    <x-empty-state 
                        title="No DFMEAs Created" 
                        message="Create a Design FMEA to identify potential product failure modes."
                    />
                </td>
            </tr>
        @endforelse
    </x-data-table>

    @if(isset($dfmeas) && method_exists($dfmeas, 'hasPages') && $dfmeas->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-700/50">
            {{ $dfmeas->links() }}
        </div>
    @endif
</x-card>
@endsection

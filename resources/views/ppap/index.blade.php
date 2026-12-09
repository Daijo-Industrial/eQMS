@extends('layouts.app')

@section('title', 'Part Quality Vaults & Audit Gaps')

@section('content')
<x-page-header title="Part Quality Vaults & Audit Gap Maintenance">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Part Quality Vaults' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('parts.create') }}">
            <x-button variant="secondary" class="text-xs">+ New Part</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<div class="space-y-6">
    <!-- Audit Readiness Summary Metric Cards (KISS Minimal) -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <x-card class="p-4">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Active Parts</div>
            <div class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ $totalPartsCount }}</div>
        </x-card>
        <x-card class="p-4 border-l-4 border-l-rose-500">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Parts With Missing Gaps</div>
            <div class="mt-1 text-2xl font-bold text-rose-600 dark:text-rose-400">{{ $partsWithGapsCount }}</div>
        </x-card>
        <x-card class="p-4 border-l-4 border-l-emerald-500">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">100% Audit Ready Parts</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $fullyReadyPartsCount }}</div>
        </x-card>
        <x-card class="p-4">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Average Audit Readiness</div>
            <div class="mt-1 text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $avgReadiness }}%</div>
        </x-card>
    </div>

    <!-- Filter & Search Control Bar -->
    <x-card class="p-4">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4">
            <!-- Filter Pills -->
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('ppap.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ !$filter ? 'bg-blue-600 text-white' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-700' }}">
                    All Parts ({{ $totalPartsCount }})
                </a>
                <a href="{{ route('ppap.index', ['gap_filter' => 'missing']) }}" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ $filter === 'missing' ? 'bg-rose-600 text-white' : 'bg-white dark:bg-slate-800 text-rose-300 hover:bg-slate-700' }}">
                    Has Missing Document Gaps ({{ $partsWithGapsCount }})
                </a>
                <a href="{{ route('ppap.index', ['gap_filter' => 'ready']) }}" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ $filter === 'ready' ? 'bg-emerald-600 text-white' : 'bg-white dark:bg-slate-800 text-emerald-300 hover:bg-slate-700' }}">
                    100% Audit Ready ({{ $fullyReadyPartsCount }})
                </a>
            </div>

            <!-- Search Form -->
            <form action="{{ route('ppap.index') }}" method="GET" class="flex items-center gap-2">
                @if($filter)
                    <input type="hidden" name="gap_filter" value="{{ $filter }}" />
                @endif
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search part number or name..." class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-1.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500 w-full sm:w-64" />
                <x-button variant="secondary" type="submit" class="text-xs py-1.5">Search</x-button>
            </form>
        </div>
    </x-card>

    <!-- Part Quality Vault Data Table -->
    <x-card header="Part PPAP Audit Readiness Matrix">
        <x-data-table :headers="['Part Details', 'Supplier / Source', 'Audit Readiness Score', 'Document Gaps', 'Status', 'Action']">
            @forelse($filteredParts as $item)
                @php 
                    $part = $item['part'];
                    $readiness = $item['readiness'];
                    $package = $item['package'];
                @endphp
                <tr class="hover:bg-slate-700/30 transition-colors">
                    <td class="px-6 py-4 text-sm font-semibold text-slate-900 dark:text-slate-100">
                        <a href="{{ route('ppap.show', $package) }}" class="text-blue-600 dark:text-blue-400 hover:underline block">
                            {{ $part->part_number }}
                        </a>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-normal block truncate max-w-xs">{{ $part->name }}</span>
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                        {{ $part->supplier->name ?? 'Internal Manufacturing' }}
                    </td>
                    <td class="px-6 py-4 text-sm whitespace-nowrap">
                        <div class="flex items-center gap-3">
                            <div class="w-32 bg-slate-100 dark:bg-slate-700/60 rounded-full h-2">
                                <div class="bg-gradient-to-r {{ $readiness['percent'] === 100 ? 'from-emerald-500 to-emerald-400' : ($readiness['percent'] >= 50 ? 'from-blue-500 to-emerald-400' : 'from-rose-500 to-amber-400') }} h-2 rounded-full" style="width: {{ $readiness['percent'] }}%"></div>
                            </div>
                            <span class="text-xs font-mono font-semibold {{ $readiness['percent'] === 100 ? 'text-emerald-600 dark:text-emerald-400' : ($readiness['percent'] >= 50 ? 'text-blue-600 dark:text-blue-400' : 'text-rose-600 dark:text-rose-400') }}">
                                {{ $readiness['fulfilled'] }}/{{ $readiness['total'] }} ({{ $readiness['percent'] }}%)
                            </span>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-sm whitespace-nowrap">
                        @if($readiness['missing_gaps'] > 0)
                            <span class="px-2.5 py-1 rounded text-xs font-medium bg-rose-500/10 border border-rose-500/30 text-rose-600 dark:text-rose-400">
                                {{ $readiness['missing_gaps'] }} Missing Gaps
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded text-xs font-medium bg-emerald-500/10 border border-emerald-500/30 text-emerald-600 dark:text-emerald-400">
                                0 Gaps (Complete)
                            </span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm whitespace-nowrap">
                        @php 
                            $packageStatus = is_object($package?->status) ? $package->status->value : (string)($package?->status ?? 'draft'); 
                        @endphp
                        @if($packageStatus === 'approved')
                            <x-badge type="success">Approved</x-badge>
                        @elseif(in_array($packageStatus, ['submitted', 'under_review', 'review_required']))
                            <x-badge type="warning">In Review</x-badge>
                        @elseif($packageStatus === 'rejected')
                            <x-badge type="danger">Rejected</x-badge>
                        @else
                            <x-badge type="info">{{ ucfirst($packageStatus ?? 'Draft') }}</x-badge>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                        <a href="{{ route('ppap.show', $package) }}">
                            <x-button variant="secondary" class="text-xs py-1">
                                Manage Vault & Fill Gaps
                            </x-button>
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                        No parts found matching your quality vault criteria.
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-card>
</div>
@endsection

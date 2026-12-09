@extends('layouts.app')

@section('title', 'Parts & Revisions')

@section('content')
<div class="space-y-6">
    <x-page-header title="Parts & Revisions" description="Master product catalog, effective revisions, and APQP readiness">
        <x-slot:breadcrumbs>
            <x-breadcrumbs :links="['Parts' => null]" />
        </x-slot:breadcrumbs>
        <x-slot:actions>
            @if(auth()->user()?->isAdmin() && ($trashedCount ?? 0) > 0)
                <a href="{{ route('admin.parts.trash') }}">
                    <x-button variant="secondary">Trash ({{ $trashedCount }})</x-button>
                </a>
            @endif
            @if(auth()->user()?->hasAnyRole(['admin', 'engineering', 'quality_engineer']))
                <a href="{{ route('parts.create') }}">
                    <x-button variant="primary">New Part</x-button>
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <form method="GET" action="{{ route('parts.index') }}" class="flex flex-col sm:flex-row gap-3">
            <div class="flex-1">
                <x-input name="search" value="{{ request('search') }}" placeholder="Search by Part Number, Name, or Vehicle Model..." />
            </div>
            <x-button type="submit" variant="secondary">Search</x-button>
            @if(request('search'))
                <a href="{{ route('parts.index') }}"><x-button variant="secondary">Clear</x-button></a>
            @endif
        </form>
    </x-card>

    <x-data-table :headers="['Part Number', 'Name / Model', 'Effective Rev', 'Customer', 'Supplier', 'Status', 'Actions']">
        @forelse($parts as $part)
            @php
                $statusVal = $part->status instanceof \App\Enums\PartStatus ? $part->status->value : (string) $part->status;
                $badgeType = $part->status instanceof \App\Enums\PartStatus ? $part->status->badgeType() : 'default';
                $label = $part->status instanceof \App\Enums\PartStatus ? $part->status->label() : ucfirst($statusVal);
            @endphp
            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                <td class="px-5 py-3.5 font-mono font-semibold text-slate-900 dark:text-slate-100">
                    <a href="{{ route('parts.show', $part) }}" class="hover:text-blue-600 dark:hover:text-blue-400">{{ $part->part_number }}</a>
                </td>
                <td class="px-5 py-3.5">
                    <div class="font-medium text-slate-900 dark:text-slate-100">{{ $part->name }}</div>
                    @if($part->model)
                        <div class="text-xs text-slate-500">{{ $part->model }}</div>
                    @endif
                </td>
                <td class="px-5 py-3.5 font-mono text-xs">
                    <x-badge type="info">Rev {{ $part->revision }}</x-badge>
                </td>
                <td class="px-5 py-3.5 text-sm">{{ $part->customer?->name ?? '—' }}</td>
                <td class="px-5 py-3.5 text-sm">{{ $part->supplier?->name ?? '—' }}</td>
                <td class="px-5 py-3.5"><x-badge :type="$badgeType">{{ $label }}</x-badge></td>
                <td class="px-5 py-3.5 text-sm space-x-2 whitespace-nowrap">
                    <a href="{{ route('parts.show', $part) }}" class="text-blue-600 dark:text-blue-400 hover:underline font-medium">Open</a>
                    @if(auth()->user()?->hasAnyRole(['admin', 'engineering', 'quality_engineer']) && !in_array($statusVal, ['active', 'released', 'rejected']))
                        <a href="{{ route('parts.edit', $part) }}" class="text-slate-600 dark:text-slate-400 hover:underline">Edit</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-5 py-8 text-center text-sm text-slate-500">No parts found.</td>
            </tr>
        @endforelse
    </x-data-table>

    <div>{{ $parts->links() }}</div>
</div>
@endsection

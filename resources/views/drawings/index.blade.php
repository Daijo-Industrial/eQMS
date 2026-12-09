@extends('layouts.app')

@section('title', 'Engineering Drawings')

@section('content')
<x-page-header title="Engineering Drawings">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Drawings' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        @if(auth()->user()?->hasAnyRole(['admin', 'engineering', 'quality_engineer']))
        <a href="{{ route('drawings.create') }}">
            <x-button variant="primary">
                <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                New Drawing
            </x-button>
        </a>
        @endif
    </x-slot:actions>
</x-page-header>

<x-card>
    <x-data-table :headers="['Drawing Number / Title', 'Associated Part', 'Latest Rev', 'Status', 'Owner', 'Actions']">
        @forelse($drawings as $drawing)
            @php
                $latestRev = $drawing->revisions->last();
            @endphp
            <tr class="hover:bg-slate-700/30 transition-colors">
                <td class="px-6 py-4 text-sm font-medium text-slate-900 dark:text-slate-100">
                    <a href="{{ route('drawings.show', $drawing) }}" class="text-blue-600 dark:text-blue-400 font-semibold hover:underline block">
                        {{ $drawing->drawing_number }}
                    </a>
                    <span class="text-xs text-slate-500 dark:text-slate-400 truncate block max-w-xs" title="{{ $drawing->title }}">
                        {{ $drawing->title }}
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                    @if($drawing->part)
                        <a href="{{ route('parts.show', $drawing->part) }}" class="text-slate-800 dark:text-slate-200 hover:text-blue-400 font-medium">
                            {{ $drawing->part->part_number }}
                        </a>
                        <span class="text-xs text-slate-500 block truncate max-w-xs">{{ $drawing->part->name }}</span>
                    @else
                        <span class="text-slate-500 italic">No Part Linked</span>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono font-medium">
                    {{ $latestRev ? $latestRev->revision : 'A.1' }}
                </td>
                <td class="px-6 py-4 text-sm">
                    <x-badge :type="is_object($drawing->status) ? $drawing->status->badgeType() : 'info'">
                        {{ is_object($drawing->status) ? $drawing->status->label() : ucfirst($drawing->status ?? 'Draft') }}
                    </x-badge>
                </td>
                <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">
                    {{ $drawing->owner?->name ?? 'System' }}
                </td>
                <td class="px-6 py-4 text-sm font-medium space-x-3">
                    <a href="{{ route('drawings.show', $drawing) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-300 transition-colors">
                        View
                    </a>
                    @php $dStatus = $drawing->status->value ?? (string)$drawing->status; @endphp
                    @if($dStatus === 'draft')
                        <a href="{{ route('drawings.edit', $drawing) }}" class="text-slate-500 dark:text-slate-400 hover:text-slate-200 transition-colors">
                            Edit
                        </a>
                    @elseif($dStatus === 'rejected')
                        <form action="{{ route('drawings.reopen', $drawing) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="text-emerald-600 dark:text-emerald-400 hover:underline font-semibold" title="Re-open rejected drawing to draft for editing">Re-Open</button>
                        </form>
                    @elseif($dStatus === 'active')
                        <a href="{{ route('change-requests.create', ['entity_type' => 'Drawing', 'entity_id' => $drawing->id]) }}" class="text-amber-600 dark:text-amber-400 hover:text-amber-300 font-semibold transition-colors" title="Submit Engineering Change Request">
                            Request ECR
                        </a>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-6 py-12 text-center text-slate-500 dark:text-slate-400">
                    <svg class="w-12 h-12 text-slate-600 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                    </svg>
                    <p class="text-base font-medium text-slate-700 dark:text-slate-300">No Engineering Drawings Found</p>
                    <p class="text-xs text-slate-500 mt-1">Get started by creating a new drawing for an active part.</p>
                    <div class="mt-4">
                        <a href="{{ route('drawings.create') }}">
                            <x-button variant="primary">Upload First Drawing</x-button>
                        </a>
                    </div>
                </td>
            </tr>
        @endforelse
    </x-data-table>

    @if($drawings->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-700/50">
            {{ $drawings->links() }}
        </div>
    @endif
</x-card>
@endsection

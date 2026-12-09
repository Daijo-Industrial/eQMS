@extends('layouts.app')

@section('title', 'Work Instructions')

@section('content')
<x-page-header title="Standard Work Instructions (SOP / WI)">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Work Instructions' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('work-instructions.create') }}">
            <x-button variant="primary">New Work Instruction</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<x-card>
    <x-data-table :headers="['WI Code / Title', 'Associated Part', 'Revision', 'Status', 'Lock State', 'Actions']">
        @forelse($workInstructions as $wi)
            <tr class="hover:bg-slate-700/30 transition-colors">
                <td class="px-6 py-4 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <a href="{{ route('work-instructions.show', $wi) }}" class="text-blue-600 dark:text-blue-400 hover:underline block">
                        {{ $wi->wi_number ?? ('WI-' . str_pad($wi->id, 4, '0', STR_PAD_LEFT)) }}
                    </a>
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-normal truncate block max-w-xs" title="{{ $wi->title ?? '' }}">
                        {{ $wi->title ?? 'Standard Operating Procedure' }}
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                    @if($wi->part)
                        <a href="{{ route('parts.show', $wi->part) }}" class="text-slate-800 dark:text-slate-200 hover:text-blue-400 font-medium">
                            {{ $wi->part->part_number }}
                        </a>
                        <span class="text-xs text-slate-500 block truncate max-w-xs">{{ $wi->part->name }}</span>
                    @else
                        <span class="text-slate-500 italic">No Part</span>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono">
                    {{ $wi->revision ?? 'A.1' }}
                </td>
                <td class="px-6 py-4 text-sm">
                    @php $wiStatus = is_object($wi->status) ? $wi->status->value : ($wi->status ?? ''); @endphp
                    @if($wiStatus === 'active' || $wiStatus === 'approved')
                        <x-badge type="success">Active</x-badge>
                    @elseif($wiStatus === 'review_required')
                        <x-badge type="warning">Review Required</x-badge>
                    @else
                        <x-badge type="info">{{ is_object($wi->status) ? $wi->status->label() : ucfirst($wi->status ?? 'Draft') }}</x-badge>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm">
                    @if($wi->locked)
                        <x-badge type="danger">
                            <span class="flex items-center space-x-1">
                                <svg class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                Locked
                            </span>
                        </x-badge>
                    @else
                        <x-badge type="success">Unlocked</x-badge>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm font-medium">
                    <a href="{{ route('work-instructions.show', $wi) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-300 font-semibold">
                        View SOP
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                    <x-empty-state 
                        title="No Work Instructions Found" 
                        message="Create a standard work instruction to guide shopfloor operators."
                    />
                </td>
            </tr>
        @endforelse
    </x-data-table>

    @if(isset($workInstructions) && method_exists($workInstructions, 'hasPages') && $workInstructions->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-700/50">
            {{ $workInstructions->links() }}
        </div>
    @endif
</x-card>
@endsection

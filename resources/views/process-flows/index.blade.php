@extends('layouts.app')

@section('title', 'Process Flows')

@section('content')
<x-page-header title="Process Flow Diagrams (PFD)">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Process Flows' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('process-flows.create') }}">
            <x-button variant="primary">New Process Flow</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<x-card>
    <x-data-table :headers="['Flow Code / Name', 'Associated Part', 'Revision', 'Status', 'Actions']">
        @forelse($processFlows as $flow)
            <tr class="hover:bg-slate-700/30 transition-colors">
                <td class="px-6 py-4 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <a href="{{ route('process-flows.show', $flow) }}" class="text-blue-600 dark:text-blue-400 hover:underline block">
                        {{ $flow->flow_number ?? ('PFD-' . str_pad($flow->id, 4, '0', STR_PAD_LEFT)) }}
                    </a>
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-normal truncate block max-w-xs" title="{{ $flow->name ?? '' }}">
                        {{ $flow->name ?? 'Manufacturing Process Flow' }}
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                    @if($flow->part)
                        <a href="{{ route('parts.show', $flow->part) }}" class="text-slate-800 dark:text-slate-200 hover:text-blue-400 font-medium">
                            {{ $flow->part->part_number }}
                        </a>
                        <span class="text-xs text-slate-500 block truncate max-w-xs">{{ $flow->part->name }}</span>
                    @else
                        <span class="text-slate-500 italic">No Part</span>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono">
                    {{ $flow->revision ?? 'A.1' }}
                </td>
                <td class="px-6 py-4 text-sm">
                    @php $flowStatus = is_object($flow->status) ? $flow->status->value : ($flow->status ?? ''); @endphp
                    @if($flowStatus === 'active' || $flowStatus === 'approved')
                        <x-badge type="success">Active</x-badge>
                    @elseif($flowStatus === 'review_required')
                        <x-badge type="warning">Review Required</x-badge>
                    @else
                        <x-badge type="info">{{ is_object($flow->status) ? $flow->status->label() : ucfirst($flow->status ?? 'Draft') }}</x-badge>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm font-medium">
                    <a href="{{ route('process-flows.show', $flow) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-300 font-semibold">
                        View Diagram
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                    <x-empty-state 
                        title="No Process Flows Found" 
                        message="Define a process flow diagram to map manufacturing operation steps."
                    />
                </td>
            </tr>
        @endforelse
    </x-data-table>

    @if(isset($processFlows) && method_exists($processFlows, 'hasPages') && $processFlows->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-700/50">
            {{ $processFlows->links() }}
        </div>
    @endif
</x-card>
@endsection

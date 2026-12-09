@extends('layouts.app')

@section('title', 'Change Requests')

@section('content')
<x-page-header title="Engineering Change Requests (ECR)">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Change Requests' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <div class="flex items-center gap-2">
            <a href="{{ route('change-requests.logbook') }}">
                <x-button variant="secondary">ECN Logbook Matrix</x-button>
            </a>
            <a href="{{ route('change-requests.create') }}">
                <x-button variant="primary">New Change Request</x-button>
            </a>
        </div>
    </x-slot:actions>
</x-page-header>

<x-card>
    <x-data-table :headers="['CR Number / Title', 'Target Entity', 'Priority', 'Status', 'Requested By', 'Actions']">
        @forelse($changeRequests as $cr)
            <tr class="hover:bg-slate-700/30 transition-colors">
                <td class="px-6 py-4 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <div class="flex items-center space-x-2">
                        <a href="{{ route('change-requests.show', $cr) }}" class="text-blue-600 dark:text-blue-400 hover:underline font-mono font-bold">
                            {{ $cr->cr_number ?? 'CR-' . $cr->id }}
                        </a>
                        @if($cr->category_4m)
                            <span class="inline-block text-[10px] uppercase font-mono px-1.5 py-0.2 rounded bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400">
                                {{ $cr->category_4m }}
                            </span>
                        @endif
                    </div>
                    <span class="text-xs text-slate-700 dark:text-slate-300 font-normal truncate block max-w-xs mt-0.5" title="{{ $cr->title }}">
                        {{ $cr->title }}
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                    @php
                        $entityType = class_basename($cr->affected_entity_type ?? $cr->entity_type ?? 'Entity');
                        $entityId = $cr->affected_entity_id ?? $cr->entity_id;
                    @endphp
                    @if($cr->affected)
                        @if($entityType === 'Part')
                            <a href="{{ route('parts.show', $cr->affected) }}" class="text-blue-600 dark:text-blue-400 font-medium hover:underline">
                                Part: {{ $cr->affected->part_number }}
                            </a>
                        @elseif($entityType === 'Drawing')
                            <a href="{{ route('drawings.show', $cr->affected) }}" class="text-blue-600 dark:text-blue-400 font-medium hover:underline">
                                Drawing: {{ $cr->affected->drawing_number }}
                            </a>
                        @else
                            <span class="text-slate-700 dark:text-slate-300">{{ $entityType }} #{{ $entityId }}</span>
                        @endif
                    @elseif($entityId)
                        <span class="text-slate-500 dark:text-slate-400 font-mono text-xs">{{ $entityType }} #{{ $entityId }}</span>
                    @else
                        <span class="text-slate-500 italic">General System Change</span>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm">
                    @if(($cr->priority ?? 'medium') === 'high' || ($cr->priority ?? '') === 'urgent')
                        <x-badge type="danger">{{ ucfirst($cr->priority ?? 'High') }}</x-badge>
                    @else
                        <x-badge type="info">{{ ucfirst($cr->priority ?? 'Medium') }}</x-badge>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm">
                    <x-badge :type="is_object($cr->status) ? $cr->status->badgeType() : 'warning'">
                        {{ is_object($cr->status) ? $cr->status->label() : ucfirst($cr->status ?? 'Open') }}
                    </x-badge>
                </td>
                <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">
                    {{ $cr->requester?->name ?? 'System' }}
                </td>
                <td class="px-6 py-4 text-sm font-medium">
                    <a href="{{ route('change-requests.show', $cr) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-300 font-semibold">
                        View Details
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                    <x-empty-state 
                        title="No Change Requests" 
                        message="No engineering change requests recorded yet."
                    />
                </td>
            </tr>
        @endforelse
    </x-data-table>

    @if(isset($changeRequests) && method_exists($changeRequests, 'hasPages') && $changeRequests->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-700/50">
            {{ $changeRequests->links() }}
        </div>
    @endif
</x-card>
@endsection

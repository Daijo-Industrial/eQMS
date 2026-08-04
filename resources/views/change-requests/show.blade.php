@extends('layouts.app')

@section('title', 'Change Request Details')

@section('content')
<x-page-header title="Change Request: {{ $changeRequest->title }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Change Requests' => route('change-requests.index'), $changeRequest->title => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <div class="flex space-x-2">
            <a href="{{ route('change-requests.edit', $changeRequest) }}">
                <x-button variant="secondary">Edit</x-button>
            </a>
            @if($changeRequest->status !== 'resolved' && $changeRequest->status !== 'closed')
                <x-button variant="primary" x-data x-on:click="$dispatch('open-modal', 'resolve-modal')">Resolve Change Request</x-button>
            @endif
        </div>
    </x-slot:actions>
</x-page-header>

<div class="space-y-6">
    <x-card header="Request Details">
        <dl class="grid grid-cols-1 md:grid-cols-5 gap-6">
            <div>
                <dt class="text-sm font-medium text-slate-400">Target Record</dt>
                <dd class="mt-1 text-sm font-semibold">
                    @php
                        $entityType = class_basename($changeRequest->affected_entity_type ?? $changeRequest->entity_type ?? 'Entity');
                    @endphp
                    @if($changeRequest->affected)
                        @if($entityType === 'Part')
                            <a href="{{ route('parts.show', $changeRequest->affected) }}" class="text-blue-400 hover:underline">
                                Part: {{ $changeRequest->affected->part_number }}
                            </a>
                        @elseif($entityType === 'Drawing')
                            <a href="{{ route('drawings.show', $changeRequest->affected) }}" class="text-blue-400 hover:underline">
                                Drawing: {{ $changeRequest->affected->drawing_number }}
                            </a>
                        @else
                            <span class="text-slate-200">{{ $entityType }} #{{ $changeRequest->affected_entity_id }}</span>
                        @endif
                    @else
                        <span class="text-slate-400 italic">General System Change</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Status</dt>
                <dd class="mt-1 text-sm">
                    @if($changeRequest->status === 'resolved' || $changeRequest->status === 'approved')
                        <x-badge type="success">{{ ucfirst($changeRequest->status) }}</x-badge>
                    @elseif($changeRequest->status === 'rejected')
                        <x-badge type="danger">{{ ucfirst($changeRequest->status) }}</x-badge>
                    @else
                        <x-badge type="warning">{{ ucfirst($changeRequest->status ?? 'open') }}</x-badge>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Priority</dt>
                <dd class="mt-1 text-sm font-semibold capitalize text-slate-200">{{ $changeRequest->priority }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Requester</dt>
                <dd class="mt-1 text-sm text-slate-300">{{ $changeRequest->initiator?->name ?? ($changeRequest->user?->name ?? 'System') }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Submitted At</dt>
                <dd class="mt-1 text-sm text-slate-400">{{ $changeRequest->created_at ? $changeRequest->created_at->format('Y-m-d H:i') : 'N/A' }}</dd>
            </div>
        </dl>

        <div class="mt-6 border-t border-slate-700 pt-4">
            <h4 class="text-sm font-medium text-slate-400 mb-2">Description</h4>
            <p class="text-sm text-slate-200 whitespace-pre-line">{{ $changeRequest->description }}</p>
        </div>

        @if($changeRequest->resolution)
            <div class="mt-6 border-t border-slate-700 pt-4 bg-emerald-950/20 p-4 rounded-lg">
                <h4 class="text-sm font-medium text-emerald-400 mb-2">Resolution</h4>
                <p class="text-sm text-emerald-200 whitespace-pre-line">{{ $changeRequest->resolution }}</p>
            </div>
        @endif
    </x-card>

    <x-card header="Impact Analysis">
        @if(isset($impacts) && $impacts->count() > 0)
            <div class="space-y-3">
                @foreach($impacts as $impact)
                    <div class="p-3 bg-slate-800/80 rounded-xl border border-slate-700/60 flex justify-between items-center text-sm">
                        <span class="font-medium text-slate-200">{{ is_array($impact) ? ($impact['entity_type'] ?? 'Entity') : (is_object($impact) ? class_basename($impact) : 'Impact Item') }}</span>
                        <span class="text-slate-400">{{ is_array($impact) ? ($impact['details'] ?? '') : (is_object($impact) ? ($impact->reason ?? $impact->status ?? '') : (string)$impact) }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <div class="p-4 bg-slate-800/40 rounded-xl border border-slate-700/40 text-center">
                <p class="text-sm text-slate-400">No downstream quality impacts detected for this Change Request.</p>
            </div>
        @endif
    </x-card>
</div>

<x-modal name="resolve-modal" title="Resolve Change Request">
    <form action="{{ route('change-requests.resolve', $changeRequest) }}" method="POST" class="p-6 space-y-4">
        @csrf
        <x-textarea id="resolution" name="resolution" label="Resolution Summary & Decisions" rows="4" required></x-textarea>

        <div class="flex justify-end space-x-3 pt-4">
            <x-button type="button" variant="secondary" x-data x-on:click="$dispatch('close-modal', 'resolve-modal')">Cancel</x-button>
            <x-button type="submit" variant="primary">Submit Resolution</x-button>
        </div>
    </form>
</x-modal>
@endsection

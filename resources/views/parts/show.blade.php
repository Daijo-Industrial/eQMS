@extends('layouts.app')

@section('title', 'Part Details')

@section('content')
<x-page-header title="Part: {{ $part->part_number }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Parts' => route('parts.index'), $part->part_number => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        @if($part->status === 'draft' || $part->status === 'review_required')
            <a href="{{ route('parts.edit', $part) }}">
                <x-button variant="secondary">Edit Part</x-button>
            </a>
            <form action="{{ route('parts.request-approval', $part) }}" method="POST" class="inline">
                @csrf
                <x-button type="submit" variant="primary">
                    <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                    </svg>
                    Submit for Approval
                </x-button>
            </form>
        @else
            <a href="{{ route('change-requests.create', ['entity_type' => 'Part', 'entity_id' => $part->id]) }}">
                <x-button variant="primary">
                    <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                    </svg>
                    Request ECR
                </x-button>
            </a>
        @endif
    </x-slot:actions>
</x-page-header>

<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
    <div class="lg:col-span-1 space-y-6">
        <x-card header="Part Information">
            <dl class="space-y-4">
                <div>
                    <dt class="text-sm font-medium text-slate-400">Part Number</dt>
                    <dd class="mt-1 text-base font-semibold text-slate-100">{{ $part->part_number }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-400">Name</dt>
                    <dd class="mt-1 text-sm text-slate-200">{{ $part->name }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-400">Status</dt>
                    <dd class="mt-1">
                        @if($part->status === 'active' || $part->status === 'released')
                            <x-badge type="success">Active</x-badge>
                        @elseif($part->status === 'pending_approval')
                            <x-badge type="warning">Pending Approval</x-badge>
                        @elseif($part->status === 'review_required')
                            <x-badge type="warning">Review Required</x-badge>
                        @elseif($part->status === 'obsolete')
                            <x-badge type="danger">Obsolete</x-badge>
                        @else
                            <x-badge type="info">Draft</x-badge>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-400">Revision</dt>
                    <dd class="mt-1 text-sm font-mono text-slate-100">{{ $part->revision }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-400">Owner</dt>
                    <dd class="mt-1 text-sm text-slate-300">{{ $part->owner->name ?? 'System / Unassigned' }}</dd>
                </div>
                @if($part->description)
                <div>
                    <dt class="text-sm font-medium text-slate-400">Description</dt>
                    <dd class="mt-1 text-sm text-slate-300 whitespace-pre-line">{{ $part->description }}</dd>
                </div>
                @endif
            </dl>
        </x-card>
    </div>
    
    <div class="lg:col-span-3 space-y-6">
        <x-card header="Linked Quality Documentation">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="p-4 bg-slate-800/80 rounded-lg border border-slate-700">
                    <p class="text-xs text-slate-400 uppercase font-semibold">Drawings</p>
                    <p class="text-2xl font-bold text-slate-100 mt-1">{{ $part->drawings->count() }}</p>
                </div>
                <div class="p-4 bg-slate-800/80 rounded-lg border border-slate-700">
                    <p class="text-xs text-slate-400 uppercase font-semibold">DFMEAs</p>
                    <p class="text-2xl font-bold text-slate-100 mt-1">{{ $part->dfmeas->count() }}</p>
                </div>
                <div class="p-4 bg-slate-800/80 rounded-lg border border-slate-700">
                    <p class="text-xs text-slate-400 uppercase font-semibold">PFMEAs</p>
                    <p class="text-2xl font-bold text-slate-100 mt-1">{{ $part->pfmeas->count() }}</p>
                </div>
                <div class="p-4 bg-slate-800/80 rounded-lg border border-slate-700">
                    <p class="text-xs text-slate-400 uppercase font-semibold">Control Plans</p>
                    <p class="text-2xl font-bold text-slate-100 mt-1">{{ $part->controlPlans->count() }}</p>
                </div>
                <div class="p-4 bg-slate-800/80 rounded-lg border border-slate-700">
                    <p class="text-xs text-slate-400 uppercase font-semibold">Work Instructions</p>
                    <p class="text-2xl font-bold text-slate-100 mt-1">{{ $part->workInstructions->count() }}</p>
                </div>
                <div class="p-4 bg-slate-800/80 rounded-lg border border-slate-700">
                    <p class="text-xs text-slate-400 uppercase font-semibold">PPAP Packages</p>
                    <p class="text-2xl font-bold text-slate-100 mt-1">{{ $part->ppapPackages->count() }}</p>
                </div>
            </div>

            @if($part->drawings->isNotEmpty())
                <div class="mt-4">
                    <h4 class="text-sm font-semibold text-slate-300 mb-2">Drawings</h4>
                    <ul class="divide-y divide-slate-700/50">
                        @foreach($part->drawings as $drw)
                            <li class="py-2 flex justify-between items-center text-sm">
                                <span class="font-medium text-slate-200">{{ $drw->title }}</span>
                                <a href="{{ route('drawings.show', $drw) }}" class="text-blue-400 hover:underline text-xs">View Drawing</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </x-card>
    </div>
</div>
@endsection

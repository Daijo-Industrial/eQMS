@extends('layouts.app')

@section('title', 'PFMEA Details')

@section('content')
<x-page-header title="PFMEA: {{ $pfmea->title }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['PFMEA' => route('pfmea.index'), $pfmea->title => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <div class="flex space-x-2">
            <a href="{{ route('pfmea.edit', $pfmea) }}">
                <x-button variant="secondary">Edit</x-button>
            </a>
            <a href="{{ route('pfmea.revisions.create', $pfmea) }}">
                <x-button variant="primary">Add Revision</x-button>
            </a>
        </div>
    </x-slot:actions>
</x-page-header>

<div class="space-y-6">
    <x-card header="PFMEA Information">
        <dl class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <dt class="text-sm font-medium text-slate-400">Part</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-200">{{ $pfmea->part->part_number ?? 'N/A' }} - {{ $pfmea->part->name ?? '' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Current Revision</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-200">{{ $pfmea->revision }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Created At</dt>
                <dd class="mt-1 text-sm text-slate-300">{{ $pfmea->created_at ? $pfmea->created_at->format('Y-m-d H:i') : 'N/A' }}</dd>
            </div>
        </dl>
    </x-card>
</div>
@endsection

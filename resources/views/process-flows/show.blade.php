@extends('layouts.app')

@section('title', 'Process Flow Details')

@section('content')
<x-page-header title="Process Flow: {{ $processFlow->title }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Process Flows' => route('process-flows.index'), $processFlow->title => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('process-flows.edit', $processFlow) }}">
            <x-button variant="primary">Edit Process Flow</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<div class="space-y-6">
    <x-card header="Process Flow Information">
        <dl class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <dt class="text-sm font-medium text-slate-400">Part</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-200">{{ $processFlow->part->part_number ?? 'N/A' }} - {{ $processFlow->part->name ?? '' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Revision</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-200">{{ $processFlow->revision }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Created At</dt>
                <dd class="mt-1 text-sm text-slate-300">{{ $processFlow->created_at ? $processFlow->created_at->format('Y-m-d H:i') : 'N/A' }}</dd>
            </div>
        </dl>
    </x-card>
</div>
@endsection

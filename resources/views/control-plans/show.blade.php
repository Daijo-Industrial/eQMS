@extends('layouts.app')

@section('title', 'Control Plan Details')

@section('content')
<x-page-header title="Control Plan #{{ $controlPlan->id }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Control Plans' => route('control-plans.index'), 'Details' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('control-plans.edit', $controlPlan) }}">
            <x-button variant="primary">Edit Control Plan</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<div class="space-y-6">
    <x-card header="Control Plan Information">
        <dl class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <dt class="text-sm font-medium text-slate-400">Part</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-200">{{ $controlPlan->part->part_number ?? 'N/A' }} - {{ $controlPlan->part->name ?? '' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Type</dt>
                <dd class="mt-1 text-sm font-semibold capitalize text-slate-200">{{ str_replace('_', ' ', $controlPlan->type) }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Revision</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-200">{{ $controlPlan->revision }}</dd>
            </div>
        </dl>
    </x-card>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Audit Event Details')

@section('content')
<x-page-header title="Audit Event #{{ $audit->id }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Audit Log' => route('audit.index'), 'Event #' . $audit->id => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="space-y-6 max-w-3xl">
    <x-card header="Event Details">
        <dl class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <dt class="text-sm font-medium text-slate-500 dark:text-slate-400">Action</dt>
                <dd class="mt-1 text-sm font-semibold uppercase text-blue-600 dark:text-blue-400">{{ $audit->action }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500 dark:text-slate-400">Entity Type</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $audit->entity_type }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500 dark:text-slate-400">Entity ID</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">#{{ $audit->entity_id }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500 dark:text-slate-400">Revision</dt>
                <dd class="mt-1 text-sm text-slate-700 dark:text-slate-300">{{ $audit->revision ?? 'N/A' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500 dark:text-slate-400">User</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800 dark:text-slate-200">{{ $audit->user->name ?? 'System / Anonymous' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500 dark:text-slate-400">Timestamp</dt>
                <dd class="mt-1 text-sm text-slate-700 dark:text-slate-300">{{ $audit->created_at ? $audit->created_at->format('Y-m-d H:i:s') : 'N/A' }}</dd>
            </div>
        </dl>

        @if($audit->details)
            <div class="mt-6 border-t border-slate-200 dark:border-slate-700 pt-4">
                <h4 class="text-sm font-medium text-slate-500 dark:text-slate-400 mb-2">Description / Log Message</h4>
                <p class="text-sm text-slate-800 dark:text-slate-200 bg-white dark:bg-slate-900/50 p-4 rounded-lg font-mono">{{ $audit->details }}</p>
            </div>
        @endif
    </x-card>
</div>
@endsection

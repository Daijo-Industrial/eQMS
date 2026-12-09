@extends('layouts.app')

@section('title', 'Edit Workflow')

@section('content')
<x-page-header title="Edit Workflow">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Workflows' => route('admin.workflows.index'), $workflow->name => route('admin.workflows.show', $workflow), 'Edit' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('admin.workflows.update', $workflow) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Workflow Name</label>
                <x-input type="text" name="name" id="name" value="{{ old('name', $workflow->name) }}" required class="w-full" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="trigger_entity_type" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Trigger Entity Type</label>
                    <select name="trigger_entity_type" id="trigger_entity_type" required class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-3 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:border-blue-500">
                        @foreach(['Part', 'Drawing', 'DFMEA', 'PFMEA', 'ControlPlan', 'WorkInstruction', 'PpapPackage', 'ChangeRequest'] as $entity)
                            <option value="{{ $entity }}" {{ old('trigger_entity_type', $workflow->trigger_entity_type) === $entity ? 'selected' : '' }}>{{ $entity }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="trigger_event" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Trigger Event</label>
                    <select name="trigger_event" id="trigger_event" required class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-3 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:border-blue-500">
                        @foreach(['approval_requested', 'created', 'revised', 'status_changed'] as $event)
                            <option value="{{ $event }}" {{ old('trigger_event', $workflow->trigger_event) === $event ? 'selected' : '' }}>{{ $event }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="description" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Description</label>
                <textarea name="description" id="description" rows="3" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-3 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:border-blue-500">{{ old('description', $workflow->description) }}</textarea>
            </div>

            <div class="flex items-center gap-3">
                <input type="checkbox" name="is_active" id="is_active" value="1" class="w-4 h-4 rounded bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 text-blue-600 focus:ring-blue-500" {{ $workflow->is_active ? 'checked' : '' }}>
                <label for="is_active" class="text-sm font-medium text-slate-700 dark:text-slate-300">Set Workflow as Active</label>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-700/50">
                <a href="{{ route('admin.workflows.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Update Workflow</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

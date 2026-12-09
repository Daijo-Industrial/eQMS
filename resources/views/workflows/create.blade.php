@extends('layouts.app')

@section('title', 'Create Workflow')

@section('content')
<x-page-header title="Create Workflow">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Workflows' => route('admin.workflows.index'), 'Create' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('admin.workflows.store') }}" method="POST" class="space-y-6">
            @csrf

            <div>
                <label for="name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Workflow Name</label>
                <x-input type="text" name="name" id="name" required placeholder="e.g. Standard Part Approval Flow" class="w-full" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="trigger_entity_type" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Trigger Entity Type</label>
                    <select name="trigger_entity_type" id="trigger_entity_type" required class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-3 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:border-blue-500">
                        <option value="Part">Part</option>
                        <option value="Drawing">Drawing</option>
                        <option value="DFMEA">DFMEA</option>
                        <option value="PFMEA">PFMEA</option>
                        <option value="ControlPlan">Control Plan</option>
                        <option value="WorkInstruction">Work Instruction</option>
                        <option value="PpapPackage">PPAP Package</option>
                        <option value="ChangeRequest">Change Request</option>
                    </select>
                </div>

                <div>
                    <label for="trigger_event" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Trigger Event</label>
                    <select name="trigger_event" id="trigger_event" required class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-3 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:border-blue-500">
                        <option value="approval_requested">Approval Requested</option>
                        <option value="created">Entity Created</option>
                        <option value="revised">Revision Submitted</option>
                        <option value="status_changed">Status Changed</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="description" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Description</label>
                <textarea name="description" id="description" rows="3" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-3 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:border-blue-500" placeholder="Describe the purpose and scope of this workflow..."></textarea>
            </div>

            <div class="flex items-center gap-3">
                <input type="checkbox" name="is_active" id="is_active" value="1" class="w-4 h-4 rounded bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 text-blue-600 focus:ring-blue-500" checked>
                <label for="is_active" class="text-sm font-medium text-slate-700 dark:text-slate-300">Set Workflow as Active</label>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-700/50">
                <a href="{{ route('admin.workflows.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Create Workflow</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

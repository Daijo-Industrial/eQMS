@extends('layouts.app')

@section('title', 'Workflow: ' . $workflow->name)

@section('content')
<x-page-header :title="'Workflow: ' . $workflow->name">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Workflows' => route('admin.workflows.index'), $workflow->name => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('admin.workflows.edit', $workflow) }}">
            <x-button variant="secondary">Edit Details</x-button>
        </a>
        <a href="{{ route('admin.workflows.index') }}">
            <x-button variant="secondary">Back to List</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<div class="space-y-6">
    <x-card>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="md:col-span-2">
                <h3 class="text-xs font-semibold uppercase text-slate-500 dark:text-slate-400 tracking-wider mb-2">Description</h3>
                <p class="text-slate-800 dark:text-slate-200 text-sm leading-relaxed">{{ $workflow->description ?: 'No description provided.' }}</p>
            </div>
            <div>
                <h3 class="text-xs font-semibold uppercase text-slate-500 dark:text-slate-400 tracking-wider mb-2">Status</h3>
                <x-badge :type="$workflow->is_active ? 'success' : 'neutral'">
                    {{ $workflow->is_active ? 'Active' : 'Inactive' }}
                </x-badge>
            </div>
        </div>
    </x-card>

    <x-card>
        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Configured Workflow Steps</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Sequential stages executed when this workflow is triggered.</p>
            </div>
        </div>

        @if($workflow->steps && $workflow->steps->count() > 0)
            <div class="space-y-3 mb-8">
                @foreach($workflow->steps->sortBy('sequence') as $step)
                    <div class="flex items-center justify-between p-4 bg-white dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/50 rounded-xl hover:border-slate-600 transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="w-8 h-8 rounded-full bg-blue-600/20 text-blue-600 dark:text-blue-400 border border-blue-500/30 flex items-center justify-center font-bold text-sm shrink-0">
                                {{ $step->sequence }}
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $step->name }}</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $step->description ?: 'No step details.' }}</p>
                                <div class="flex gap-2 mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                    <span>Target Entity: <strong class="text-slate-800 dark:text-slate-200">{{ $step->target_entity_type }}</strong></span>
                                    <span>•</span>
                                    <span>Target Status: <strong class="text-slate-800 dark:text-slate-200">{{ $step->target_status }}</strong></span>
                                    @if($step->assignee_role)
                                        <span>•</span>
                                        <span>Role: <strong class="text-slate-800 dark:text-slate-200">{{ $step->assignee_role }}</strong></span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <x-badge type="info">{{ strtoupper($step->action_type) }}</x-badge>
                            <form action="{{ route('admin.workflows.steps.destroy', [$workflow, $step]) }}" method="POST" onsubmit="return confirm('Remove this step?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 dark:text-rose-400 hover:text-rose-300 text-xs font-medium px-2 py-1 hover:bg-rose-500/10 rounded">
                                    Remove
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="mb-8">
                <x-empty-state title="No steps added yet" message="Add your first step below to define the sequence for this workflow." />
            </div>
        @endif

        {{-- Add Step Form --}}
        <div class="border-t border-slate-200 dark:border-slate-700/50 pt-6">
            <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-200 uppercase tracking-wider mb-4">Add New Step</h3>
            <form action="{{ route('admin.workflows.steps.store', $workflow) }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Step Name</label>
                        <x-input type="text" name="name" placeholder="e.g., Engineering Signoff" required class="w-full" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Action Type</label>
                        <select name="action_type" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-sm text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500" required>
                            <option value="approval">Approval</option>
                            <option value="review">Review</option>
                            <option value="notification">Notification</option>
                            <option value="lock">Lock Entity</option>
                            <option value="status_update">Status Update</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Sequence Number</label>
                        <x-input type="number" name="sequence" value="{{ ($workflow->steps->max('sequence') ?? 0) + 1 }}" required min="1" class="w-full" />
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Target Entity Type</label>
                        <select name="target_entity_type" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-sm text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500" required>
                            <option value="Part">Part</option>
                            <option value="Drawing">Drawing</option>
                            <option value="DFMEA">DFMEA</option>
                            <option value="PFMEA">PFMEA</option>
                            <option value="ControlPlan">Control Plan</option>
                            <option value="WorkInstruction">Work Instruction</option>
                            <option value="PpapPackage">PPAP Package</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Target Status</label>
                        <x-input type="text" name="target_status" placeholder="e.g., pending_approval, active, review_required" required class="w-full" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Assignee Role (Optional)</label>
                        <select name="assignee_role" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-sm text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500">
                            <option value="">Any / None</option>
                            <option value="admin">Administrator</option>
                            <option value="engineering">Engineering</option>
                            <option value="quality_engineer">Quality Engineer</option>
                            <option value="production">Production</option>
                            <option value="supplier">Supplier</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Description / Instructions</label>
                    <x-input type="text" name="description" placeholder="Brief description of what occurs in this step..." class="w-full" />
                </div>
                <div class="flex justify-end">
                    <x-button type="submit" variant="primary">Add Step</x-button>
                </div>
            </form>
        </div>
    </x-card>
</div>
@endsection

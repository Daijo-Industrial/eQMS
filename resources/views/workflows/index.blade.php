@extends('layouts.app')

@section('title', 'Workflow Management')

@section('content')
<x-page-header title="Workflow Management">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Admin' => null, 'Workflows' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('admin.workflows.create') }}">
            <x-button variant="primary">
                <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                New Workflow
            </x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<x-card>
    <x-data-table :headers="['ID', 'Workflow Name', 'Version', 'Trigger Entity', 'Trigger Event', 'Steps', 'Status', 'Actions']">
        @forelse($workflows as $workflow)
            <tr>
                <td class="px-6 py-4 text-sm font-mono text-slate-500 dark:text-slate-400">#{{ $workflow->id }}</td>
                <td class="px-6 py-4 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <a href="{{ route('admin.workflows.show', $workflow) }}" class="hover:text-blue-600 dark:hover:text-blue-400 hover:underline">
                        {{ $workflow->name }}
                    </a>
                </td>
                <td class="px-6 py-4 text-xs font-mono">
                    <x-badge type="info">v{{ $workflow->version ?? 1 }}</x-badge>
                    @if($workflow->is_locked)
                        <x-badge type="secondary">Locked</x-badge>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono">{{ $workflow->trigger_entity_type }}</td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono">{{ $workflow->trigger_event }}</td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono">{{ $workflow->steps_count ?? $workflow->steps->count() }} step(s)</td>
                <td class="px-6 py-4 text-sm">
                    <x-badge :type="$workflow->is_active ? 'success' : 'neutral'">
                        {{ $workflow->is_active ? 'Active' : 'Inactive' }}
                    </x-badge>
                </td>
                <td class="px-6 py-4 text-sm space-x-3">
                    <a href="{{ route('admin.workflows.show', $workflow) }}" class="text-blue-600 dark:text-blue-400 hover:underline">Configure Steps</a>
                    <a href="{{ route('admin.workflows.edit', $workflow) }}" class="text-slate-500 dark:text-slate-400 hover:underline">Edit</a>
                    <form action="{{ route('admin.workflows.destroy', $workflow) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this workflow?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-rose-600 dark:text-rose-400 hover:underline text-xs">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-6 py-12">
                    <x-empty-state 
                        title="No workflows defined" 
                        message="Get started by creating a custom workflow process."
                    >
                        <x-slot:action>
                            <a href="{{ route('admin.workflows.create') }}">
                                <x-button variant="primary">Create Workflow</x-button>
                            </a>
                        </x-slot:action>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-data-table>

    @if(method_exists($workflows, 'links'))
        <div class="mt-4">
            {{ $workflows->links() }}
        </div>
    @endif
</x-card>
@endsection

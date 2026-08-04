@extends('layouts.app')

@section('title', 'Process Flows')

@section('content')
<x-page-header title="Process Flows">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Process Flows' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('process-flows.create') }}">
            <x-button variant="primary">Create Process Flow</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<x-card>
    <x-data-table :headers="['Title', 'Part Number', 'Revision', 'Created At', 'Actions']">
        @forelse($processFlows as $pf)
            <tr>
                <td class="px-6 py-4 text-sm font-medium text-slate-100">{{ $pf->title }}</td>
                <td class="px-6 py-4 text-sm text-slate-300">{{ $pf->part->part_number ?? 'N/A' }}</td>
                <td class="px-6 py-4 text-sm text-slate-300">{{ $pf->revision }}</td>
                <td class="px-6 py-4 text-sm text-slate-400">{{ $pf->created_at ? $pf->created_at->format('Y-m-d') : '-' }}</td>
                <td class="px-6 py-4 text-sm space-x-2">
                    <a href="{{ route('process-flows.show', $pf) }}" class="text-blue-400 hover:underline">View</a>
                    <a href="{{ route('process-flows.edit', $pf) }}" class="text-slate-400 hover:underline">Edit</a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-6 py-8 text-center text-slate-400">No process flows found.</td>
            </tr>
        @endforelse
    </x-data-table>

    <div class="mt-4">
        {{ $processFlows->links() }}
    </div>
</x-card>
@endsection

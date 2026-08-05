@extends('layouts.app')

@section('title', 'Parts Database')

@section('content')
<x-page-header title="Parts Database">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Parts' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        @if(auth()->user()?->hasAnyRole(['admin', 'engineering', 'quality_engineer']))
        <a href="{{ route('parts.create') }}">
            <x-button variant="primary">
                <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                New Part
            </x-button>
        </a>
        @endif
    </x-slot:actions>
</x-page-header>

<x-card>
    <form method="GET" action="{{ route('parts.index') }}" class="flex justify-between items-center mb-6 gap-4">
        <div class="w-full max-w-md">
            <x-input type="search" name="search" value="{{ request('search') }}" placeholder="Search parts by number or name..." class="w-full" />
        </div>
        <div class="flex gap-2">
            <x-button variant="secondary" type="submit">Search</x-button>
            @if(request('search'))
                <a href="{{ route('parts.index') }}">
                    <x-button variant="secondary" type="button">Clear</x-button>
                </a>
            @endif
        </div>
    </form>

    <x-data-table :headers="['Part Number', 'Name', 'Revision', 'Status', 'Owner', 'Actions']">
        @forelse($parts as $part)
            <tr>
                <td class="px-6 py-4 text-sm font-semibold text-slate-100">
                    <a href="{{ route('parts.show', $part) }}" class="hover:text-blue-400 hover:underline">
                        {{ $part->part_number }}
                    </a>
                </td>
                <td class="px-6 py-4 text-sm text-slate-300">{{ $part->name }}</td>
                <td class="px-6 py-4 text-sm text-slate-300 font-mono">{{ $part->revision }}</td>
                <td class="px-6 py-4 text-sm">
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
                </td>
                <td class="px-6 py-4 text-sm text-slate-400">{{ $part->owner->name ?? 'System' }}</td>
                <td class="px-6 py-4 text-sm space-x-3">
                    <a href="{{ route('parts.show', $part) }}" class="text-blue-400 hover:underline">View</a>
                    @if($part->status === 'draft')
                        <a href="{{ route('parts.edit', $part) }}" class="text-slate-400 hover:underline">Edit</a>
                    @else
                        <a href="{{ route('change-requests.create', ['entity_type' => 'Part', 'entity_id' => $part->id]) }}" class="text-amber-400 hover:underline font-semibold" title="Submit Engineering Change Request">Request ECR</a>
                    @endif
                    <form action="{{ route('parts.destroy', $part) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this part?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-rose-400 hover:underline text-xs">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-6 py-12">
                    <x-empty-state 
                        title="No parts found" 
                        message="Get started by creating a new part."
                    >
                        <x-slot:action>
                            <a href="{{ route('parts.create') }}">
                                <x-button variant="primary">Create Part</x-button>
                            </a>
                        </x-slot:action>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-data-table>

    <div class="mt-4">
        {{ $parts->links() }}
    </div>
</x-card>
@endsection

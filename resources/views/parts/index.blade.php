@extends('layouts.app')

@section('title', 'Parts Database')

@section('content')
<x-page-header title="Parts Database">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Parts' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        @if(auth()->user()?->isAdmin() && $trashedCount > 0)
        <a href="{{ route('admin.parts.trash') }}">
            <x-button variant="secondary">
                <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                </svg>
                Parts Trash
                <span class="ml-1.5 inline-flex items-center justify-center w-5 h-5 rounded-full bg-rose-500/20 text-rose-400 text-xs font-bold">{{ $trashedCount }}</span>
            </x-button>
        </a>
        @endif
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
                <td class="px-6 py-4 text-sm text-slate-300">
                    <div>{{ $part->name }}</div>
                    @if($part->model)
                        <span class="inline-block text-[11px] font-mono text-slate-400 bg-slate-800 px-1.5 py-0.5 rounded mt-0.5 border border-slate-700">
                            {{ $part->model }}
                        </span>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm text-slate-300 font-mono">{{ $part->revision }}</td>
                <td class="px-6 py-4 text-sm">
                    <x-badge :type="is_object($part->status) ? $part->status->badgeType() : 'info'">
                        {{ is_object($part->status) ? $part->status->label() : ucfirst($part->status) }}
                    </x-badge>
                </td>
                <td class="px-6 py-4 text-sm text-slate-400">{{ $part->owner->name ?? 'System' }}</td>
                <td class="px-6 py-4 text-sm space-x-3">
                    <a href="{{ route('parts.show', $part) }}" class="text-blue-400 hover:underline">View</a>
                    @php $pStatus = $part->status->value ?? (string)$part->status; @endphp
                    @if($pStatus === 'draft')
                        <a href="{{ route('parts.edit', $part) }}" class="text-slate-400 hover:underline">Edit</a>
                    @elseif($pStatus === 'rejected')
                        <form action="{{ route('parts.reopen', $part) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="text-emerald-400 hover:underline font-semibold" title="Re-open rejected part to draft for editing">Re-Open</button>
                        </form>
                    @elseif($pStatus === 'active')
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

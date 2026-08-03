@extends('layouts.app')

@section('title', 'Parts Database')

@section('content')
<x-page-header title="Parts Database">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Parts' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('parts.create') }}">
            <x-button variant="primary">
                <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                New Part
            </x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<x-card>
    <div class="flex justify-between items-center mb-6">
        <div class="w-full max-w-md">
            <x-input type="search" placeholder="Search parts by number or name..." class="pl-10" />
        </div>
        <div class="flex gap-2">
            <x-button variant="secondary">Filter</x-button>
        </div>
    </div>

    <x-data-table :headers="['Part Number', 'Name', 'Revision', 'Status', 'Owner', 'Actions']">
        @forelse([] as $part)
            <!-- Render part row -->
        @empty
            <tr>
                <td colspan="6" class="px-6 py-12">
                    <x-empty-state 
                        title="No parts found" 
                        message="Get started by creating a new part."
                    >
                        <x-slot:action>
                            <a href="{{ route('parts.create') }}">
                                <x-button>Create Part</x-button>
                            </a>
                        </x-slot:action>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-data-table>
</x-card>
@endsection

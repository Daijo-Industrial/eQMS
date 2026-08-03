@extends('layouts.app')

@section('title', 'Parts Management')

@section('content')
<x-page-header title="Create Part">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Parts' => route('parts.index'), 'Create' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('parts.store') ?? '#' }}" method="POST" class="space-y-6">
            @csrf
            
            <x-input id="part_number" name="part_number" label="Part Number" required />
            <x-input id="name" name="name" label="Part Name" required />
            <x-textarea id="description" name="description" label="Description" rows="4" />
            
            <div class="grid grid-cols-2 gap-4">
                <x-select id="status" name="status" label="Status">
                    <option value="draft">Draft</option>
                    <option value="active">Active</option>
                    <option value="obsolete">Obsolete</option>
                </x-select>
                
                <x-input id="revision" name="revision" label="Initial Revision" value="A.1" />
            </div>
            
            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('parts.index') ?? '#' }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Create Part</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

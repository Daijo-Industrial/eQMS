@extends('layouts.app')

@section('title', 'Parts Management')

@section('content')
<x-page-header title="Edit Part">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Parts' => route('parts.index'), 'Edit' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('parts.update', 1) ?? '#' }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')
            
            <x-input id="part_number" name="part_number" label="Part Number" value="P-10029" required />
            <x-input id="name" name="name" label="Part Name" value="Widget Assembly" required />
            <x-textarea id="description" name="description" label="Description" rows="4">Main widget assembly</x-textarea>
            
            <div class="grid grid-cols-2 gap-4">
                <x-select id="status" name="status" label="Status">
                    <option value="draft">Draft</option>
                    <option value="active" selected>Active</option>
                    <option value="obsolete">Obsolete</option>
                </x-select>
                
                <x-input id="revision" name="revision" label="Current Revision" value="B.1" disabled />
            </div>
            
            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('parts.show', 1) ?? '#' }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Update Part</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

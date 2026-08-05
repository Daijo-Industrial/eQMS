@extends('layouts.app')

@section('title', 'Create PFMEA')

@section('content')
<x-page-header title="Create Process FMEA (PFMEA)">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['PFMEA' => route('pfmea.index'), 'Create PFMEA' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('pfmea.store') }}" method="POST" class="space-y-6">
            @csrf

            <x-select id="part_id" name="part_id" label="Target Part" required>
                <option value="">Select Part</option>
                @foreach($parts as $part)
                    <option value="{{ $part->id }}" {{ old('part_id', request('part_id')) == $part->id ? 'selected' : '' }}>
                        {{ $part->part_number }} - {{ $part->name }} ({{ is_object($part->status) ? $part->status->label() : ucfirst($part->status) }})
                    </option>
                @endforeach
            </x-select>

            <x-input id="title" name="title" label="PFMEA Title / Subject" value="{{ old('title') }}" placeholder="e.g. Brake Rotor Machining Process FMEA" required />

            <x-textarea id="description" name="description" label="Description & Scope" rows="3" placeholder="Scope of the manufacturing process risk analysis...">{{ old('description') }}</x-textarea>

            <x-input id="revision" name="revision" label="Initial Revision" value="{{ old('revision', 'A.1') }}" required />

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('pfmea.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Create PFMEA</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Create DFMEA')

@section('content')
<x-page-header title="Create Design FMEA (DFMEA)">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['DFMEA' => route('dfmea.index'), 'Create DFMEA' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('dfmea.store') }}" method="POST" class="space-y-6">
            @csrf

            <x-select id="part_id" name="part_id" label="Target Part" required>
                <option value="">Select Part</option>
                @foreach($parts as $part)
                    <option value="{{ $part->id }}" {{ old('part_id') == $part->id ? 'selected' : '' }}>
                        {{ $part->part_number }} - {{ $part->name }} ({{ ucfirst($part->status) }})
                    </option>
                @endforeach
            </x-select>

            <x-input id="title" name="title" label="DFMEA Title / Subject" value="{{ old('title') }}" placeholder="e.g. Front Brake Rotor Design Risk Analysis" required />

            <x-textarea id="description" name="description" label="Description & Scope" rows="3" placeholder="Brief scope of the design risk analysis...">{{ old('description') }}</x-textarea>

            <x-input id="revision" name="revision" label="Initial Revision" value="{{ old('revision', 'A.1') }}" required />

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('dfmea.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Create DFMEA</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

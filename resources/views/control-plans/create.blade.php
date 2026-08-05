@extends('layouts.app')

@section('title', 'Create Control Plan')

@section('content')
<x-page-header title="Create Control Plan">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Control Plans' => route('control-plans.index'), 'Create' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('control-plans.store') }}" method="POST" class="space-y-6">
            @csrf

            <x-select id="part_id" name="part_id" label="Part" required>
                <option value="">Select Part</option>
                @foreach($parts as $part)
                    <option value="{{ $part->id }}" {{ old('part_id', request('part_id')) == $part->id ? 'selected' : '' }}>
                        {{ $part->part_number }} - {{ $part->name }} ({{ is_object($part->status) ? $part->status->label() : ucfirst($part->status) }})
                    </option>
                @endforeach
            </x-select>

            <x-select id="type" name="type" label="Control Plan Type" required>
                <option value="prototype" {{ old('type') == 'prototype' ? 'selected' : '' }}>Prototype</option>
                <option value="pre_launch" {{ old('type') == 'pre_launch' ? 'selected' : '' }}>Pre-Launch</option>
                <option value="production" {{ old('type') == 'production' ? 'selected' : '' }}>Production</option>
            </x-select>

            <x-input id="revision" name="revision" label="Initial Revision" value="{{ old('revision', 'A.1') }}" required />

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('control-plans.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Create Control Plan</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

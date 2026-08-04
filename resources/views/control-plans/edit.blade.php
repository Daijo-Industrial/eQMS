@extends('layouts.app')

@section('title', 'Edit Control Plan')

@section('content')
<x-page-header title="Edit Control Plan #{{ $controlPlan->id }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Control Plans' => route('control-plans.index'), 'Details' => route('control-plans.show', $controlPlan), 'Edit' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('control-plans.update', $controlPlan) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <x-select id="type" name="type" label="Control Plan Type" required>
                <option value="prototype" {{ old('type', $controlPlan->type) == 'prototype' ? 'selected' : '' }}>Prototype</option>
                <option value="pre_launch" {{ old('type', $controlPlan->type) == 'pre_launch' ? 'selected' : '' }}>Pre-Launch</option>
                <option value="production" {{ old('type', $controlPlan->type) == 'production' ? 'selected' : '' }}>Production</option>
            </x-select>

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('control-plans.show', $controlPlan) }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Update Control Plan</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

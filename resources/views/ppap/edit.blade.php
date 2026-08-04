@extends('layouts.app')

@section('title', 'Edit PPAP Package')

@section('content')
<x-page-header title="Edit PPAP Package #{{ $ppap->id }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['PPAP' => route('ppap.index'), 'Package #' . $ppap->id => route('ppap.show', $ppap), 'Edit' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('ppap.update', $ppap) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <x-select id="level" name="level" label="Submission Level" required>
                <option value="1" {{ old('level', $ppap->level) == '1' ? 'selected' : '' }}>Level 1 - Warrant only</option>
                <option value="2" {{ old('level', $ppap->level) == '2' ? 'selected' : '' }}>Level 2 - Warrant with product samples</option>
                <option value="3" {{ old('level', $ppap->level) == '3' ? 'selected' : '' }}>Level 3 - Warrant with product samples & supporting data</option>
                <option value="4" {{ old('level', $ppap->level) == '4' ? 'selected' : '' }}>Level 4 - Warrant & customer defined requirements</option>
                <option value="5" {{ old('level', $ppap->level) == '5' ? 'selected' : '' }}>Level 5 - Warrant & location review data</option>
            </x-select>

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('ppap.show', $ppap) }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Update PPAP</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

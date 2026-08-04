@extends('layouts.app')

@section('title', 'Create Drawing')

@section('content')
<x-page-header title="Create Drawing">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Drawings' => route('drawings.index'), 'Create' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('drawings.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            
            <x-select id="part_id" name="part_id" label="Part" required>
                <option value="">Select Part</option>
                @foreach($parts as $part)
                    <option value="{{ $part->id }}" {{ old('part_id') == $part->id ? 'selected' : '' }}>
                        {{ $part->part_number }} - {{ $part->name }}
                    </option>
                @endforeach
            </x-select>

            <x-input id="title" name="title" label="Drawing Title" value="{{ old('title') }}" required />

            <x-input id="initial_revision" name="initial_revision" label="Initial Revision" value="{{ old('initial_revision', 'A.1') }}" required />

            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1">Drawing File (PDF, DWG, DXF)</label>
                <input type="file" name="file" required class="block w-full text-sm text-slate-400
                    file:mr-4 file:py-2 file:px-4
                    file:rounded-lg file:border-0
                    file:text-sm file:font-semibold
                    file:bg-blue-600 file:text-white
                    hover:file:bg-blue-500
                    cursor-pointer" />
                @error('file')
                    <p class="text-sm text-red-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('drawings.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Create Drawing</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

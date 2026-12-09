@extends('layouts.app')

@section('title', 'Create Drawing')

@section('content')
<x-page-header title="Create Drawing">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Drawings' => route('drawings.index'), 'Create' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    @if($errors->any())
        <div class="mb-6 p-4 bg-rose-500/10 border border-rose-500/30 rounded-xl text-rose-600 dark:text-rose-400 text-sm flex items-start space-x-3">
            <svg class="w-5 h-5 flex-shrink-0 mt-0.5 text-rose-600 dark:text-rose-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 01-18 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
            <div>
                <h4 class="font-semibold text-rose-300 mb-1">Please fix the following validation errors:</h4>
                <ul class="list-disc list-inside space-y-1 text-xs text-rose-600 dark:text-rose-400">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <x-card>
        <form action="{{ route('drawings.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            
            <x-select id="part_id" name="part_id" label="Part" :error="$errors->first('part_id')" required>
                <option value="">Select Part</option>
                @foreach($parts as $part)
                    <option value="{{ $part->id }}" {{ old('part_id', request('part_id')) == $part->id ? 'selected' : '' }}>
                        {{ $part->part_number }} - {{ $part->name }}
                    </option>
                @endforeach
            </x-select>

            <x-input 
                id="drawing_number" 
                name="drawing_number" 
                label="Drawing Number (Optional - Auto-generated if blank)" 
                value="{{ old('drawing_number') }}" 
                placeholder="e.g. DRW-99201"
                :error="$errors->first('drawing_number')" 
            />

            <x-input 
                id="title" 
                name="title" 
                label="Drawing Title" 
                value="{{ old('title') }}" 
                placeholder="e.g. Main Housing Assembly Specification"
                :error="$errors->first('title')" 
                required 
            />

            <x-input 
                id="initial_revision" 
                name="initial_revision" 
                label="Initial Revision" 
                value="{{ old('initial_revision', 'A.1') }}" 
                :error="$errors->first('initial_revision')" 
                required 
            />

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Drawing File (PDF, DWG, DXF)</label>
                <input type="file" name="file" required class="block w-full text-sm text-slate-500 dark:text-slate-400
                    file:mr-4 file:py-2 file:px-4
                    file:rounded-lg file:border-0
                    file:text-sm file:font-semibold
                    file:bg-blue-600 file:text-white
                    hover:file:bg-blue-500
                    cursor-pointer" />
                @error('file')
                    <p class="text-sm text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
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

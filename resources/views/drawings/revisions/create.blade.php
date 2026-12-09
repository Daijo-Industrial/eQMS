@extends('layouts.app')

@section('title', 'Add Drawing Revision')

@section('content')
<x-page-header title="Add Revision for {{ $drawing->title }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Drawings' => route('drawings.index'), $drawing->title => route('drawings.show', $drawing), 'New Revision' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('drawings.revisions.store', $drawing) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <x-input id="revision" name="revision" label="Revision Number (e.g. B.1)" value="{{ old('revision') }}" required />

            <x-textarea id="changes" name="changes" label="Change Description / Reason" rows="4" required>{{ old('changes') }}</x-textarea>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">New Drawing File (PDF, DWG, DXF)</label>
                <input type="file" name="file" required class="block w-full text-sm text-slate-500 dark:text-slate-400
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
                <a href="{{ route('drawings.show', $drawing) }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Upload Revision</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

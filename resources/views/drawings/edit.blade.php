@extends('layouts.app')

@section('title', 'Edit Drawing')

@section('content')
<x-page-header title="Edit Drawing: {{ $drawing->title }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Drawings' => route('drawings.index'), $drawing->title => route('drawings.show', $drawing), 'Edit' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('drawings.update', $drawing) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <x-input id="title" name="title" label="Drawing Title" value="{{ old('title', $drawing->title) }}" required />

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('drawings.show', $drawing) }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Update Drawing</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

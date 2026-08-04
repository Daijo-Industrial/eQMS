@extends('layouts.app')

@section('title', 'Edit Change Request')

@section('content')
<x-page-header title="Edit Change Request: {{ $changeRequest->title }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Change Requests' => route('change-requests.index'), $changeRequest->title => route('change-requests.show', $changeRequest), 'Edit' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('change-requests.update', $changeRequest) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <x-input id="title" name="title" label="Title" value="{{ old('title', $changeRequest->title) }}" required />

            <x-textarea id="description" name="description" label="Description" rows="5" required>{{ old('description', $changeRequest->description) }}</x-textarea>

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('change-requests.show', $changeRequest) }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Update Change Request</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

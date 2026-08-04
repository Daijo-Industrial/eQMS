@extends('layouts.app')

@section('title', 'Add DFMEA Revision')

@section('content')
<x-page-header title="Add Revision for DFMEA: {{ $dfmea->title }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['DFMEA' => route('dfmea.index'), $dfmea->title => route('dfmea.show', $dfmea), 'New Revision' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('dfmea.revisions.store', $dfmea) }}" method="POST" class="space-y-6">
            @csrf

            <x-input id="revision" name="revision" label="Revision Number" value="{{ old('revision') }}" required />
            <x-textarea id="changes" name="changes" label="Description of Changes" rows="4" required>{{ old('changes') }}</x-textarea>

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('dfmea.show', $dfmea) }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Submit Revision</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

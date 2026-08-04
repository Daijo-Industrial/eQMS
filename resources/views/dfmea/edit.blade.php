@extends('layouts.app')

@section('title', 'Edit DFMEA')

@section('content')
<x-page-header title="Edit DFMEA: {{ $dfmea->title }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['DFMEA' => route('dfmea.index'), $dfmea->title => route('dfmea.show', $dfmea), 'Edit' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('dfmea.update', $dfmea) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <x-input id="title" name="title" label="DFMEA Title" value="{{ old('title', $dfmea->title) }}" required />

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('dfmea.show', $dfmea) }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Update DFMEA</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

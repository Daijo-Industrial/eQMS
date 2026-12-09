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

            <div>
                <label for="number" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">DFMEA Document #</label>
                <x-input id="number" name="number" value="{{ old('number', $dfmea->number ?? ('DFMEA-' . str_pad($dfmea->id, 4, '0', STR_PAD_LEFT))) }}" class="w-full font-mono" />
            </div>

            <div>
                <label for="title" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">DFMEA Title / Subject</label>
                <x-input id="title" name="title" value="{{ old('title', $dfmea->title) }}" required class="w-full" />
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Description & Scope</label>
                <textarea id="description" name="description" rows="3" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm">{{ old('description', $dfmea->description) }}</textarea>
            </div>

            <div class="pt-4 flex justify-end space-x-3 border-t border-slate-200 dark:border-slate-800">
                <a href="{{ route('dfmea.show', $dfmea) }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Update DFMEA</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Edit Process Flow')

@section('content')
<x-page-header title="Edit Process Flow: {{ $processFlow->title }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Process Flows' => route('process-flows.index'), $processFlow->title => route('process-flows.show', $processFlow), 'Edit' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('process-flows.update', $processFlow) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <x-input id="title" name="title" label="Process Flow Title" value="{{ old('title', $processFlow->title) }}" required />

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('process-flows.show', $processFlow) }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Update Process Flow</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

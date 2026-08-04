@extends('layouts.app')

@section('title', 'Edit Work Instruction')

@section('content')
<x-page-header title="Edit Work Instruction: {{ $workInstruction->title }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Work Instructions' => route('work-instructions.index'), $workInstruction->title => route('work-instructions.show', $workInstruction), 'Edit' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-3xl">
    <x-card>
        <form action="{{ route('work-instructions.update', $workInstruction) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <x-input id="title" name="title" label="Title" value="{{ old('title', $workInstruction->title) }}" required />

            <x-textarea id="content" name="content" label="Instruction Content" rows="10" required>{{ old('content', $workInstruction->content) }}</x-textarea>

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('work-instructions.show', $workInstruction) }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Update Work Instruction</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

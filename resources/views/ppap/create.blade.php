@extends('layouts.app')

@section('title', 'New PPAP Package')

@section('content')
<x-page-header title="Create PPAP Package">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['PPAP' => route('ppap.index'), 'Create PPAP Package' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

@php
    $partDefaultLevels = $parts->mapWithKeys(fn ($p) => [
        $p->id => [
            'level' => $p->customer?->getDefaultSubmissionLevel() ?? 3,
            'customer' => $p->customer?->name,
        ],
    ])->all();
    $initialPartId = old('part_id', request('part_id'));
    $initialLevel = old('level', $initialPartId && isset($partDefaultLevels[$initialPartId]) ? (string) $partDefaultLevels[$initialPartId]['level'] : '');
@endphp

<div class="max-w-2xl" x-data="{
    partDefaults: @js($partDefaultLevels),
    selectedPart: '{{ $initialPartId }}',
    selectedLevel: '{{ $initialLevel }}',
    get customerHint() {
        if (!this.selectedPart || !this.partDefaults[this.selectedPart]) return '';
        const info = this.partDefaults[this.selectedPart];
        return info.customer
            ? `Customer default (${info.customer}): Level ${info.level}`
            : `No customer assigned — system default: Level ${info.level}`;
    },
    onPartChange() {
        const info = this.partDefaults[this.selectedPart];
        if (info) this.selectedLevel = String(info.level);
    }
}">
    <x-card>
        <form action="{{ route('ppap.store') }}" method="POST" class="space-y-6">
            @csrf

            <x-select id="part_id" name="part_id" label="Target Part" required x-model="selectedPart" x-on:change="onPartChange()">
                <option value="">Select Part</option>
                @foreach($parts as $part)
                    <option value="{{ $part->id }}" {{ $initialPartId == $part->id ? 'selected' : '' }}>
                        {{ $part->part_number }} - {{ $part->name }} ({{ $part->supplier->name ?? 'Internal Manufacturing' }})
                    </option>
                @endforeach
            </x-select>

            <div>
                <x-select id="level" name="level" label="Submission Level" x-model="selectedLevel">
                    <option value="">Use Customer Default</option>
                    <option value="1">Level 1 - Warrant only</option>
                    <option value="2">Level 2 - Warrant with product samples</option>
                    <option value="3">Level 3 - Warrant with product samples and data</option>
                    <option value="4">Level 4 - Warrant and other requirements</option>
                    <option value="5">Level 5 - Warrant with product samples and data (reviewed at supplier)</option>
                </x-select>
                <p x-show="customerHint" x-text="customerHint" class="mt-1.5 text-xs text-cyan-600 dark:text-cyan-400"></p>
            </div>

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('ppap.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Create PPAP Package</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

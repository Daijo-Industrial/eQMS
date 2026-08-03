@extends('layouts.app')

@section('title', 'New PPAP Package')

@section('content')
<x-page-header title="Create PPAP Package">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['PPAP' => route('ppap.index'), 'Create' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('ppap.store') ?? '#' }}" method="POST" class="space-y-6">
            @csrf
            
            <x-select id="part_id" name="part_id" label="Part">
                <option value="1">P-10029 - Widget Assembly</option>
            </x-select>
            
            <x-select id="supplier_id" name="supplier_id" label="Supplier">
                <option value="1">Supplier ABC</option>
            </x-select>
            
            <x-select id="level" name="level" label="Submission Level">
                <option value="1">Level 1 - Warrant only</option>
                <option value="2">Level 2 - Warrant with product samples</option>
                <option value="3" selected>Level 3 - Warrant with product samples and data</option>
                <option value="4">Level 4 - Warrant and other requirements</option>
                <option value="5">Level 5 - Warrant with product samples and data (reviewed at supplier)</option>
            </x-select>
            
            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('ppap.index') ?? '#' }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Create Package</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

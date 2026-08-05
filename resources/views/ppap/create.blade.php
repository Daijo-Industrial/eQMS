@extends('layouts.app')

@section('title', 'New PPAP Package')

@section('content')
<x-page-header title="Create PPAP Package">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['PPAP' => route('ppap.index'), 'Create PPAP Package' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('ppap.store') }}" method="POST" class="space-y-6">
            @csrf
            
            <x-select id="part_id" name="part_id" label="Target Part" required>
                <option value="">Select Part</option>
                @foreach($parts as $part)
                    <option value="{{ $part->id }}" {{ old('part_id', request('part_id')) == $part->id ? 'selected' : '' }}>
                        {{ $part->part_number }} - {{ $part->name }} ({{ is_object($part->status) ? $part->status->label() : ucfirst($part->status) }})
                    </option>
                @endforeach
            </x-select>
            
            <x-select id="supplier_id" name="supplier_id" label="Assigned Supplier" required>
                <option value="">Select Supplier</option>
                @foreach($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                        {{ $supplier->code }} - {{ $supplier->name }}
                    </option>
                @endforeach
            </x-select>
            
            <x-select id="level" name="level" label="Submission Level" required>
                <option value="1" {{ old('level') == '1' ? 'selected' : '' }}>Level 1 - Warrant only</option>
                <option value="2" {{ old('level') == '2' ? 'selected' : '' }}>Level 2 - Warrant with product samples</option>
                <option value="3" {{ old('level', '3') == '3' ? 'selected' : '' }}>Level 3 - Warrant with product samples and data (Default)</option>
                <option value="4" {{ old('level') == '4' ? 'selected' : '' }}>Level 4 - Warrant and other requirements</option>
                <option value="5" {{ old('level') == '5' ? 'selected' : '' }}>Level 5 - Warrant with product samples and data (reviewed at supplier)</option>
            </x-select>
            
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

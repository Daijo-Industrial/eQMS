@extends('layouts.app')

@section('title', 'Create Supplier')

@section('content')
<x-page-header title="Create Supplier">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Suppliers' => route('suppliers.index'), 'Create' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('suppliers.store') }}" method="POST" class="space-y-6">
            @csrf

            <x-input id="name" name="name" label="Supplier Name" value="{{ old('name') }}" required />

            <x-input id="code" name="code" label="Supplier Code / Vendor ID" value="{{ old('code') }}" required />

            <x-input id="contact_name" name="contact_name" label="Contact Name" value="{{ old('contact_name') }}" />

            <x-input id="email" name="email" type="email" label="Contact Email" value="{{ old('email') }}" />

            <x-select id="status" name="status" label="Status" required>
                <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
            </x-select>

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('suppliers.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Create Supplier</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Create User')

@section('content')
<x-page-header title="Create System User">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Admin Users' => route('admin.users.index'), 'Create' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-6">
            @csrf

            <x-input id="name" name="name" label="Full Name" value="{{ old('name') }}" required />

            <x-input id="email" name="email" type="email" label="Email Address" value="{{ old('email') }}" required />

            <x-select id="role" name="role" label="System Role" required>
                <option value="quality_engineer" {{ old('role') == 'quality_engineer' ? 'selected' : '' }}>Quality Engineer</option>
                <option value="engineering" {{ old('role') == 'engineering' ? 'selected' : '' }}>Engineering</option>
                <option value="production" {{ old('role') == 'production' ? 'selected' : '' }}>Production</option>
                <option value="supplier" {{ old('role') == 'supplier' ? 'selected' : '' }}>Supplier</option>
                <option value="admin" {{ old('role') == 'admin' ? 'selected' : '' }}>Administrator</option>
            </x-select>

            <x-select id="supplier_id" name="supplier_id" label="Assigned Supplier (Required for Supplier Role)">
                <option value="">— Internal / None —</option>
                @foreach($suppliers ?? [] as $supplier)
                    <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                        {{ $supplier->name }} ({{ $supplier->code }})
                    </option>
                @endforeach
            </x-select>

            <x-input id="password" name="password" type="password" label="Password" required />

            <x-input id="password_confirmation" name="password_confirmation" type="password" label="Confirm Password" required />

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('admin.users.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Create User</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

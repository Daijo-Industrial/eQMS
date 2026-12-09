@extends('layouts.app')

@section('title', 'Edit User')

@section('content')
<x-page-header title="Edit User: {{ $user->name }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Admin Users' => route('admin.users.index'), $user->name => route('admin.users.show', $user), 'Edit' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('admin.users.update', $user) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <x-input id="name" name="name" label="Full Name" value="{{ old('name', $user->name) }}" required />

            <x-input id="email" name="email" type="email" label="Email Address" value="{{ old('email', $user->email) }}" required />

            @php $currentRole = $user->roles->first()?->name ?? 'quality_engineer'; @endphp
            <x-select id="role" name="role" label="System Role" required>
                <option value="quality_engineer" {{ old('role', $currentRole) == 'quality_engineer' ? 'selected' : '' }}>Quality Engineer</option>
                <option value="engineering" {{ old('role', $currentRole) == 'engineering' ? 'selected' : '' }}>Engineering</option>
                <option value="production" {{ old('role', $currentRole) == 'production' ? 'selected' : '' }}>Production</option>
                <option value="supplier" {{ old('role', $currentRole) == 'supplier' ? 'selected' : '' }}>Supplier</option>
                <option value="admin" {{ old('role', $currentRole) == 'admin' ? 'selected' : '' }}>Administrator</option>
            </x-select>

            <x-select id="supplier_id" name="supplier_id" label="Assigned Supplier (Required for Supplier Role)">
                <option value="">— Internal / None —</option>
                @foreach($suppliers ?? [] as $supplier)
                    <option value="{{ $supplier->id }}" {{ old('supplier_id', $user->supplier_id) == $supplier->id ? 'selected' : '' }}>
                        {{ $supplier->name }} ({{ $supplier->code }})
                    </option>
                @endforeach
            </x-select>

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('admin.users.show', $user) }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Update User</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

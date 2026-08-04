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

            <x-select id="role" name="role" label="System Role" required>
                <option value="quality_engineer" {{ old('role', $user->role) == 'quality_engineer' ? 'selected' : '' }}>Quality Engineer</option>
                <option value="admin" {{ old('role', $user->role) == 'admin' ? 'selected' : '' }}>Administrator</option>
                <option value="operator" {{ old('role', $user->role) == 'operator' ? 'selected' : '' }}>Operator</option>
                <option value="viewer" {{ old('role', $user->role) == 'viewer' ? 'selected' : '' }}>Viewer</option>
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

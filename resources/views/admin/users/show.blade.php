@extends('layouts.app')

@section('title', 'User Details')

@section('content')
<x-page-header title="User: {{ $user->name }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Admin Users' => route('admin.users.index'), $user->name => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.users.edit', $user) }}#change-password">
                <x-button variant="secondary">Change Password</x-button>
            </a>
            <a href="{{ route('admin.users.edit', $user) }}">
                <x-button variant="primary">Edit User</x-button>
            </a>
        </div>
    </x-slot:actions>
</x-page-header>

<div class="space-y-6 max-w-3xl">
    <x-card header="User Profile">
        <dl class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <dt class="text-sm font-medium text-slate-500 dark:text-slate-400">Full Name</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $user->name }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500 dark:text-slate-400">Email Address</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $user->email }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500 dark:text-slate-400">System Role</dt>
                <dd class="mt-1 text-sm font-semibold uppercase text-blue-600 dark:text-blue-400">{{ $user->role ?? 'User' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500 dark:text-slate-400">Member Since</dt>
                <dd class="mt-1 text-sm text-slate-700 dark:text-slate-300">{{ $user->created_at ? $user->created_at->format('Y-m-d H:i') : 'N/A' }}</dd>
            </div>
        </dl>
    </x-card>
</div>
@endsection

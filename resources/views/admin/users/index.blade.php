@extends('layouts.app')

@section('title', 'Users Management')

@section('content')
<x-page-header title="System Users & Roles">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Admin' => null, 'Users' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('admin.users.create') }}">
            <x-button variant="primary">Add New User</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<x-card>
    <x-data-table :headers="['User Name', 'Email Address', 'Assigned Roles', 'Created Date', 'Actions']">
        @forelse($users as $user)
            <tr class="hover:bg-slate-700/30 transition-colors">
                <td class="px-6 py-4 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    {{ $user->name }}
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                    {{ $user->email }}
                </td>
                <td class="px-6 py-4 text-sm">
                    <div class="flex flex-wrap gap-1">
                        @forelse($user->roles as $role)
                            <x-badge type="info">{{ $role->display_name ?? ucfirst($role->name) }}</x-badge>
                        @empty
                            <span class="text-xs text-slate-500 italic">No Roles</span>
                        @endforelse
                    </div>
                </td>
                <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">
                    {{ $user->created_at ? $user->created_at->format('M d, Y') : 'N/A' }}
                </td>
                <td class="px-6 py-4 text-sm font-medium">
                    <div class="flex items-center gap-4">
                        <a href="{{ route('admin.users.edit', $user) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-300 font-semibold">
                            Edit Roles
                        </a>
                        <a href="{{ route('admin.users.edit', $user) }}#change-password" class="text-amber-600 dark:text-amber-400 hover:text-amber-300 font-semibold">
                            Change Password
                        </a>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                    <x-empty-state 
                        title="No Users Registered" 
                        message="Add system users and assign role permissions."
                    />
                </td>
            </tr>
        @endforelse
    </x-data-table>

    @if(isset($users) && method_exists($users, 'hasPages') && $users->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-700/50">
            {{ $users->links() }}
        </div>
    @endif
</x-card>
@endsection

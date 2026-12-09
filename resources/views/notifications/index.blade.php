@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<x-page-header title="System Notifications">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Notifications' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        @if(auth()->user() && auth()->user()->unreadNotifications->count() > 0)
            <form action="{{ route('notifications.read-all') }}" method="POST">
                @csrf
                <x-button variant="secondary" type="submit">Mark All as Read</x-button>
            </form>
        @endif
    </x-slot:actions>
</x-page-header>

<x-card>
    <div class="space-y-4">
        @forelse($notifications as $notification)
            <div class="p-4 rounded-lg border {{ $notification->read_at ? 'bg-white dark:bg-slate-900/40 border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400' : 'bg-white dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 font-medium' }} flex items-start justify-between">
                <div class="space-y-1">
                    <div class="flex items-center space-x-2">
                        <span class="text-sm font-semibold text-blue-600 dark:text-blue-400">{{ $notification->data['title'] ?? 'Notification' }}</span>
                        <span class="text-xs text-slate-500">{{ $notification->created_at ? $notification->created_at->diffForHumans() : '' }}</span>
                    </div>
                    <p class="text-sm text-slate-700 dark:text-slate-300">{{ $notification->data['message'] ?? '' }}</p>
                </div>
                <div>
                    @if(!$notification->read_at)
                        <form action="{{ route('notifications.read', $notification->id) }}" method="POST">
                            @csrf
                            <x-button variant="secondary" size="sm" type="submit">Mark Read</x-button>
                        </form>
                    @else
                        <span class="text-xs text-slate-500">Read</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="py-12 text-center text-slate-500 dark:text-slate-400">
                You have no notifications.
            </div>
        @endforelse
    </div>

    @if(method_exists($notifications, 'links'))
        <div class="mt-4">
            {{ $notifications->links() }}
        </div>
    @endif
</x-card>
@endsection

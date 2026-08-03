@props(['title', 'value', 'icon', 'color' => 'blue'])

@php
$iconBg = match($color) {
    'emerald' => 'bg-emerald-500/20 text-emerald-500',
    'amber' => 'bg-amber-500/20 text-amber-500',
    'rose' => 'bg-rose-500/20 text-rose-500',
    default => 'bg-blue-500/20 text-blue-500',
};
@endphp

<x-card class="flex items-center p-6">
    <div class="flex-1">
        <h3 class="text-sm font-medium text-slate-400">{{ $title }}</h3>
        <p class="mt-1 text-2xl font-semibold text-slate-100">{{ $value }}</p>
    </div>
    <div class="p-3 rounded-xl {{ $iconBg }}">
        {{ $icon }}
    </div>
</x-card>

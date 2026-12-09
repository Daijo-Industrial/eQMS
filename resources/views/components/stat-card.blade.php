@props(['title', 'value', 'icon', 'color' => 'blue', 'href' => null])

@php
$iconBg = match($color) {
    'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400',
    'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400',
    'rose' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400',
    'purple' => 'bg-purple-50 text-purple-600 dark:bg-purple-500/15 dark:text-purple-400',
    default => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400',
};
@endphp

<x-card class="flex items-center p-5 {{ $href ? 'hover:border-blue-400 dark:hover:border-blue-500/50 transition-all' : '' }}">
    <div class="flex-1 min-w-0">
        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 truncate">{{ $title }}</h3>
        <p class="mt-1.5 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ $value }}</p>
    </div>
    <div class="p-3 rounded-xl flex-shrink-0 {{ $iconBg }}">
        {{ $icon }}
    </div>
</x-card>

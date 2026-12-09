@props(['type' => 'info', 'message'])

@php
$classes = [
    'success' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/20',
    'error' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-500/10 dark:text-rose-400 dark:border-rose-500/20',
    'warning' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-500/10 dark:text-amber-400 dark:border-amber-500/20',
    'info' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-500/10 dark:text-blue-400 dark:border-blue-500/20',
];
$class = $classes[$type] ?? $classes['info'];
@endphp

<div {{ $attributes->merge(['class' => "p-4 mb-4 rounded-xl border text-sm font-medium transition-all duration-150 $class"]) }}>
    {{ $message }}
</div>

@props(['type' => 'info', 'message'])

@php
$classes = [
    'success' => 'bg-emerald-500/10 text-emerald-500 border-emerald-500/20',
    'error' => 'bg-rose-500/10 text-rose-500 border-rose-500/20',
    'warning' => 'bg-amber-500/10 text-amber-500 border-amber-500/20',
    'info' => 'bg-blue-500/10 text-blue-500 border-blue-500/20',
];
$class = $classes[$type] ?? $classes['info'];
@endphp

<div {{ $attributes->merge(['class' => "p-4 mb-4 rounded-xl border text-sm font-medium transition-all duration-200 $class"]) }}>
    {{ $message }}
</div>

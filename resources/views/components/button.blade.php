@props(['variant' => 'primary', 'type' => 'button'])

@php
$variants = [
    'primary' => 'bg-blue-600 hover:bg-blue-700 text-white border-transparent shadow-sm',
    'secondary' => 'bg-white hover:bg-slate-50 text-slate-700 border-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 shadow-sm',
    'danger' => 'bg-rose-600 hover:bg-rose-700 text-white border-transparent shadow-sm',
    'success' => 'bg-emerald-600 hover:bg-emerald-700 text-white border-transparent shadow-sm',
];
$class = $variants[$variant] ?? $variants['primary'];
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-white dark:focus:ring-offset-slate-950 focus:ring-blue-500 disabled:opacity-50 $class"]) }}>
    {{ $slot }}
</button>

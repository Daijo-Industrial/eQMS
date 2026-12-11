@props(['variant' => 'primary', 'type' => 'button', 'size' => 'md'])

@php
$variants = [
    'primary' => 'bg-primary-600 hover:bg-primary-700 text-white border-transparent shadow-sm',
    'secondary' => 'bg-white hover:bg-slate-50 text-slate-700 border-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 shadow-sm',
    'danger' => 'bg-rose-600 hover:bg-rose-700 text-white border-transparent shadow-sm',
    'success' => 'bg-emerald-600 hover:bg-emerald-700 text-white border-transparent shadow-sm',
    'ghost' => 'bg-transparent hover:bg-slate-100 text-slate-700 border-transparent dark:hover:bg-slate-800 dark:text-slate-200',
];
$sizes = [
    'sm' => 'px-3 py-1.5 text-xs',
    'md' => 'px-4 py-2 text-sm',
    'lg' => 'px-5 py-2.5 text-base',
];
$variantClass = $variants[$variant] ?? $variants['primary'];
$sizeClass = $sizes[$size] ?? $sizes['md'];
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-2 font-medium rounded-lg border transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-white dark:focus:ring-offset-slate-950 focus:ring-primary-500 disabled:opacity-50 $sizeClass $variantClass"]) }}>
    {{ $slot }}
</button>

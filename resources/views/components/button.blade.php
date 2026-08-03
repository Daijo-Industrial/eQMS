@props(['variant' => 'primary', 'type' => 'button'])

@php
$variants = [
    'primary' => 'bg-blue-600 hover:bg-blue-500 text-white border-transparent',
    'secondary' => 'bg-slate-700/50 hover:bg-slate-600/50 text-slate-200 border-slate-600/50',
    'danger' => 'bg-rose-600 hover:bg-rose-500 text-white border-transparent',
    'success' => 'bg-emerald-600 hover:bg-emerald-500 text-white border-transparent',
];
$class = $variants[$variant] ?? $variants['primary'];
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => "inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg border transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-slate-900 focus:ring-blue-500 $class"]) }}>
    {{ $slot }}
</button>

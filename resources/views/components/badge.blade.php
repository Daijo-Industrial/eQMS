@props(['type' => 'default'])

@php
$types = [
    'success' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
    'warning' => 'bg-amber-500/10 text-amber-400 border-amber-500/20',
    'danger' => 'bg-rose-500/10 text-rose-400 border-rose-500/20',
    'info' => 'bg-blue-500/10 text-blue-400 border-blue-500/20',
    'pending' => 'bg-purple-500/10 text-purple-400 border-purple-500/20',
    'draft' => 'bg-slate-500/10 text-slate-400 border-slate-500/20',
    'default' => 'bg-slate-700/50 text-slate-300 border-slate-600/50',
];
$class = $types[$type] ?? $types['default'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border $class"]) }}>
    {{ $slot }}
</span>

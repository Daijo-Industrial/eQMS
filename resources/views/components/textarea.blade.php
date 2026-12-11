@props(['disabled' => false, 'label' => '', 'error' => '', 'size' => 'md'])

@php
    $fieldId = $attributes->get('id');
    $fieldName = $attributes->get('name');
    $resolvedError = $error ?: ($fieldName && isset($errors) ? $errors->first($fieldName) : '');
    $errorId = $resolvedError ? ($fieldId ?: $fieldName ?: 'field') . '-error' : null;
    $isRequired = $attributes->has('required') && $attributes->get('required') !== false;

    $sizes = [
        'sm' => 'px-2.5 py-1.5 text-xs',
        'md' => 'px-3 py-2 text-sm',
        'lg' => 'px-4 py-2.5 text-base',
    ];
    $sizeClass = $sizes[$size] ?? $sizes['md'];
    $borderClass = $resolvedError
        ? 'border-rose-500 dark:border-rose-500 focus:ring-rose-500/20 focus:border-rose-500'
        : 'border-slate-300 dark:border-slate-700 focus:ring-primary-500/20 focus:border-primary-500';
@endphp

<div>
    @if($label)
        <label @if($fieldId) for="{{ $fieldId }}" @endif class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">
            {{ $label }}@if($isRequired)<span class="text-rose-500 ml-0.5" aria-hidden="true">*</span>@endif
        </label>
    @endif

    <textarea
        @disabled($disabled)
        @if($resolvedError) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
        {{ $attributes->merge(['class' => "w-full bg-white dark:bg-slate-900 border text-slate-900 dark:text-slate-100 rounded-lg focus:ring-2 block $sizeClass $borderClass placeholder-slate-400 dark:placeholder-slate-500 transition-colors"]) }}
    >{{ $slot }}</textarea>

    @if($resolvedError)
        <p id="{{ $errorId }}" class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $resolvedError }}</p>
    @endif
</div>

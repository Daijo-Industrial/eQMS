@props(['disabled' => false, 'label' => '', 'error' => ''])

<div>
    @if($label)
        <label for="{{ $attributes->get('id') }}" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">
            {{ $label }}
        </label>
    @endif

    <textarea {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 block px-3 py-2 text-sm placeholder-slate-400 dark:placeholder-slate-500 transition-colors']) !!}>{{ $slot }}</textarea>

    @if($error)
        <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $error }}</p>
    @endif
</div>

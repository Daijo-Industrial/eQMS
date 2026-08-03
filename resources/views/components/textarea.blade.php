@props(['disabled' => false, 'label' => '', 'error' => ''])

<div>
    @if($label)
        <label for="{{ $attributes->get('id') }}" class="block text-sm font-medium text-slate-300 mb-1">
            {{ $label }}
        </label>
    @endif
    
    <textarea {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'w-full bg-slate-900 border border-slate-700 text-slate-100 rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 sm:text-sm placeholder-slate-500 transition-colors duration-200']) !!}>{{ $slot }}</textarea>
    
    @if($error)
        <p class="mt-1 text-sm text-rose-500">{{ $error }}</p>
    @endif
</div>

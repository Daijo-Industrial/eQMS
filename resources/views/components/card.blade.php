@props(['header', 'compact' => false])

@php
    $padding = $compact ? 'p-4' : 'p-6';
    $headerGap = $compact ? 'mb-3 pb-3' : 'mb-4 pb-4';
@endphp

<div {{ $attributes->merge(['class' => "bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl $padding shadow-sm transition-colors"]) }}>
    @if(isset($header) || isset($action) || isset($actions))
        <div class="{{ $headerGap }} border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-4">
            <div>
                @if(isset($header))
                    @if(is_string($header))
                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ $header }}</h3>
                    @else
                        {{ $header }}
                    @endif
                @endif
            </div>
            @if(isset($action))
                <div>{{ $action }}</div>
            @elseif(isset($actions))
                <div>{{ $actions }}</div>
            @endif
        </div>
    @endif

    {{ $slot }}
</div>

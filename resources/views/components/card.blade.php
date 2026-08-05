@props(['header'])

<div {{ $attributes->merge(['class' => 'bg-slate-800/50 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6 shadow-sm']) }}>
    @if(isset($header) || isset($action) || isset($actions))
        <div class="mb-4 border-b border-slate-700/50 pb-4 flex items-center justify-between">
            <div>
                @if(isset($header))
                    @if(is_string($header))
                        <h3 class="text-base font-semibold text-slate-100">{{ $header }}</h3>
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

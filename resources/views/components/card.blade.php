<div {{ $attributes->merge(['class' => 'bg-slate-800/50 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6 shadow-sm']) }}>
    @if(isset($header))
        <div class="mb-4 border-b border-slate-700/50 pb-4">
            {{ $header }}
        </div>
    @endif
    
    {{ $slot }}
</div>

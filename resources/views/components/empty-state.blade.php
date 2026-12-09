@props(['title', 'message', 'icon' => null])

<div class="flex flex-col items-center justify-center p-12 text-center rounded-xl border border-dashed border-slate-300 dark:border-slate-700/60 bg-white/60 dark:bg-slate-900/40">
    @if($icon)
        <div class="mb-4 text-slate-400 dark:text-slate-500">
            {{ $icon }}
        </div>
    @else
        <div class="mb-4 text-slate-400 dark:text-slate-500">
            <svg class="w-12 h-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
            </svg>
        </div>
    @endif

    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ $title }}</h3>
    <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400 max-w-md">{{ $message }}</p>

    @if(isset($action))
        <div class="mt-5">
            {{ $action }}
        </div>
    @endif
</div>

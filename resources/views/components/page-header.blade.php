@props(['title'])

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6">
    <div>
        {{ $breadcrumbs ?? '' }}
        <h1 class="text-2xl font-bold text-slate-100 sm:text-3xl">{{ $title }}</h1>
        @if(isset($description))
            <p class="mt-1 text-sm text-slate-400">{{ $description }}</p>
        @endif
    </div>
    
    @if(isset($actions))
        <div class="mt-4 sm:mt-0 flex space-x-3">
            {{ $actions }}
        </div>
    @endif
</div>

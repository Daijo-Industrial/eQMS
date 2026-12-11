@extends('layouts.docs')

@section('title', $activeSection['title'])

@section('content')
@php
    $searchIndex = collect($sections)->mapWithKeys(fn ($s) => [
        $s['slug'] => $s['search_text'],
    ])->all();
    $userRoleLabel = auth()->user()?->roles?->first()?->display_name ?? 'User';
@endphp

<div
    x-data="{
        query: '',
        mobileNavOpen: false,
        index: @js($searchIndex),
        matches(slug) {
            const q = this.query.trim().toLowerCase();
            if (!q) return true;
            return (this.index[slug] || '').includes(q);
        },
        focusSearch() {
            const el = document.getElementById('docs-search-input');
            if (el) el.focus();
        }
    }"
    @keydown.window="
        if ($event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName)) {
            $event.preventDefault();
            focusSearch();
        }
    "
    class="min-h-screen flex flex-col"
>
    <!-- Sticky Top Docs Header -->
    <header class="sticky top-0 z-40 h-16 border-b border-slate-200 dark:border-slate-800 bg-white/90 dark:bg-slate-950/90 backdrop-blur">
        <div class="max-w-[90rem] mx-auto h-full px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button
                    type="button"
                    @click="mobileNavOpen = !mobileNavOpen"
                    class="lg:hidden p-2 rounded-lg text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800"
                    aria-label="Toggle documentation navigation"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <a href="{{ route('guidebook.index') }}" class="flex items-center gap-2.5 flex-shrink-0">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-primary-600 to-indigo-700 flex items-center justify-center text-white shadow-sm">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                        </svg>
                    </div>
                    <span class="font-bold tracking-tight text-slate-900 dark:text-white">eQMS <span class="text-primary-600 dark:text-primary-400 font-semibold">Docs</span></span>
                </a>

                <span class="hidden sm:inline-block text-slate-300 dark:text-slate-700">/</span>
                <a href="{{ route('dashboard') }}" class="hidden sm:inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100 transition-colors">
                    &larr; {{ $labels['back_to_app'] }}
                </a>
            </div>

            <!-- Centered Instant Search -->
            <div class="hidden md:flex flex-1 max-w-md relative">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    id="docs-search-input"
                    type="search"
                    x-model="query"
                    placeholder="{{ $labels['search_placeholder'] }}"
                    class="w-full pl-9 pr-3 py-1.5 text-sm rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500"
                >
            </div>

            <!-- Right Controls -->
            <div class="flex items-center gap-2.5 flex-shrink-0">
                <!-- EN / ID Language Switcher -->
                <div class="inline-flex items-center rounded-lg border border-slate-200 dark:border-slate-700 p-0.5 bg-slate-50 dark:bg-slate-900 text-xs font-semibold">
                    <a
                        href="{{ route('guidebook.index', ['section' => $activeSlug, 'lang' => 'en']) }}"
                        class="px-2 py-1 rounded-md transition-colors {{ $lang === 'en' ? 'bg-primary-600 text-white' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100' }}"
                    >EN</a>
                    <a
                        href="{{ route('guidebook.index', ['section' => $activeSlug, 'lang' => 'id']) }}"
                        class="px-2 py-1 rounded-md transition-colors {{ $lang === 'id' ? 'bg-primary-600 text-white' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100' }}"
                    >ID</a>
                </div>
                <x-badge type="secondary" class="hidden sm:inline-flex">{{ $userRoleLabel }}</x-badge>
                <button
                    type="button"
                    @click="$store.theme.toggle()"
                    class="p-2 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-slate-100 dark:hover:bg-slate-800 transition-colors"
                    title="Toggle dark mode"
                >
                    <svg x-show="!$store.theme.dark" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                    </svg>
                    <svg x-show="$store.theme.dark" x-cloak class="w-5 h-5 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <!-- 3-Column Documentation Body -->
    <div class="max-w-[90rem] w-full mx-auto flex-1 px-4 sm:px-6 lg:px-8 flex gap-8">
        <!-- Left Section Navigation -->
        <aside
            :class="mobileNavOpen ? 'fixed inset-y-16 left-0 z-30 w-72 bg-white dark:bg-slate-950 p-6 border-r border-slate-200 dark:border-slate-800 overflow-y-auto shadow-xl lg:shadow-none lg:static lg:p-0 lg:bg-transparent lg:border-0' : 'hidden lg:block lg:w-64 flex-shrink-0'"
        >
            <nav class="sticky top-24 py-6 space-y-6 max-h-[calc(100vh-6rem)] overflow-y-auto pr-2">
                <!-- Mobile Search -->
                <div class="md:hidden">
                    <input
                        type="search"
                        x-model="query"
                        placeholder="{{ $labels['search_mobile'] }}"
                        class="w-full px-3 py-1.5 text-sm rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900"
                    >
                </div>

                @foreach($groupedSections as $groupName => $groupItems)
                    <div>
                        <h3 class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2 px-2">
                            {{ $groupName }}
                        </h3>
                        <ul class="space-y-1">
                            @foreach($groupItems as $item)
                                <li x-show="matches('{{ $item['slug'] }}')">
                                    <a
                                        href="{{ route('guidebook.index', ['section' => $item['slug']]) }}"
                                        class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg text-sm transition-colors {{ $activeSlug === $item['slug']
                                            ? 'bg-primary-50 text-primary-700 font-semibold dark:bg-primary-500/15 dark:text-primary-300'
                                            : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-slate-100 dark:hover:bg-slate-800/70' }}"
                                    >
                                        <span class="truncate">{{ $item['title'] }}</span>
                                        @if($item['slug'] === $primaryRoleSlug)
                                            <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-500/20 flex-shrink-0">{{ $labels['you'] }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>
        </aside>

        <!-- Center Article Prose -->
        <main class="flex-1 min-w-0 py-8 lg:py-10">
            <div class="max-w-3xl mx-auto">
                <div class="flex flex-wrap items-center gap-2 mb-4">
                    <x-badge type="info">{{ $activeSection['group'] }}</x-badge>
                    @if($activeSlug === $primaryRoleSlug)
                        <x-badge type="success">{{ $labels['recommended'] }}</x-badge>
                    @endif
                </div>

                <article class="guidebook-prose text-[15px] text-slate-700 dark:text-slate-300 leading-7 space-y-4">
                    {!! $activeSection['html'] !!}
                </article>

                <!-- Prev / Next Cards -->
                <div class="mt-12 pt-6 border-t border-slate-200 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @if($prevSection)
                        <a href="{{ route('guidebook.index', ['section' => $prevSection['slug']]) }}" class="group p-4 rounded-xl border border-slate-200 dark:border-slate-800 hover:border-primary-400 dark:hover:border-primary-500 transition-colors">
                            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">&larr; {{ $labels['previous'] }}</div>
                            <div class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100 group-hover:text-primary-600 dark:group-hover:text-primary-400">{{ $prevSection['title'] }}</div>
                        </a>
                    @else
                        <div></div>
                    @endif

                    @if($nextSection)
                        <a href="{{ route('guidebook.index', ['section' => $nextSection['slug']]) }}" class="group p-4 rounded-xl border border-slate-200 dark:border-slate-800 hover:border-primary-400 dark:hover:border-primary-500 transition-colors text-right">
                            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $labels['next'] }} &rarr;</div>
                            <div class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100 group-hover:text-primary-600 dark:group-hover:text-primary-400">{{ $nextSection['title'] }}</div>
                        </a>
                    @endif
                </div>
            </div>
        </main>

        <!-- Right Sticky "On this page" TOC -->
        <aside class="hidden xl:block w-56 flex-shrink-0">
            <div class="sticky top-24 py-6 max-h-[calc(100vh-6rem)] overflow-y-auto">
                <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-3">
                    {{ $labels['on_this_page'] }}
                </h4>
                @if(!empty($toc))
                    <ul class="space-y-1.5 border-l border-slate-200 dark:border-slate-800 pl-3">
                        @foreach($toc as $heading)
                            <li>
                                <a
                                    href="#{{ $heading['id'] }}"
                                    class="block text-xs leading-5 transition-colors text-slate-600 hover:text-primary-600 dark:text-slate-400 dark:hover:text-primary-400 {{ $heading['level'] === 3 ? 'pl-3' : '' }}"
                                >
                                    {{ $heading['text'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-xs text-slate-400">{{ $labels['no_subsections'] }}</p>
                @endif
            </div>
        </aside>
    </div>
</div>

<style>
    .guidebook-prose h1 { font-size: 2rem; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 0.75rem; color: rgb(15 23 42); }
    .dark .guidebook-prose h1 { color: rgb(248 250 252); }
    .guidebook-prose h2 { font-size: 1.3rem; font-weight: 600; scroll-margin-top: 5.5rem; margin-top: 2rem; margin-bottom: 0.75rem; padding-bottom: 0.35rem; border-bottom: 1px solid rgb(226 232 240); color: rgb(15 23 42); }
    .dark .guidebook-prose h2 { border-bottom-color: rgb(30 41 59); color: rgb(241 245 249); }
    .guidebook-prose h3 { font-size: 1.05rem; font-weight: 600; scroll-margin-top: 5.5rem; margin-top: 1.25rem; margin-bottom: 0.5rem; color: rgb(30 41 59); }
    .dark .guidebook-prose h3 { color: rgb(226 232 240); }
    .guidebook-prose ul { list-style-type: disc; padding-left: 1.5rem; }
    .guidebook-prose ol { list-style-type: decimal; padding-left: 1.5rem; }
    .guidebook-prose li { margin-top: 0.35rem; margin-bottom: 0.35rem; }
    .guidebook-prose code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.82em; padding: 0.12rem 0.38rem; border-radius: 0.3rem; background: rgb(241 245 249); color: rgb(15 23 42); }
    .dark .guidebook-prose code { background: rgb(30 41 59); color: rgb(226 232 240); }
    .guidebook-prose blockquote { border-left: 3px solid rgb(var(--color-primary-500)); padding-left: 1rem; font-style: italic; color: rgb(71 85 105); background: rgb(248 250 252); padding-top: 0.5rem; padding-bottom: 0.5rem; border-radius: 0 0.5rem 0.5rem 0; }
    .dark .guidebook-prose blockquote { color: rgb(148 163 184); background: rgb(15 23 42); }
    .guidebook-prose table { width: 100%; border-collapse: collapse; margin: 1.25rem 0; font-size: 0.85rem; }
    .guidebook-prose th, .guidebook-prose td { border: 1px solid rgb(226 232 240); padding: 0.6rem 0.85rem; text-align: left; }
    .dark .guidebook-prose th, .dark .guidebook-prose td { border-color: rgb(30 41 59); }
    .guidebook-prose thead { background: rgb(248 250 252); font-weight: 600; }
    .dark .guidebook-prose thead { background: rgb(15 23 42); }
</style>
@endsection

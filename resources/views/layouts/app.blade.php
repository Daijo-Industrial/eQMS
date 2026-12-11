<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'eQMS')) - eQMS</title>

    <script>
        if (localStorage.getItem('eqms-theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>

    <style>
        [x-cloak] { display: none !important; }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    x-data
    @keydown.window.prevent.cmd.k="$store.commandPalette.toggle()"
    @keydown.window.prevent.ctrl.k="$store.commandPalette.toggle()"
    class="font-sans antialiased bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 flex h-screen overflow-hidden"
>
    <!-- Mobile Sidebar Overlay -->
    <div id="sidebar-overlay" class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-sm hidden md:hidden" onclick="toggleSidebar()"></div>

    <!-- Collapsible Role-Aware Sidebar -->
    <aside
        id="sidebar"
        :class="$store.sidebar.collapsed ? 'md:w-20' : 'md:w-64'"
        class="fixed md:static inset-y-0 left-0 z-50 w-64 bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 flex flex-col transform -translate-x-full md:translate-x-0 transition-all duration-200 flex-shrink-0"
    >
        <!-- Brand Header -->
        <div class="h-16 flex items-center justify-between px-4 border-b border-slate-200 dark:border-slate-800">
            <a href="{{ route('dashboard') }}" class="flex items-center space-x-3 min-w-0">
                <div class="w-9 h-9 bg-gradient-to-br from-blue-600 to-indigo-700 rounded-xl flex items-center justify-center shadow-sm flex-shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                    </svg>
                </div>
                <div x-show="!$store.sidebar.collapsed" class="truncate">
                    <span class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">eQMS</span>
                    <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">IATF 16949</span>
                </div>
            </a>
            <button @click="$store.sidebar.toggle()" type="button" class="hidden md:inline-flex p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition-colors" title="Toggle sidebar">
                <svg class="w-4 h-4 transition-transform" :class="$store.sidebar.collapsed ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
            </button>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
            <div x-show="!$store.sidebar.collapsed" class="mb-2 px-3 text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Overview</div>

            <x-nav-link href="{{ route('dashboard') }}" :active="request()->routeIs('dashboard')" title="Dashboard">
                <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                </svg>
                <span x-show="!$store.sidebar.collapsed" class="truncate">Dashboard</span>
            </x-nav-link>

            @if(auth()->user()?->hasAnyRole(['admin', 'engineering', 'quality_engineer']))
                <div x-show="!$store.sidebar.collapsed" class="mt-5 mb-2 px-3 text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Engineering</div>

                <x-nav-link href="{{ route('parts.index') }}" :active="request()->routeIs('parts.*')" title="Parts & Revisions">
                    <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                    </svg>
                    <span x-show="!$store.sidebar.collapsed" class="truncate">Parts & Revisions</span>
                </x-nav-link>

                <x-nav-link href="{{ route('drawings.index') }}" :active="request()->routeIs('drawings.*')" title="Drawings">
                    <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                    </svg>
                    <span x-show="!$store.sidebar.collapsed" class="truncate">Drawings</span>
                </x-nav-link>

                <x-nav-link href="{{ route('change-requests.index') }}" :active="request()->routeIs('change-requests.index') || request()->routeIs('change-requests.show') || request()->routeIs('change-requests.create') || request()->routeIs('change-requests.edit')" title="Change Requests">
                    <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12c0-1.232-.046-2.453-.138-3.662a4.006 4.006 0 00-3.7-3.7 48.678 48.678 0 00-7.324 0 4.006 4.006 0 00-3.7 3.7c-.017.22-.032.441-.046.662M19.5 12l3-3m-3 3l-3-3m-12 3c0 1.232.046 2.453.138 3.662a4.006 4.006 0 003.7 3.7 48.656 48.656 0 007.324 0 4.006 4.006 0 003.7-3.7c.017-.22.032-.441.046-.662M4.5 12l3 3m-3-3l-3 3" />
                    </svg>
                    <span x-show="!$store.sidebar.collapsed" class="truncate">Change Requests</span>
                </x-nav-link>

                <x-nav-link href="{{ route('change-requests.logbook') }}" :active="request()->routeIs('change-requests.logbook')" title="ECN Logbook">
                    <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z" />
                    </svg>
                    <span x-show="!$store.sidebar.collapsed" class="truncate">ECN Logbook</span>
                </x-nav-link>
            @endif

            @if(auth()->user()?->hasAnyRole(['admin', 'quality_engineer', 'engineering', 'production']))
                <div x-show="!$store.sidebar.collapsed" class="mt-5 mb-2 px-3 text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Quality & APQP</div>

                @if(auth()->user()?->hasRole('production') && !auth()->user()?->hasAnyRole(['admin', 'quality_engineer', 'engineering']))
                    <x-nav-link href="{{ route('parts.index') }}" :active="request()->routeIs('parts.*')" title="Released Parts">
                        <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                        </svg>
                        <span x-show="!$store.sidebar.collapsed" class="truncate">Released Parts</span>
                    </x-nav-link>
                @endif

                @if(auth()->user()?->hasAnyRole(['admin', 'quality_engineer', 'engineering']))
                    <x-nav-link href="{{ route('dfmea.index') }}" :active="request()->routeIs('dfmea.*')" title="DFMEA">
                        <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                        <span x-show="!$store.sidebar.collapsed" class="truncate">DFMEA</span>
                    </x-nav-link>
                @endif

                <x-nav-link href="{{ route('pfmea.index') }}" :active="request()->routeIs('pfmea.*')" title="PFMEA">
                    <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17l-5.384 3.178 1.42-5.98L2.6 7.966l6.088-.514L12 2l3.312 5.452 6.088.514-4.856 4.402 1.42 5.98-5.384-3.178z" />
                    </svg>
                    <span x-show="!$store.sidebar.collapsed" class="truncate">PFMEA</span>
                </x-nav-link>

                <x-nav-link href="{{ route('process-flows.index') }}" :active="request()->routeIs('process-flows.*')" title="Process Flows">
                    <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                    </svg>
                    <span x-show="!$store.sidebar.collapsed" class="truncate">Process Flows</span>
                </x-nav-link>

                <x-nav-link href="{{ route('control-plans.index') }}" :active="request()->routeIs('control-plans.*')" title="Control Plans">
                    <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.35 3.836c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15a2.25 2.25 0 012.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m8.9-4.414c.376.023.75.05 1.124.08 1.131.094 1.976 1.057 1.976 2.192V16.5A2.25 2.25 0 0118 18.75h-2.25m-7.5-10.5H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V18.75m-7.5-10.5h6.375c.621 0 1.125.504 1.125 1.125v9.375m-8.25-3l1.5 1.5 3-3.75" />
                    </svg>
                    <span x-show="!$store.sidebar.collapsed" class="truncate">Control Plans</span>
                </x-nav-link>

                <x-nav-link href="{{ route('work-instructions.index') }}" :active="request()->routeIs('work-instructions.*')" title="Work Instructions">
                    <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                    </svg>
                    <span x-show="!$store.sidebar.collapsed" class="truncate">Work Instructions</span>
                </x-nav-link>
            @endif

            @if(auth()->user()?->hasAnyRole(['admin', 'quality_engineer', 'supplier', 'engineering']))
                <div x-show="!$store.sidebar.collapsed" class="mt-5 mb-2 px-3 text-[11px] font-semibold text-slate-400 uppercase tracking-wider">PPAP & Partners</div>

                <x-nav-link href="{{ route('ppap.index') }}" :active="request()->routeIs('ppap.*')" title="Part Quality Vaults & Gaps">
                    <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                    </svg>
                    <span x-show="!$store.sidebar.collapsed" class="truncate">Part Quality Vaults & Gaps</span>
                </x-nav-link>

                @if(auth()->user()?->hasAnyRole(['admin', 'quality_engineer', 'engineering']))
                    <x-nav-link href="{{ route('customers.index') }}" :active="request()->routeIs('customers.*')" title="Customers (OEM)">
                        <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                        </svg>
                        <span x-show="!$store.sidebar.collapsed" class="truncate">Customers (OEM)</span>
                    </x-nav-link>

                    <x-nav-link href="{{ route('suppliers.index') }}" :active="request()->routeIs('suppliers.*')" title="Suppliers">
                        <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                        </svg>
                        <span x-show="!$store.sidebar.collapsed" class="truncate">Suppliers</span>
                    </x-nav-link>
                @endif

                <x-nav-link href="{{ route('supplier-submissions.index') }}" :active="request()->routeIs('supplier-submissions.*')" title="Submissions">
                    <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                    </svg>
                    <span x-show="!$store.sidebar.collapsed" class="truncate">Submissions</span>
                </x-nav-link>
            @endif

            @if(auth()->user()?->hasAnyRole(['admin', 'quality_engineer', 'engineering']))
                <div x-show="!$store.sidebar.collapsed" class="mt-5 mb-2 px-3 text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Governance</div>

                <x-nav-link href="{{ route('approvals.index') }}" :active="request()->routeIs('approvals.*')" title="Approvals">
                    <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.745 3.745 0 011.043 3.296A3.745 3.745 0 0121 12z" />
                    </svg>
                    <span x-show="!$store.sidebar.collapsed" class="truncate">Approvals</span>
                </x-nav-link>

                @if(auth()->user()?->hasAnyRole(['admin', 'quality_engineer', 'engineering']))
                    <x-nav-link href="{{ route('audit.index') }}" :active="request()->routeIs('audit.*')" title="Audit Log">
                        <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span x-show="!$store.sidebar.collapsed" class="truncate">Audit Log</span>
                    </x-nav-link>
                @endif
            @endif

            @if(auth()->user()?->isAdmin())
                <div x-show="!$store.sidebar.collapsed" class="mt-5 mb-2 px-3 text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Admin</div>

                <x-nav-link href="{{ route('admin.users.index') }}" :active="request()->routeIs('admin.users.*')" title="Users & Roles">
                    <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                    </svg>
                    <span x-show="!$store.sidebar.collapsed" class="truncate">Users & Roles</span>
                </x-nav-link>

                <x-nav-link href="{{ route('admin.workflows.index') }}" :active="request()->routeIs('admin.workflows.*')" title="Workflows">
                    <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 13.5V3.75m0 9.75a1.5 1.5 0 010 3m0-3a1.5 1.5 0 000 3m0 3.75V16.5m12-3V3.75m0 9.75a1.5 1.5 0 010 3m0-3a1.5 1.5 0 000 3m0 3.75V16.5m-6-9V3.75m0 3.75a1.5 1.5 0 010 3m0-3a1.5 1.5 0 000 3m0 9.75V10.5" />
                    </svg>
                    <span x-show="!$store.sidebar.collapsed" class="truncate">Workflows</span>
                </x-nav-link>
            @endif

            <div class="pt-4 mt-4 border-t border-slate-200 dark:border-slate-800/80">
                <x-nav-link href="{{ route('guidebook.index') }}" :active="request()->routeIs('guidebook.*')" title="User Guidebook" target="_blank" rel="noopener">
                    <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                    </svg>
                    <span x-show="!$store.sidebar.collapsed" class="truncate">Guidebook</span>
                </x-nav-link>
            </div>
        </nav>

        <!-- Sidebar User Footer -->
        <div class="border-t border-slate-200 dark:border-slate-800 p-3.5">
            <div class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-gradient-to-br from-blue-600 to-indigo-600 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0">
                    {{ auth()->user() ? strtoupper(substr(auth()->user()->name, 0, 1)) : '?' }}
                </div>
                <div x-show="!$store.sidebar.collapsed" class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-slate-900 dark:text-slate-100 truncate">{{ auth()->user()?->name ?? 'Guest' }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ auth()->user()?->roles?->pluck('display_name')->implode(', ') ?: (auth()->user()?->email ?? '') }}</p>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Content Column -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Command Bar -->
        <header class="relative z-30 h-16 bg-white/90 dark:bg-slate-900/90 backdrop-blur-sm border-b border-slate-200 dark:border-slate-800 flex items-center justify-between px-4 sm:px-6 flex-shrink-0">
            <div class="flex items-center space-x-3 min-w-0">
                <button onclick="toggleSidebar()" class="md:hidden p-2 rounded-lg text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800 transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
                <h1 class="text-lg font-semibold text-slate-900 dark:text-slate-100 truncate">@yield('title')</h1>
            </div>

            <div class="flex items-center space-x-2 sm:space-x-3">
                <!-- Global Search Trigger (Cmd/Ctrl+K) -->
                <button
                    @click="$store.commandPalette.toggle()"
                    type="button"
                    class="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 text-xs font-medium text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200/70 dark:hover:bg-slate-700/70 border border-slate-200 dark:border-slate-700 rounded-lg transition-colors"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <span>Quick Search...</span>
                    <kbd class="px-1.5 py-0.5 text-[10px] font-mono bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded">⌘K</kbd>
                </button>

                <!-- Theme Toggle -->
                <button
                    @click="$store.theme.toggle()"
                    type="button"
                    class="p-2 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-slate-100 dark:hover:bg-slate-800 transition-colors"
                    title="Toggle Light / Dark mode"
                >
                    <svg x-show="!$store.theme.dark" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                    </svg>
                    <svg x-show="$store.theme.dark" x-cloak class="w-5 h-5 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                    </svg>
                </button>

                <!-- Guidebook Help -->
                <a href="{{ route('guidebook.index') }}" target="_blank" rel="noopener" class="p-2 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-slate-100 dark:hover:bg-slate-800 transition-colors" title="User Guidebook">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z" />
                    </svg>
                </a>

                <!-- Notifications -->
                <a href="{{ route('notifications.index') }}" class="relative p-2 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-slate-100 dark:hover:bg-slate-800 transition-colors" title="Notifications">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>
                    @php
                        try {
                            $unreadCount = auth()->check() ? auth()->user()->unreadNotifications()->count() : 0;
                        } catch (\Throwable $e) {
                            $unreadCount = 0;
                        }
                    @endphp
                    @if($unreadCount > 0)
                        <span class="absolute top-1 right-1 w-4 h-4 bg-blue-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center">
                            {{ $unreadCount }}
                        </span>
                    @endif
                </a>

                <!-- User Dropdown -->
                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                    <button @click="open = !open" type="button" class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-sm font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800 transition-colors focus:outline-none">
                        <span class="hidden sm:inline">{{ auth()->user()?->name ?? 'Guest' }}</span>
                        <svg class="w-4 h-4 transition-transform duration-150" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                        </svg>
                    </button>
                    <div
                        x-show="open"
                        x-cloak
                        x-transition
                        class="absolute right-0 mt-2 w-48 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-lg py-1 z-50"
                    >
                        <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">Profile</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-rose-600 dark:text-rose-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">Log Out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- Flash Messages -->
        @if(session('success'))
            <div class="mx-6 mt-4 px-4 py-3 bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-xl text-emerald-800 dark:text-emerald-400 text-sm flex items-center justify-between shadow-sm" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" x-transition>
                <div class="flex items-center gap-2 font-medium">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
                <button @click="show = false" class="text-emerald-600 dark:text-emerald-400 hover:opacity-75 text-lg leading-none">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div class="mx-6 mt-4 px-4 py-3 bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 rounded-xl text-rose-800 dark:text-rose-400 text-sm flex items-center justify-between shadow-sm" x-data="{ show: true }" x-show="show" x-transition>
                <div class="flex items-center gap-2 font-medium">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button @click="show = false" class="text-rose-600 dark:text-rose-400 hover:opacity-75 text-lg leading-none">&times;</button>
            </div>
        @endif

        @if(session('warning'))
            <div class="mx-6 mt-4 px-4 py-3 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl text-amber-800 dark:text-amber-400 text-sm flex items-center justify-between shadow-sm" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" x-transition>
                <div class="flex items-center gap-2 font-medium">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                    <span>{{ session('warning') }}</span>
                </div>
                <button @click="show = false" class="text-amber-600 dark:text-amber-400 hover:opacity-75 text-lg leading-none">&times;</button>
            </div>
        @endif

        <!-- Page Content -->
        <main class="flex-1 overflow-y-auto p-4 sm:p-6">
            @yield('content')
            {{ $slot ?? '' }}
        </main>
    </div>

    <!-- Global Command Palette Modal (Cmd/Ctrl+K) -->
    <div
        x-show="$store.commandPalette.open"
        x-cloak
        @keydown.escape.window="$store.commandPalette.open = false"
        class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-20 bg-slate-900/50 backdrop-blur-sm flex items-start justify-center"
        @click.self="$store.commandPalette.open = false"
    >
        <div class="w-full max-w-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
            <div class="flex items-center px-4 border-b border-slate-200 dark:border-slate-800">
                <svg class="w-5 h-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    x-model="$store.commandPalette.query"
                    @input="$store.commandPalette.search()"
                    type="text"
                    placeholder="Search Parts, Drawings, ECNs, PPAPs..."
                    class="w-full bg-transparent border-0 focus:ring-0 px-3 py-3.5 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400"
                    autofocus
                >
                <button @click="$store.commandPalette.open = false" class="text-xs text-slate-400 hover:text-slate-600 px-1.5 py-0.5 border border-slate-200 dark:border-slate-700 rounded">ESC</button>
            </div>
            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                <template x-if="$store.commandPalette.loading">
                    <div class="p-4 text-xs text-slate-500 text-center">Searching eQMS records...</div>
                </template>
                <template x-if="!$store.commandPalette.loading && $store.commandPalette.query.length >= 2 && $store.commandPalette.results.length === 0">
                    <div class="p-6 text-xs text-slate-500 text-center">No matching Parts, Drawings, ECNs, or PPAPs found.</div>
                </template>
                <template x-for="item in $store.commandPalette.results" :key="item.url">
                    <a :href="item.url" class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-800/70 transition-colors">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-slate-900 dark:text-slate-100 truncate" x-text="item.title"></p>
                            <p class="text-xs text-slate-500 dark:text-slate-400" x-text="item.subtitle"></p>
                        </div>
                        <span class="ml-3 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider rounded-full bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400" x-text="item.type"></span>
                    </a>
                </template>
            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        }
    </script>
    @stack('scripts')
</body>
</html>

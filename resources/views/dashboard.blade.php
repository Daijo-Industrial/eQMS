@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <x-page-header title="Dashboard Overview">
        <x-slot:breadcrumbs>
            <x-breadcrumbs :links="['Dashboard' => null]" />
        </x-slot:breadcrumbs>
        <x-slot:actions>
            <a href="{{ route('parts.create') }}">
                <x-button variant="primary">
                    <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    New Part
                </x-button>
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Stats Row -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <x-stat-card title="Total Parts" value="{{ number_format($kpis['total_parts'] ?? 0) }}" color="blue">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
            </x-slot:icon>
        </x-stat-card>
        
        <x-stat-card title="Pending Approvals" value="{{ number_format($kpis['pending_approvals'] ?? 0) }}" color="amber">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </x-slot:icon>
        </x-stat-card>
        
        <x-stat-card title="Active Change Requests" value="{{ number_format($kpis['active_change_requests'] ?? 0) }}" color="rose">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
            </x-slot:icon>
        </x-stat-card>
        
        @php
            $ppapTotal = is_iterable($kpis['ppap_status'] ?? null) ? array_sum($kpis['ppap_status']->toArray()) : 0;
        @endphp
        <x-stat-card title="PPAP Packages" value="{{ number_format($ppapTotal) }}" color="emerald">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    <!-- Main Content Columns -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Audit & Recent Activity Feed -->
        <div class="lg:col-span-2">
            <x-card>
                <x-slot:header>
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-slate-100">Recent Audit Activity</h2>
                        <a href="{{ route('audit.index') }}" class="text-xs text-blue-400 hover:underline">View All Logs</a>
                    </div>
                </x-slot:header>
                
                <div class="space-y-4">
                    @forelse($recentAudits as $audit)
                        <div class="flex items-start space-x-3 p-3 rounded-xl bg-slate-800/40 border border-slate-700/30 hover:border-slate-600/50 transition-colors">
                            <div class="w-2.5 h-2.5 mt-1.5 rounded-full flex-shrink-0 
                                {{ $audit->action === 'created' ? 'bg-emerald-500' : ($audit->action === 'updated' ? 'bg-blue-500' : 'bg-amber-500') }}">
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <p class="text-sm text-slate-200 font-medium truncate">
                                        <span class="text-slate-400 font-normal">{{ $audit->user_name ?? 'System' }}</span>
                                        <span class="capitalize text-blue-400 font-semibold">{{ $audit->action }}</span>
                                        <span>{{ class_basename($audit->entity_type) }}</span>
                                        @if($audit->revision)
                                            <span class="text-xs font-mono text-slate-400">({{ $audit->revision }})</span>
                                        @endif
                                    </p>
                                    <span class="text-xs text-slate-500 flex-shrink-0 ml-2">
                                        {{ $audit->created_at ? $audit->created_at->diffForHumans() : '' }}
                                    </span>
                                </div>
                                @if($audit->reason)
                                    <p class="text-xs text-slate-400 mt-1 italic truncate">{{ $audit->reason }}</p>
                                @endif
                            </div>
                        </div>
                    @empty
                        <x-empty-state 
                            title="No Activity Logged" 
                            message="Audit events will appear here automatically as quality records are created or updated."
                        />
                    @endforelse
                </div>
            </x-card>
        </div>

        <!-- Quick Access & Pending Action Items -->
        <div class="space-y-6">
            <x-card>
                <x-slot:header>
                    <h2 class="text-lg font-semibold text-slate-100">Quality Workflow Quick Links</h2>
                </x-slot:header>
                <div class="space-y-3">
                    <a href="{{ route('approvals.index') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-800/60 hover:bg-slate-800 text-slate-200 transition-colors border border-slate-700/40">
                        <div class="flex items-center space-x-3">
                            <div class="p-2 bg-amber-500/20 text-amber-400 rounded-lg">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </div>
                            <span class="text-sm font-medium">Pending Approvals</span>
                        </div>
                        <x-badge type="warning">{{ $kpis['pending_approvals'] ?? 0 }}</x-badge>
                    </a>

                    <a href="{{ route('change-requests.index') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-800/60 hover:bg-slate-800 text-slate-200 transition-colors border border-slate-700/40">
                        <div class="flex items-center space-x-3">
                            <div class="p-2 bg-rose-500/20 text-rose-400 rounded-lg">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                            </div>
                            <span class="text-sm font-medium">Open Change Requests</span>
                        </div>
                        <x-badge type="danger">{{ $kpis['active_change_requests'] ?? 0 }}</x-badge>
                    </a>

                    <a href="{{ route('ppap.index') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-800/60 hover:bg-slate-800 text-slate-200 transition-colors border border-slate-700/40">
                        <div class="flex items-center space-x-3">
                            <div class="p-2 bg-emerald-500/20 text-emerald-400 rounded-lg">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            </div>
                            <span class="text-sm font-medium">PPAP Packages</span>
                        </div>
                        <x-badge type="success">{{ $ppapTotal }}</x-badge>
                    </a>
                </div>
            </x-card>
        </div>
    </div>
</div>
@endsection

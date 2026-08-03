@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">
    <!-- Stats Row -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <x-stat-card title="Total Parts" value="1,248" color="blue">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
            </x-slot:icon>
        </x-stat-card>
        
        <x-stat-card title="Pending Approvals" value="24" color="amber">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </x-slot:icon>
        </x-stat-card>
        
        <x-stat-card title="Active Change Requests" value="12" color="rose">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
            </x-slot:icon>
        </x-stat-card>
        
        <x-stat-card title="PPAP Packages" value="86" color="emerald">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    <!-- Main Columns -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Recent Activity -->
        <div class="lg:col-span-2">
            <x-card>
                <x-slot:header>
                    <h2 class="text-lg font-semibold text-slate-100">Recent Activity</h2>
                </x-slot:header>
                
                <div class="space-y-4">
                    <!-- Placeholder activity items -->
                    <div class="flex gap-4">
                        <div class="w-2 h-2 mt-2 rounded-full bg-blue-500"></div>
                        <div>
                            <p class="text-sm text-slate-200">PPAP Package <span class="font-medium">PKG-2023-089</span> submitted by Supplier XYZ</p>
                            <p class="text-xs text-slate-500">2 hours ago</p>
                        </div>
                    </div>
                </div>
            </x-card>
        </div>

        <!-- Action Items -->
        <div class="space-y-6">
            <x-card>
                <x-slot:header>
                    <h2 class="text-lg font-semibold text-slate-100">Production Release Blockers</h2>
                </x-slot:header>
                <x-empty-state 
                    title="No Blockers" 
                    message="All critical path items are cleared for current releases."
                />
            </x-card>
        </div>
    </div>
</div>
@endsection

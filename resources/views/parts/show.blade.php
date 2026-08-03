@extends('layouts.app')

@section('title', 'Part Details')

@section('content')
<x-page-header title="Part: P-10029">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Parts' => route('parts.index'), 'P-10029' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('parts.edit', 1) }}">
            <x-button variant="secondary">Edit Part</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
    <div class="lg:col-span-1 space-y-6">
        <x-card header="Part Information">
            <dl class="space-y-4">
                <div>
                    <dt class="text-sm font-medium text-slate-400">Name</dt>
                    <dd class="mt-1 text-sm text-slate-100">Widget Assembly</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-400">Status</dt>
                    <dd class="mt-1"><x-badge type="success">Active</x-badge></dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-400">Revision</dt>
                    <dd class="mt-1 text-sm text-slate-100">B.1</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-400">Owner</dt>
                    <dd class="mt-1 text-sm text-slate-100">John Doe</dd>
                </div>
            </dl>
        </x-card>
    </div>
    
    <div class="lg:col-span-3 space-y-6">
        <x-card>
            <div class="border-b border-slate-700/50">
                <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                    <a href="#" class="border-blue-500 text-blue-500 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">Overview</a>
                    <a href="#" class="border-transparent text-slate-400 hover:text-slate-300 hover:border-slate-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">Drawings</a>
                    <a href="#" class="border-transparent text-slate-400 hover:text-slate-300 hover:border-slate-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">DFMEA</a>
                    <a href="#" class="border-transparent text-slate-400 hover:text-slate-300 hover:border-slate-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">PFMEA</a>
                    <a href="#" class="border-transparent text-slate-400 hover:text-slate-300 hover:border-slate-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">Control Plans</a>
                    <a href="#" class="border-transparent text-slate-400 hover:text-slate-300 hover:border-slate-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">PPAP</a>
                </nav>
            </div>
            
            <div class="mt-6">
                <h3 class="text-lg font-medium text-slate-100 mb-4">Linked Documents</h3>
                <x-empty-state title="No linked documents" message="This part doesn't have any documents linked yet." />
            </div>
        </x-card>
    </div>
</div>
@endsection

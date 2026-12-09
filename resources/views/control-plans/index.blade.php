@extends('layouts.app')

@section('title', 'Control Plans')

@section('content')
<x-page-header title="Quality Control Plans (CP)">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Control Plans' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('control-plans.create') }}">
            <x-button variant="primary">New Control Plan</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<x-card>
    <x-data-table :headers="['Control Plan Code / Title', 'Associated Part', 'Revision', 'Status', 'Actions']">
        @forelse($controlPlans as $plan)
            <tr class="hover:bg-slate-700/30 transition-colors">
                <td class="px-6 py-4 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <a href="{{ route('control-plans.show', $plan) }}" class="text-blue-600 dark:text-blue-400 hover:underline block">
                        {{ $plan->plan_number ?? ('CP-' . str_pad($plan->id, 4, '0', STR_PAD_LEFT)) }}
                    </a>
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-normal truncate block max-w-xs" title="{{ $plan->title ?? '' }}">
                        {{ $plan->title ?? 'Production Control Plan' }}
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                    @if($plan->part)
                        <a href="{{ route('parts.show', $plan->part) }}" class="text-slate-800 dark:text-slate-200 hover:text-blue-400 font-medium">
                            {{ $plan->part->part_number }}
                        </a>
                        <span class="text-xs text-slate-500 block truncate max-w-xs">{{ $plan->part->name }}</span>
                    @else
                        <span class="text-slate-500 italic">No Part</span>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono">
                    {{ $plan->revision ?? 'A.1' }}
                </td>
                <td class="px-6 py-4 text-sm">
                    @php $planStatus = is_object($plan->status) ? $plan->status->value : ($plan->status ?? ''); @endphp
                    @if($planStatus === 'active' || $planStatus === 'approved')
                        <x-badge type="success">Active</x-badge>
                    @elseif($planStatus === 'outdated')
                        <x-badge type="danger">Outdated</x-badge>
                    @elseif($planStatus === 'review_required')
                        <x-badge type="warning">Review Required</x-badge>
                    @else
                        <x-badge type="info">{{ is_object($plan->status) ? $plan->status->label() : ucfirst($plan->status ?? 'Draft') }}</x-badge>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm font-medium">
                    <a href="{{ route('control-plans.show', $plan) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-300 font-semibold">
                        View Plan
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                    <x-empty-state 
                        title="No Control Plans Found" 
                        message="Create a control plan to document inspection methods and reaction plans."
                    />
                </td>
            </tr>
        @endforelse
    </x-data-table>

    @if(isset($controlPlans) && method_exists($controlPlans, 'hasPages') && $controlPlans->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-700/50">
            {{ $controlPlans->links() }}
        </div>
    @endif
</x-card>
@endsection

@extends('layouts.app')

@section('title', 'Control Plan: ' . $controlPlan->title)

@section('content')
<x-page-header :title="'Control Plan: ' . $controlPlan->title">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Control Plans' => route('control-plans.index'), $controlPlan->title => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('control-plans.edit', $controlPlan) }}">
            <x-button variant="primary">Edit Control Plan</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

{{-- APQP Pipeline Traceability Navigation --}}
<x-apqp-pipeline :part="$controlPlan->part" currentStage="control_plan" />

{{-- Approval Rejection Warning Banner --}}
<x-rejection-banner :approvable="$controlPlan" />

<div class="space-y-6">
    <x-card header="Control Plan Information & APQP Traceability">
        <dl class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Part Number</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-100">
                    <a href="{{ route('parts.show', $controlPlan->part) }}" class="text-blue-400 hover:underline">
                        {{ $controlPlan->part->part_number ?? 'N/A' }}
                    </a>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Upstream PFMEA</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-100">
                    @if($controlPlan->pfmea)
                        <a href="{{ route('pfmea.show', $controlPlan->pfmea) }}" class="text-purple-400 hover:underline">
                            {{ $controlPlan->pfmea->title }}
                        </a>
                    @else
                        <span class="text-slate-500 italic">None Linked</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Upstream Process Flow</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-100">
                    @if($controlPlan->processFlow)
                        <a href="{{ route('process-flows.show', $controlPlan->processFlow) }}" class="text-sky-400 hover:underline">
                            {{ $controlPlan->processFlow->title }}
                        </a>
                    @else
                        <span class="text-slate-500 italic">None Linked</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Type / Phase</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-200 capitalize">{{ str_replace('_', ' ', $controlPlan->type ?? 'Production') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Revision</dt>
                <dd class="mt-1 text-sm font-semibold font-mono text-slate-100">{{ $controlPlan->revision }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Document Status</dt>
                <dd class="mt-1 text-sm">
                    <x-badge :type="is_object($controlPlan->status) ? $controlPlan->status->badgeType() : 'info'">
                        {{ is_object($controlPlan->status) ? $controlPlan->status->label() : ucfirst($controlPlan->status) }}
                    </x-badge>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Effective Date</dt>
                <dd class="mt-1 text-sm text-slate-300">{{ $controlPlan->effective_date ? $controlPlan->effective_date->format('Y-m-d') : 'Immediate' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Owner</dt>
                <dd class="mt-1 text-sm text-slate-300">{{ $controlPlan->owner->name ?? 'System' }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card header="Process Characteristics & Control Methods">
        <x-data-table :headers="['Operation', 'Characteristic', 'Specification / Tolerance', 'Evaluation Method', 'Sample Freq.', 'Control Method', 'Reaction Plan']">
            @php
                $rows = is_array($controlPlan->content) ? $controlPlan->content : json_decode($controlPlan->content ?? '[]', true);
            @endphp
            @forelse($rows as $row)
                <tr>
                    <td class="px-6 py-4 text-sm font-semibold text-emerald-400">{{ $row['operation'] ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-100 font-medium">{{ $row['characteristic'] ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-300 font-mono">{{ $row['specification'] ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-300">{{ $row['method'] ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-400">{{ $row['frequency'] ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-300 font-mono">{{ $row['control_method'] ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-amber-300 text-xs max-w-xs">{{ $row['reaction_plan'] ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-6 py-8 text-center text-slate-400">
                        No control plan items configured yet.
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-card>

    {{-- Linked Downstream Work Instructions --}}
    <x-card header="Linked Downstream Work Instructions">
        <x-data-table :headers="['Title', 'Revision', 'Status', 'Shopfloor Lock', 'Action']">
            @forelse($controlPlan->workInstructions as $wi)
                <tr>
                    <td class="px-6 py-4 text-sm font-semibold text-slate-100">{{ $wi->title }}</td>
                    <td class="px-6 py-4 text-sm font-mono text-slate-300">Rev {{ $wi->revision }}</td>
                    <td class="px-6 py-4 text-sm">
                        <x-badge :type="is_object($wi->status) ? $wi->status->badgeType() : 'info'">
                            {{ is_object($wi->status) ? $wi->status->label() : ucfirst($wi->status) }}
                        </x-badge>
                    </td>
                    <td class="px-6 py-4 text-sm">
                        @if($wi->locked)
                            <x-badge type="danger">Locked (Shopfloor)</x-badge>
                        @else
                            <x-badge type="success">Unlocked</x-badge>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm">
                        <a href="{{ route('work-instructions.show', $wi) }}" class="text-blue-400 hover:underline">View Instruction</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-6 py-6 text-center text-slate-400 text-sm">
                        No work instructions linked to this control plan yet.
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-card>
</div>
@endsection

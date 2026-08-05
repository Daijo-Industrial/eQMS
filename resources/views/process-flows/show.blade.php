@extends('layouts.app')

@section('title', 'Process Flow: ' . $processFlow->title)

@section('content')
<x-page-header :title="'Process Flow: ' . $processFlow->title">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Process Flows' => route('process-flows.index'), $processFlow->title => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('process-flows.edit', $processFlow) }}">
            <x-button variant="primary">Edit Process Flow</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

{{-- APQP Pipeline Traceability Navigation --}}
<x-apqp-pipeline :part="$processFlow->part" currentStage="process_flow" />

<div class="space-y-6">
    <x-card header="Process Flow Overview">
        <dl class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Part Number</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-100">
                    <a href="{{ route('parts.show', $processFlow->part) }}" class="text-blue-400 hover:underline">
                        {{ $processFlow->part->part_number ?? 'N/A' }}
                    </a>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Revision</dt>
                <dd class="mt-1 text-sm font-semibold font-mono text-slate-100">{{ $processFlow->revision }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Status</dt>
                <dd class="mt-1 text-sm">
                    <x-badge :type="is_object($processFlow->status) ? $processFlow->status->badgeType() : 'info'">
                        {{ is_object($processFlow->status) ? $processFlow->status->label() : ucfirst($processFlow->status) }}
                    </x-badge>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Owner</dt>
                <dd class="mt-1 text-sm text-slate-300">{{ $processFlow->owner->name ?? 'System' }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card header="Manufacturing Operation Steps & Sequence">
        <x-data-table :headers="['Step #', 'Operation Name', 'Step Type']">
            @php
                $steps = is_array($processFlow->content) ? $processFlow->content : json_decode($processFlow->content ?? '[]', true);
            @endphp
            @forelse($steps as $step)
                <tr>
                    <td class="px-6 py-4 text-sm font-mono font-bold text-sky-400">#{{ $step['step'] ?? $loop->iteration }}</td>
                    <td class="px-6 py-4 text-sm font-semibold text-slate-100">{{ $step['operation'] ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm">
                        <x-badge type="info">{{ strtoupper($step['type'] ?? 'OPERATION') }}</x-badge>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="px-6 py-8 text-center text-slate-400">
                        No operation steps configured for this process flow yet.
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-card>
</div>
@endsection

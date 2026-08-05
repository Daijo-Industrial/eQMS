@extends('layouts.app')

@section('title', 'Work Instruction: ' . $workInstruction->title)

@section('content')
<x-page-header :title="'Work Instruction: ' . $workInstruction->title">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Work Instructions' => route('work-instructions.index'), $workInstruction->title => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <div class="flex space-x-2">
            @if($workInstruction->locked)
                <form action="{{ route('work-instructions.unlock', $workInstruction) }}" method="POST">
                    @csrf
                    <x-button variant="secondary" type="submit">Unlock Instruction</x-button>
                </form>
            @else
                <form action="{{ route('work-instructions.lock', $workInstruction) }}" method="POST">
                    @csrf
                    <x-button variant="secondary" type="submit">Lock Instruction</x-button>
                </form>
                <a href="{{ route('work-instructions.edit', $workInstruction) }}">
                    <x-button variant="primary">Edit Instruction</x-button>
                </a>
            @endif
        </div>
    </x-slot:actions>
</x-page-header>

{{-- APQP Pipeline Traceability Navigation --}}
<x-apqp-pipeline :part="$workInstruction->part" currentStage="work_instruction" />

{{-- Approval Rejection Warning Banner --}}
<x-rejection-banner :approvable="$workInstruction" />

<div class="space-y-6">
    <x-card header="Work Instruction Overview & Traceability">
        <dl class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Part Number</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-100">
                    <a href="{{ route('parts.show', $workInstruction->part) }}" class="text-blue-400 hover:underline">
                        {{ $workInstruction->part->part_number ?? 'N/A' }}
                    </a>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Upstream Control Plan</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-100">
                    @if($workInstruction->controlPlan)
                        <a href="{{ route('control-plans.show', $workInstruction->controlPlan) }}" class="text-emerald-400 hover:underline">
                            {{ $workInstruction->controlPlan->title }}
                        </a>
                    @else
                        <span class="text-slate-500 italic">None Linked</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Revision</dt>
                <dd class="mt-1 text-sm font-semibold font-mono text-slate-100">{{ $workInstruction->revision }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Shopfloor Status</dt>
                <dd class="mt-1 text-sm">
                    @if($workInstruction->locked)
                        <x-badge type="danger">Locked (Shopfloor Blocked)</x-badge>
                    @else
                        <x-badge :type="is_object($workInstruction->status) ? $workInstruction->status->badgeType() : 'success'">
                            {{ is_object($workInstruction->status) ? $workInstruction->status->label() : ucfirst($workInstruction->status) }}
                        </x-badge>
                    @endif
                </dd>
            </div>
        </dl>

        @if($workInstruction->locked && $workInstruction->locked_reason)
            <div class="mt-4 p-3 bg-rose-500/10 border border-rose-500/30 rounded-lg text-rose-300 text-xs flex items-center gap-2">
                <svg class="w-4 h-4 text-rose-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span><strong>Lock Reason:</strong> {{ $workInstruction->locked_reason }}</span>
            </div>
        @endif
    </x-card>

    <x-card header="Operator Work Instructions & Procedures">
        <div class="bg-slate-900 border border-slate-700/50 rounded-xl p-6 text-slate-200 text-sm whitespace-pre-line leading-relaxed font-mono">
            {{ $workInstruction->content }}
        </div>
    </x-card>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Work Instruction: ' . $workInstruction->title)

@section('content')
<x-page-header :title="'Work Instruction: ' . $workInstruction->title">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Work Instructions' => route('work-instructions.index'), $workInstruction->title => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <div class="flex space-x-2">
            @if(!$workInstruction->locked)
                <x-button variant="secondary" x-data x-on:click="$dispatch('open-modal', 'add-sop-modal')">
                    + Add SOP Step
                </x-button>
                <form action="{{ route('work-instructions.lock', $workInstruction) }}" method="POST">
                    @csrf
                    <x-button variant="secondary" type="submit">Lock Instruction</x-button>
                </form>
                <a href="{{ route('work-instructions.edit', $workInstruction) }}">
                    <x-button variant="primary">Edit Instruction</x-button>
                </a>
            @else
                <form action="{{ route('work-instructions.unlock', $workInstruction) }}" method="POST">
                    @csrf
                    <x-button variant="secondary" type="submit">Unlock Instruction</x-button>
                </form>
            @endif
        </div>
    </x-slot:actions>
</x-page-header>

{{-- APQP Pipeline Traceability Navigation --}}
<x-apqp-pipeline :part="$workInstruction->part" currentStage="work_instruction" />

{{-- Approval Rejection Warning Banner --}}
<x-rejection-banner :approvable="$workInstruction" />

@if($workInstruction->locked)
    <div class="p-4 mb-6 rounded-xl border-2 border-rose-500 bg-rose-50 dark:bg-rose-500/15 text-rose-900 dark:text-rose-200 flex items-start gap-3 shadow-sm">
        <svg class="w-6 h-6 text-rose-600 dark:text-rose-400 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
        </svg>
        <div>
            <h3 class="text-sm font-bold uppercase tracking-wider text-rose-700 dark:text-rose-300">LOCKED — DO NOT USE ON SHOPFLOOR</h3>
            <p class="text-xs mt-1">{{ $workInstruction->locked_reason ?? 'This Work Instruction is locked due to an upstream engineering change or pending review.' }}</p>
        </div>
    </div>
@endif

<div class="space-y-6">
    <x-card header="Work Instruction Overview & Traceability">
        <dl class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Part Number</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <a href="{{ route('parts.show', $workInstruction->part) }}" class="text-blue-600 dark:text-blue-400 hover:underline">
                        {{ $workInstruction->part->part_number ?? 'N/A' }}
                    </a>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Upstream Control Plan</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    @if($workInstruction->controlPlan)
                        <a href="{{ route('control-plans.show', $workInstruction->controlPlan) }}" class="text-emerald-600 dark:text-emerald-400 hover:underline">
                            {{ $workInstruction->controlPlan->title }}
                        </a>
                    @else
                        <span class="text-slate-500 italic">None Linked</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Revision</dt>
                <dd class="mt-1 text-sm font-semibold font-mono text-slate-900 dark:text-slate-100">{{ $workInstruction->revision }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Shopfloor Lock State</dt>
                <dd class="mt-1 text-sm">
                    @if($workInstruction->locked)
                        <x-badge type="danger">Locked (Shopfloor Safe)</x-badge>
                    @else
                        <x-badge type="success">Unlocked (Authoring Mode)</x-badge>
                    @endif
                </dd>
            </div>
        </dl>
    </x-card>

    <x-card header="Standard Operating Procedure (SOP) Steps">
        <x-slot:action>
            @if(!$workInstruction->locked)
                <x-button variant="secondary" class="text-xs" x-data x-on:click="$dispatch('open-modal', 'add-sop-modal')">
                    + Add SOP Step
                </x-button>
            @endif
        </x-slot:action>

        <x-data-table :headers="['Step #', 'Task Title', 'Procedure Instructions', 'Safety & PPE', 'Quality Check Method']">
            @php
                $rawContent = $workInstruction->content;
                $sopSteps = is_array($rawContent) ? $rawContent : json_decode($rawContent ?? '[]', true);
            @endphp
            @if(is_array($sopSteps) && count($sopSteps) > 0 && isset($sopSteps[0]['step_number']))
                @foreach($sopSteps as $step)
                    <tr>
                        <td class="px-6 py-4 text-sm font-mono font-bold text-rose-600 dark:text-rose-400">{{ $step['step_number'] ?? '—' }}</td>
                        <td class="px-6 py-4 text-sm text-slate-900 dark:text-slate-100 font-medium">{{ $step['title'] ?? '—' }}</td>
                        <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 whitespace-pre-line max-w-sm">{{ $step['procedure'] ?? '—' }}</td>
                        <td class="px-6 py-4 text-sm text-amber-300 text-xs">{{ $step['safety_notes'] ?? 'Standard Safety Gloves & Glasses' }}</td>
                        <td class="px-6 py-4 text-sm text-emerald-300 text-xs font-mono">{{ $step['quality_check'] ?? 'Visual Inspection' }}</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="5" class="px-6 py-6 text-slate-800 dark:text-slate-200 text-sm whitespace-pre-line">
                        @if(is_string($rawContent) && !empty($rawContent))
                            {{ $rawContent }}
                        @else
                            <div class="text-center text-slate-500 dark:text-slate-400">
                                No SOP steps configured yet. Click <strong>+ Add SOP Step</strong> to build operator instructions.
                            </div>
                        @endif
                    </td>
                </tr>
            @endif
        </x-data-table>
    </x-card>
</div>

<!-- Add SOP Step Modal -->
@if(!$workInstruction->locked)
<x-modal name="add-sop-modal" title="Add Shopfloor SOP Step">
    <form action="{{ route('work-instructions.steps.store', $workInstruction) }}" method="POST" class="p-6 space-y-4">
        @csrf
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="step_number" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Step Number *</label>
                <x-input id="step_number" name="step_number" required placeholder="e.g. Step 01" class="w-full" />
            </div>
            <div>
                <label for="title" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Task Title *</label>
                <x-input id="title" name="title" required placeholder="e.g. Inspect Part Dimensions & Deburr Edge" class="w-full" />
            </div>
        </div>

        <div>
            <label for="procedure" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Detailed Procedure Instructions *</label>
            <textarea id="procedure" name="procedure" rows="3" required placeholder="1. Position part on fixture...\n2. Check inner bore using plug gage..." class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500"></textarea>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="safety_notes" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Safety & PPE Precautions</label>
                <x-input id="safety_notes" name="safety_notes" placeholder="e.g. Wear cut-resistant gloves & safety glasses" class="w-full" />
            </div>
            <div>
                <label for="quality_check" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Quality Check / Gage Method</label>
                <x-input id="quality_check" name="quality_check" placeholder="e.g. Air Plug Gage 50.00mm (Pass/Fail)" class="w-full" />
            </div>
        </div>

        <div class="pt-4 flex justify-end space-x-3 border-t border-slate-200 dark:border-slate-700">
            <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'add-sop-modal')">Cancel</x-button>
            <x-button type="submit" variant="primary">Save SOP Step</x-button>
        </div>
    </form>
</x-modal>
@endif
@endsection

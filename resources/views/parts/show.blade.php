@extends('layouts.app')

@section('title', 'Part Details')

@section('content')
<x-page-header title="Part: {{ $part->part_number }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Parts' => route('parts.index'), $part->part_number => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        @php $statusVal = $part->status instanceof \App\Enums\PartStatus ? $part->status->value : (string)$part->status; @endphp
        @if($statusVal === 'draft' || $statusVal === 'review_required')
            <a href="{{ route('parts.edit', $part) }}">
                <x-button variant="secondary">Edit Part</x-button>
            </a>
            <x-button type="button" variant="primary" onclick="openApprovalModal()">
                <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                </svg>
                Submit for Approval
            </x-button>
        @elseif($statusVal === 'active')
            <a href="{{ route('change-requests.create', ['entity_type' => 'Part', 'entity_id' => $part->id]) }}">
                <x-button variant="primary">
                    <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                    </svg>
                    Request ECR
                </x-button>
            </a>
        @endif
    </x-slot:actions>
</x-page-header>

{{-- APQP Pipeline Traceability Navigation --}}
<x-apqp-pipeline :part="$part" currentStage="part" />

{{-- Approval Rejection Warning Banner --}}
<x-rejection-banner :approvable="$part" />

<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
    {{-- Left Column (1/4 Width): Part Overview & Readiness --}}
    <div class="lg:col-span-1 space-y-6">
        <x-card header="Part Information">
            <dl class="space-y-4">
                <div>
                    <dt class="text-sm font-medium text-slate-400">Part Number</dt>
                    <dd class="mt-1 text-base font-semibold text-slate-100">{{ $part->part_number }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-400">Name</dt>
                    <dd class="mt-1 text-sm text-slate-200">{{ $part->name }}</dd>
                </div>
                @if($part->model)
                <div>
                    <dt class="text-sm font-medium text-slate-400">Model / Program</dt>
                    <dd class="mt-1 text-sm font-medium text-blue-400">{{ $part->model }}</dd>
                </div>
                @endif
                <div>
                    <dt class="text-sm font-medium text-slate-400">Status</dt>
                    <dd class="mt-1">
                        @if($statusVal === 'active' || $statusVal === 'released')
                            <x-badge type="success">Active</x-badge>
                        @elseif($statusVal === 'pending_approval')
                            <x-badge type="secondary">Pending Approval</x-badge>
                        @elseif($statusVal === 'review_required')
                            <x-badge type="warning">Review Required</x-badge>
                        @elseif($statusVal === 'rejected')
                            <x-badge type="danger">Rejected</x-badge>
                        @elseif($statusVal === 'obsolete')
                            <x-badge type="danger">Obsolete</x-badge>
                        @else
                            <x-badge type="info">Draft</x-badge>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-400">Revision</dt>
                    <dd class="mt-1 text-sm font-mono text-slate-100">{{ $part->revision }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-400">Owner</dt>
                    <dd class="mt-1 text-sm text-slate-300">{{ $part->owner->name ?? 'System / Unassigned' }}</dd>
                </div>
                @if($part->customer || $part->customer_part_number)
                <div class="p-3 rounded-lg bg-slate-900/60 border border-slate-800 space-y-2">
                    <div>
                        <dt class="text-xs font-medium text-slate-400">OEM Customer Account</dt>
                        <dd class="mt-0.5 text-sm font-semibold text-slate-200">
                            @if($part->customer)
                                <a href="{{ route('customers.show', $part->customer) }}" class="text-blue-400 hover:underline">
                                    {{ $part->customer->name }} ({{ $part->customer->code }})
                                </a>
                            @else
                                <span class="text-slate-500 italic">Unassigned</span>
                            @endif
                        </dd>
                    </div>
                    @if($part->customer_part_number)
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Customer Part #</dt>
                        <dd class="mt-0.5 text-sm font-mono text-cyan-400 font-bold">{{ $part->customer_part_number }}</dd>
                    </div>
                    @endif
                </div>
                @endif
                @if($part->description)
                <div>
                    <dt class="text-sm font-medium text-slate-400">Description</dt>
                    <dd class="mt-1 text-sm text-slate-300 whitespace-pre-line">{{ $part->description }}</dd>
                </div>
                @endif
            </dl>
        </x-card>

        {{-- APQP Release Readiness Progress Meter --}}
        <x-apqp-progress-meter :part="$part" />
    </div>
    
    {{-- Right Column (3/4 Width): Clean Tabbed Workplace --}}
    @php
        $totalDocsCount = $part->drawings->count() + $part->dfmeas->count() + $part->pfmeas->count() + $part->processFlows->count() + $part->controlPlans->count() + $part->workInstructions->count() + $part->ppapPackages->count();
    @endphp

    <div class="lg:col-span-3" x-data="{ mainTab: 'docs', docSubTab: 'all' }">
        <!-- Main Navigation Tabs Header -->
        <div class="flex items-center space-x-2 border-b border-slate-700/60 pb-3 mb-6">
            <button type="button" @click="mainTab = 'docs'"
                :class="mainTab === 'docs' ? 'bg-blue-600 text-white shadow-md' : 'bg-slate-800 text-slate-400 hover:text-slate-200 hover:bg-slate-700/60'"
                class="px-4 py-2.5 rounded-xl text-sm font-semibold transition-all flex items-center space-x-2">
                <span>📁 Quality Documentation</span>
                <span class="px-2 py-0.5 text-xs rounded-full bg-slate-900/60 font-mono">{{ $totalDocsCount }}</span>
            </button>

            <button type="button" @click="mainTab = 'characteristics'"
                :class="mainTab === 'characteristics' ? 'bg-blue-600 text-white shadow-md' : 'bg-slate-800 text-slate-400 hover:text-slate-200 hover:bg-slate-700/60'"
                class="px-4 py-2.5 rounded-xl text-sm font-semibold transition-all flex items-center space-x-2">
                <span>📐 Key Characteristics (KPC)</span>
                <span class="px-2 py-0.5 text-xs rounded-full bg-slate-900/60 font-mono">{{ $part->characteristics->count() }}</span>
            </button>
        </div>

        <!-- TAB 1: Quality Documentation -->
        <div x-show="mainTab === 'docs'" class="space-y-6">
            <x-card header="APQP Quality Documentation Matrix">
                <!-- Document Sub-Filter Pills -->
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3 mb-6">
                    <button type="button" @click="docSubTab = 'all'" :class="docSubTab === 'all' ? 'bg-blue-600/20 border-blue-500 text-blue-400' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:bg-slate-700/50'" class="p-3 rounded-lg border text-left transition-all focus:outline-none">
                        <p class="text-xs uppercase font-semibold">All Docs</p>
                        <p class="text-xl font-bold text-slate-100 mt-1">{{ $totalDocsCount }}</p>
                    </button>
                    <button type="button" @click="docSubTab = 'drawings'" :class="docSubTab === 'drawings' ? 'bg-blue-600/20 border-blue-500 text-blue-400' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:bg-slate-700/50'" class="p-3 rounded-lg border text-left transition-all focus:outline-none">
                        <p class="text-xs uppercase font-semibold">Drawings</p>
                        <p class="text-xl font-bold text-slate-100 mt-1">{{ $part->drawings->count() }}</p>
                    </button>
                    <button type="button" @click="docSubTab = 'dfmea'" :class="docSubTab === 'dfmea' ? 'bg-blue-600/20 border-blue-500 text-blue-400' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:bg-slate-700/50'" class="p-3 rounded-lg border text-left transition-all focus:outline-none">
                        <p class="text-xs uppercase font-semibold">DFMEAs</p>
                        <p class="text-xl font-bold text-slate-100 mt-1">{{ $part->dfmeas->count() }}</p>
                    </button>
                    <button type="button" @click="docSubTab = 'pfmea'" :class="docSubTab === 'pfmea' ? 'bg-blue-600/20 border-blue-500 text-blue-400' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:bg-slate-700/50'" class="p-3 rounded-lg border text-left transition-all focus:outline-none">
                        <p class="text-xs uppercase font-semibold">PFMEAs</p>
                        <p class="text-xl font-bold text-slate-100 mt-1">{{ $part->pfmeas->count() }}</p>
                    </button>
                    <button type="button" @click="docSubTab = 'control_plans'" :class="docSubTab === 'control_plans' ? 'bg-blue-600/20 border-blue-500 text-blue-400' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:bg-slate-700/50'" class="p-3 rounded-lg border text-left transition-all focus:outline-none">
                        <p class="text-xs uppercase font-semibold">Control Plans</p>
                        <p class="text-xl font-bold text-slate-100 mt-1">{{ $part->controlPlans->count() }}</p>
                    </button>
                    <button type="button" @click="docSubTab = 'work_instructions'" :class="docSubTab === 'work_instructions' ? 'bg-blue-600/20 border-blue-500 text-blue-400' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:bg-slate-700/50'" class="p-3 rounded-lg border text-left transition-all focus:outline-none">
                        <p class="text-xs uppercase font-semibold">Instructions</p>
                        <p class="text-xl font-bold text-slate-100 mt-1">{{ $part->workInstructions->count() }}</p>
                    </button>
                    <button type="button" @click="docSubTab = 'ppap'" :class="docSubTab === 'ppap' ? 'bg-blue-600/20 border-blue-500 text-blue-400' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:bg-slate-700/50'" class="p-3 rounded-lg border text-left transition-all focus:outline-none">
                        <p class="text-xs uppercase font-semibold">PPAP</p>
                        <p class="text-xl font-bold text-slate-100 mt-1">{{ $part->ppapPackages->count() }}</p>
                    </button>
                </div>

                <!-- Document Table -->
                <x-data-table :headers="['Pillar Type', 'Document Title / Number', 'Revision / Status', 'Action']">
                    @php $hasDocs = false; @endphp

                    @foreach($part->drawings as $drw)
                        @php $hasDocs = true; @endphp
                        <tr x-show="docSubTab === 'all' || docSubTab === 'drawings'" class="hover:bg-slate-700/30 transition-colors">
                            <td class="px-6 py-4 text-xs font-semibold uppercase text-blue-400">Drawing</td>
                            <td class="px-6 py-4 text-sm font-medium text-slate-100">{{ $drw->drawing_number }} - {{ $drw->title }}</td>
                            <td class="px-6 py-4 text-sm">
                                <x-badge :type="is_object($drw->status) ? $drw->status->badgeType() : 'info'">
                                    {{ is_object($drw->status) ? $drw->status->label() : ucfirst($drw->status) }}
                                </x-badge>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <a href="{{ route('drawings.show', $drw) }}" class="text-blue-400 hover:underline text-xs font-medium">View Drawing &rarr;</a>
                            </td>
                        </tr>
                    @endforeach

                    @foreach($part->dfmeas as $dfmea)
                        @php $hasDocs = true; @endphp
                        <tr x-show="docSubTab === 'all' || docSubTab === 'dfmea'" class="hover:bg-slate-700/30 transition-colors">
                            <td class="px-6 py-4 text-xs font-semibold uppercase text-purple-400">DFMEA</td>
                            <td class="px-6 py-4 text-sm font-medium text-slate-100">{{ $dfmea->title }}</td>
                            <td class="px-6 py-4 text-sm">
                                <x-badge :type="is_object($dfmea->status) ? $dfmea->status->badgeType() : 'info'">
                                    {{ is_object($dfmea->status) ? $dfmea->status->label() : ucfirst($dfmea->status) }}
                                </x-badge>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <a href="{{ route('dfmea.show', $dfmea) }}" class="text-blue-400 hover:underline text-xs font-medium">View DFMEA &rarr;</a>
                            </td>
                        </tr>
                    @endforeach

                    @foreach($part->pfmeas as $pfmea)
                        @php $hasDocs = true; @endphp
                        <tr x-show="docSubTab === 'all' || docSubTab === 'pfmea'" class="hover:bg-slate-700/30 transition-colors">
                            <td class="px-6 py-4 text-xs font-semibold uppercase text-amber-400">PFMEA</td>
                            <td class="px-6 py-4 text-sm font-medium text-slate-100">{{ $pfmea->title }}</td>
                            <td class="px-6 py-4 text-sm">
                                <x-badge :type="is_object($pfmea->status) ? $pfmea->status->badgeType() : 'info'">
                                    {{ is_object($pfmea->status) ? $pfmea->status->label() : ucfirst($pfmea->status) }}
                                </x-badge>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <a href="{{ route('pfmea.show', $pfmea) }}" class="text-blue-400 hover:underline text-xs font-medium">View PFMEA &rarr;</a>
                            </td>
                        </tr>
                    @endforeach

                    @foreach($part->processFlows as $flow)
                        @php $hasDocs = true; @endphp
                        <tr x-show="docSubTab === 'all' || docSubTab === 'process_flows'" class="hover:bg-slate-700/30 transition-colors">
                            <td class="px-6 py-4 text-xs font-semibold uppercase text-cyan-400">Process Flow</td>
                            <td class="px-6 py-4 text-sm font-medium text-slate-100">{{ $flow->title }}</td>
                            <td class="px-6 py-4 text-sm">
                                <span class="font-mono text-xs text-slate-300 mr-2">Rev {{ $flow->revision }}</span>
                                <x-badge :type="is_object($flow->status) ? $flow->status->badgeType() : 'info'">
                                    {{ is_object($flow->status) ? $flow->status->label() : ucfirst($flow->status) }}
                                </x-badge>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <a href="{{ route('process-flows.show', $flow) }}" class="text-blue-400 hover:underline text-xs font-medium">View Process Flow &rarr;</a>
                            </td>
                        </tr>
                    @endforeach

                    @foreach($part->controlPlans as $cp)
                        @php $hasDocs = true; @endphp
                        <tr x-show="docSubTab === 'all' || docSubTab === 'control_plans'" class="hover:bg-slate-700/30 transition-colors">
                            <td class="px-6 py-4 text-xs font-semibold uppercase text-emerald-400">Control Plan</td>
                            <td class="px-6 py-4 text-sm font-medium text-slate-100">{{ $cp->title }}</td>
                            <td class="px-6 py-4 text-sm">
                                <span class="font-mono text-xs text-slate-300 mr-2">Rev {{ $cp->revision }}</span>
                                <x-badge :type="is_object($cp->status) ? $cp->status->badgeType() : 'info'">
                                    {{ is_object($cp->status) ? $cp->status->label() : ucfirst($cp->status) }}
                                </x-badge>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <a href="{{ route('control-plans.show', $cp) }}" class="text-blue-400 hover:underline text-xs font-medium">View Control Plan &rarr;</a>
                            </td>
                        </tr>
                    @endforeach

                    @foreach($part->workInstructions as $wi)
                        @php $hasDocs = true; @endphp
                        <tr x-show="docSubTab === 'all' || docSubTab === 'work_instructions'" class="hover:bg-slate-700/30 transition-colors">
                            <td class="px-6 py-4 text-xs font-semibold uppercase text-rose-400">Work Instruction</td>
                            <td class="px-6 py-4 text-sm font-medium text-slate-100">{{ $wi->title }}</td>
                            <td class="px-6 py-4 text-sm">
                                <span class="font-mono text-xs text-slate-300 mr-2">Rev {{ $wi->revision }}</span>
                                @if($wi->locked)
                                    <x-badge type="danger">Locked (Shopfloor)</x-badge>
                                @else
                                    <x-badge :type="is_object($wi->status) ? $wi->status->badgeType() : 'info'">
                                        {{ is_object($wi->status) ? $wi->status->label() : ucfirst($wi->status) }}
                                    </x-badge>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <a href="{{ route('work-instructions.show', $wi) }}" class="text-blue-400 hover:underline text-xs font-medium">View Instruction &rarr;</a>
                            </td>
                        </tr>
                    @endforeach

                    @foreach($part->ppapPackages as $ppap)
                        @php $hasDocs = true; @endphp
                        <tr x-show="docSubTab === 'all' || docSubTab === 'ppap'" class="hover:bg-slate-700/30 transition-colors">
                            <td class="px-6 py-4 text-xs font-semibold uppercase text-indigo-400">PPAP Package</td>
                            <td class="px-6 py-4 text-sm font-medium text-slate-100">Level {{ $ppap->level }} Submission</td>
                            <td class="px-6 py-4 text-sm">
                                <x-badge :type="is_object($ppap->status) ? $ppap->status->badgeType() : 'info'">
                                    {{ is_object($ppap->status) ? $ppap->status->label() : ucfirst($ppap->status) }}
                                </x-badge>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <a href="{{ route('ppap.show', $ppap) }}" class="text-blue-400 hover:underline text-xs font-medium">View PPAP &rarr;</a>
                            </td>
                        </tr>
                    @endforeach

                    <tr x-show="docSubTab === 'all' && !{{ $hasDocs ? 'true' : 'false' }}">
                        <td colspan="4" class="px-6 py-8 text-center text-slate-400">
                            <div class="space-y-3">
                                <p class="text-sm">No quality documentation has been created for this part yet.</p>
                                @if($statusVal !== 'rejected' && $statusVal !== 'pending_approval')
                                    <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                                        <a href="{{ route('drawings.create', ['part_id' => $part->id]) }}">
                                            <x-button variant="secondary" class="text-xs">+ Add Drawing</x-button>
                                        </a>
                                        <a href="{{ route('dfmea.create', ['part_id' => $part->id]) }}">
                                            <x-button variant="secondary" class="text-xs">+ Add DFMEA</x-button>
                                        </a>
                                        <a href="{{ route('pfmea.create', ['part_id' => $part->id]) }}">
                                            <x-button variant="secondary" class="text-xs">+ Add PFMEA</x-button>
                                        </a>
                                        <a href="{{ route('control-plans.create', ['part_id' => $part->id]) }}">
                                            <x-button variant="secondary" class="text-xs">+ Add Control Plan</x-button>
                                        </a>
                                    </div>
                                @else
                                    <p class="text-xs text-rose-400 font-semibold pt-1">Part is currently in {{ ucfirst(str_replace('_', ' ', $statusVal)) }} status. Click "Re-Open as Draft" to unlock document creation.</p>
                                @endif
                            </div>
                        </td>
                    </tr>
                    <tr x-show="docSubTab === 'drawings' && {{ $part->drawings->count() }} === 0">
                        <td colspan="4" class="px-6 py-6 text-center text-slate-400">
                            <p class="text-xs mb-3">No Engineering Drawings created for this part yet.</p>
                            @if($statusVal !== 'rejected' && $statusVal !== 'pending_approval')
                                <a href="{{ route('drawings.create', ['part_id' => $part->id]) }}">
                                    <x-button variant="secondary" class="text-xs">+ Add Drawing for Part</x-button>
                                </a>
                            @else
                                <span class="text-xs text-rose-400 italic">Locked (Part {{ ucfirst(str_replace('_', ' ', $statusVal)) }})</span>
                            @endif
                        </td>
                    </tr>
                    <tr x-show="docSubTab === 'dfmea' && {{ $part->dfmeas->count() }} === 0">
                        <td colspan="4" class="px-6 py-6 text-center text-slate-400">
                            <p class="text-xs mb-3">No Design FMEAs created for this part yet.</p>
                            @if($statusVal !== 'rejected' && $statusVal !== 'pending_approval')
                                <a href="{{ route('dfmea.create', ['part_id' => $part->id]) }}">
                                    <x-button variant="secondary" class="text-xs">+ Add DFMEA for Part</x-button>
                                </a>
                            @else
                                <span class="text-xs text-rose-400 italic">Locked (Part {{ ucfirst(str_replace('_', ' ', $statusVal)) }})</span>
                            @endif
                        </td>
                    </tr>
                    <tr x-show="docSubTab === 'pfmea' && {{ $part->pfmeas->count() }} === 0">
                        <td colspan="4" class="px-6 py-6 text-center text-slate-400">
                            <p class="text-xs mb-3">No Process FMEAs created for this part yet.</p>
                            @if($statusVal !== 'rejected' && $statusVal !== 'pending_approval')
                                <a href="{{ route('pfmea.create', ['part_id' => $part->id]) }}">
                                    <x-button variant="secondary" class="text-xs">+ Add PFMEA for Part</x-button>
                                </a>
                            @else
                                <span class="text-xs text-rose-400 italic">Locked (Part {{ ucfirst(str_replace('_', ' ', $statusVal)) }})</span>
                            @endif
                        </td>
                    </tr>
                    <tr x-show="docSubTab === 'control_plans' && {{ $part->controlPlans->count() }} === 0">
                        <td colspan="4" class="px-6 py-6 text-center text-slate-400">
                            <p class="text-xs mb-3">No Control Plans created for this part yet.</p>
                            @if($statusVal !== 'rejected' && $statusVal !== 'pending_approval')
                                <a href="{{ route('control-plans.create', ['part_id' => $part->id]) }}">
                                    <x-button variant="secondary" class="text-xs">+ Add Control Plan for Part</x-button>
                                </a>
                            @else
                                <span class="text-xs text-rose-400 italic">Locked (Part {{ ucfirst(str_replace('_', ' ', $statusVal)) }})</span>
                            @endif
                        </td>
                    </tr>
                    <tr x-show="docSubTab === 'work_instructions' && {{ $part->workInstructions->count() }} === 0">
                        <td colspan="4" class="px-6 py-6 text-center text-slate-400">
                            <p class="text-xs mb-3">No Work Instructions created for this part yet.</p>
                            @if($statusVal !== 'rejected' && $statusVal !== 'pending_approval')
                                <a href="{{ route('work-instructions.create', ['part_id' => $part->id]) }}">
                                    <x-button variant="secondary" class="text-xs">+ Add Instruction for Part</x-button>
                                </a>
                            @else
                                <span class="text-xs text-rose-400 italic">Locked (Part {{ ucfirst(str_replace('_', ' ', $statusVal)) }})</span>
                            @endif
                        </td>
                    </tr>
                    <tr x-show="docSubTab === 'ppap' && {{ $part->ppapPackages->count() }} === 0">
                        <td colspan="4" class="px-6 py-6 text-center text-slate-400">
                            <p class="text-xs mb-3">No PPAP Package created for this part yet.</p>
                            @if($statusVal !== 'rejected' && $statusVal !== 'pending_approval')
                                <a href="{{ route('ppap.create', ['part_id' => $part->id]) }}">
                                    <x-button variant="secondary" class="text-xs">+ Add PPAP Package for Part</x-button>
                                </a>
                            @else
                                <span class="text-xs text-rose-400 italic">Locked (Part {{ ucfirst(str_replace('_', ' ', $statusVal)) }})</span>
                            @endif
                        </td>
                    </tr>
                </x-data-table>
            </x-card>
        </div>

        <!-- TAB 2: Key Characteristics (KPC/KCC) -->
        <div x-show="mainTab === 'characteristics'" class="space-y-6">
            <x-card header="Key Product Characteristics (KCC / KPC)">
                <x-data-table :headers="['#', 'Characteristic / Feature', 'Classification', 'Specification', 'Tolerance', 'Measurement Method']">
                    @forelse($part->characteristics as $index => $char)
                        <tr class="hover:bg-slate-700/30 transition-colors">
                            <td class="px-6 py-4 text-sm font-mono text-slate-400">
                                {{ $char->number ?? ($index + 1) }}
                            </td>
                            <td class="px-6 py-4 text-sm font-semibold text-slate-100">
                                {{ $char->name }}
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @if($char->type === 'key' || $char->is_critical)
                                    <x-badge type="danger">Key / Critical (KPC)</x-badge>
                                @else
                                    <x-badge type="info">Standard</x-badge>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm font-mono text-slate-200">
                                {{ $char->specification ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 text-sm font-mono text-slate-200">
                                {{ $char->tolerance ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-300">
                                {{ $char->measurement_method ?? 'Visual / Caliper' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-slate-400">
                                No product characteristics recorded for this part yet. Add characteristics via the associated Drawing.
                            </td>
                        </tr>
                    @endforelse
                </x-data-table>
            </x-card>
        </div>
    </div>
</div>

{{-- ============================================================
     Submit for Approval Modal
     ============================================================ --}}
<div id="approval-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 backdrop-blur-sm p-4"
     role="dialog" aria-modal="true">

    <div class="w-full max-w-2xl bg-slate-900 border border-blue-500/40 rounded-2xl shadow-2xl p-6 space-y-5">
        <div class="flex items-center gap-3 border-b border-slate-700/50 pb-4">
            <div class="flex-shrink-0 w-10 h-10 rounded-full bg-blue-500/20 flex items-center justify-center">
                <svg class="w-5 h-5 text-blue-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-semibold text-slate-100">Submit Part for Approval</h2>
                <p class="text-xs text-slate-400 mt-0.5">Review readiness before requesting production release</p>
            </div>
        </div>

        <div class="space-y-4">
            <p class="text-sm text-slate-300">
                You are about to submit <strong class="text-slate-100 font-mono">{{ $part->part_number }}</strong> for formal review. 
                Before submission, please check if the part meets the expected Production Part Approval Process (PPAP) / APQP documentation standards.
            </p>

            <div class="grid grid-cols-2 gap-4">
                {{-- APQP Readiness Summary --}}
                <div class="bg-slate-800/60 border border-slate-700/50 rounded-xl p-4">
                    <h3 class="text-xs font-semibold uppercase text-slate-400 mb-3 tracking-wider">Current Documentation</h3>
                    <ul class="space-y-2 text-sm text-slate-300">
                        <li class="flex justify-between"><span>Drawings</span> <span class="font-bold {{ $part->drawings->count() > 0 ? 'text-emerald-400' : 'text-slate-500' }}">{{ $part->drawings->count() }}</span></li>
                        <li class="flex justify-between"><span>DFMEAs</span> <span class="font-bold {{ $part->dfmeas->count() > 0 ? 'text-emerald-400' : 'text-slate-500' }}">{{ $part->dfmeas->count() }}</span></li>
                        <li class="flex justify-between"><span>PFMEAs</span> <span class="font-bold {{ $part->pfmeas->count() > 0 ? 'text-emerald-400' : 'text-slate-500' }}">{{ $part->pfmeas->count() }}</span></li>
                        <li class="flex justify-between"><span>Control Plans</span> <span class="font-bold {{ $part->controlPlans->count() > 0 ? 'text-emerald-400' : 'text-slate-500' }}">{{ $part->controlPlans->count() }}</span></li>
                        <li class="flex justify-between"><span>Work Instructions</span> <span class="font-bold {{ $part->workInstructions->count() > 0 ? 'text-emerald-400' : 'text-slate-500' }}">{{ $part->workInstructions->count() }}</span></li>
                        <li class="flex justify-between"><span>PPAP Packages</span> <span class="font-bold {{ $part->ppapPackages->count() > 0 ? 'text-emerald-400' : 'text-slate-500' }}">{{ $part->ppapPackages->count() }}</span></li>
                    </ul>
                </div>

                {{-- Recommended Minimums --}}
                <div class="bg-blue-900/10 border border-blue-500/20 rounded-xl p-4">
                    <h3 class="text-xs font-semibold uppercase text-blue-400 mb-3 tracking-wider">Typical Production Minimums</h3>
                    <ul class="space-y-2 text-sm text-slate-300">
                        <li class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-blue-400 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            <span>At least 1 Approved Drawing</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-blue-400 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            <span>Approved PFMEA & Control Plan</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-blue-400 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            <span>Submitted PPAP Package</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-blue-400 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            <span>Identified Key Characteristics</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="text-xs text-amber-300/80 bg-amber-500/10 border border-amber-500/20 rounded-lg p-3">
                <span class="font-semibold text-amber-300">Note:</span> Submitting will change the part status to <strong>Pending Approval</strong> and lock it from further edits until a decision is made.
            </div>
        </div>

        <form action="{{ route('parts.request-approval', $part) }}" method="POST">
            @csrf
            <div class="flex gap-3 pt-4 border-t border-slate-700/50">
                <button type="button" onclick="closeApprovalModal()"
                    class="flex-1 px-4 py-2 rounded-lg bg-slate-700 text-slate-300 text-sm font-medium hover:bg-slate-600 transition-colors">
                    Cancel
                </button>
                <button type="submit"
                    class="flex-1 px-4 py-2 rounded-lg text-sm font-semibold bg-blue-600 text-white transition-all hover:bg-blue-500">
                    Confirm & Submit for Approval
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function openApprovalModal() {
    const modal = document.getElementById('approval-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeApprovalModal() {
    const modal = document.getElementById('approval-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

document.getElementById('approval-modal').addEventListener('click', function(e) {
    if (e.target === this) closeApprovalModal();
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeApprovalModal();
});
</script>
@endpush
@endsection

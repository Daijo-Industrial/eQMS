@extends('layouts.app')

@section('title', 'Part Details')

@section('content')
<x-page-header title="Part: {{ $part->part_number }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Parts' => route('parts.index'), $part->part_number => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        @if($part->status === 'draft' || $part->status === 'review_required')
            <a href="{{ route('parts.edit', $part) }}">
                <x-button variant="secondary">Edit Part</x-button>
            </a>
            <form action="{{ route('parts.request-approval', $part) }}" method="POST" class="inline">
                @csrf
                <x-button type="submit" variant="primary">
                    <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                    </svg>
                    Submit for Approval
                </x-button>
            </form>
        @else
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

<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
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
                <div>
                    <dt class="text-sm font-medium text-slate-400">Status</dt>
                    <dd class="mt-1">
                        @if($part->status === 'active' || $part->status === 'released')
                            <x-badge type="success">Active</x-badge>
                        @elseif($part->status === 'pending_approval')
                            <x-badge type="warning">Pending Approval</x-badge>
                        @elseif($part->status === 'review_required')
                            <x-badge type="warning">Review Required</x-badge>
                        @elseif($part->status === 'obsolete')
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
                @if($part->description)
                <div>
                    <dt class="text-sm font-medium text-slate-400">Description</dt>
                    <dd class="mt-1 text-sm text-slate-300 whitespace-pre-line">{{ $part->description }}</dd>
                </div>
                @endif
            </dl>
        </x-card>
    </div>
    
    <div class="lg:col-span-3 space-y-6">
        <x-card header="Linked Quality Documentation">
            <div x-data="{ activeTab: 'all' }" class="space-y-6">
                <!-- Interactive Stat Tab Grid -->
                @php
                    $totalDocsCount = $part->drawings->count() + $part->dfmeas->count() + $part->pfmeas->count() + $part->processFlows->count() + $part->controlPlans->count() + $part->workInstructions->count() + $part->ppapPackages->count();
                @endphp
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3 mb-4">
                    <button type="button" @click="activeTab = 'all'" :class="activeTab === 'all' ? 'bg-blue-600/20 border-blue-500 text-blue-400' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:bg-slate-700/50'" class="p-3 rounded-lg border text-left transition-all focus:outline-none">
                        <p class="text-xs uppercase font-semibold">All Docs</p>
                        <p class="text-xl font-bold text-slate-100 mt-1">{{ $totalDocsCount }}</p>
                    </button>
                    <button type="button" @click="activeTab = 'drawings'" :class="activeTab === 'drawings' ? 'bg-blue-600/20 border-blue-500 text-blue-400' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:bg-slate-700/50'" class="p-3 rounded-lg border text-left transition-all focus:outline-none">
                        <p class="text-xs uppercase font-semibold">Drawings</p>
                        <p class="text-xl font-bold text-slate-100 mt-1">{{ $part->drawings->count() }}</p>
                    </button>
                    <button type="button" @click="activeTab = 'dfmea'" :class="activeTab === 'dfmea' ? 'bg-blue-600/20 border-blue-500 text-blue-400' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:bg-slate-700/50'" class="p-3 rounded-lg border text-left transition-all focus:outline-none">
                        <p class="text-xs uppercase font-semibold">DFMEAs</p>
                        <p class="text-xl font-bold text-slate-100 mt-1">{{ $part->dfmeas->count() }}</p>
                    </button>
                    <button type="button" @click="activeTab = 'pfmea'" :class="activeTab === 'pfmea' ? 'bg-blue-600/20 border-blue-500 text-blue-400' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:bg-slate-700/50'" class="p-3 rounded-lg border text-left transition-all focus:outline-none">
                        <p class="text-xs uppercase font-semibold">PFMEAs</p>
                        <p class="text-xl font-bold text-slate-100 mt-1">{{ $part->pfmeas->count() }}</p>
                    </button>
                    <button type="button" @click="activeTab = 'control_plans'" :class="activeTab === 'control_plans' ? 'bg-blue-600/20 border-blue-500 text-blue-400' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:bg-slate-700/50'" class="p-3 rounded-lg border text-left transition-all focus:outline-none">
                        <p class="text-xs uppercase font-semibold">Control Plans</p>
                        <p class="text-xl font-bold text-slate-100 mt-1">{{ $part->controlPlans->count() }}</p>
                    </button>
                    <button type="button" @click="activeTab = 'work_instructions'" :class="activeTab === 'work_instructions' ? 'bg-blue-600/20 border-blue-500 text-blue-400' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:bg-slate-700/50'" class="p-3 rounded-lg border text-left transition-all focus:outline-none">
                        <p class="text-xs uppercase font-semibold">Instructions</p>
                        <p class="text-xl font-bold text-slate-100 mt-1">{{ $part->workInstructions->count() }}</p>
                    </button>
                    <button type="button" @click="activeTab = 'ppap'" :class="activeTab === 'ppap' ? 'bg-blue-600/20 border-blue-500 text-blue-400' : 'bg-slate-800/80 border-slate-700 text-slate-400 hover:bg-slate-700/50'" class="p-3 rounded-lg border text-left transition-all focus:outline-none">
                        <p class="text-xs uppercase font-semibold">PPAP</p>
                        <p class="text-xl font-bold text-slate-100 mt-1">{{ $part->ppapPackages->count() }}</p>
                    </button>
                </div>

                <!-- Tabbed APQP Quality Document Matrix Table -->
                <div class="border-t border-slate-700/50 pt-4">
                    <x-data-table :headers="['Pillar Type', 'Document Title / Number', 'Revision / Status', 'Action']">
                        @php $hasDocs = false; @endphp

                        @foreach($part->drawings as $drw)
                            @php $hasDocs = true; @endphp
                            <tr x-show="activeTab === 'all' || activeTab === 'drawings'" class="hover:bg-slate-700/30 transition-colors">
                                <td class="px-6 py-4 text-xs font-semibold uppercase text-blue-400">Drawing</td>
                                <td class="px-6 py-4 text-sm font-medium text-slate-100">{{ $drw->drawing_number }} - {{ $drw->title }}</td>
                                <td class="px-6 py-4 text-sm">
                                    @if(in_array($drw->status, ['active', 'released']))
                                        <x-badge type="success">{{ ucfirst($drw->status) }}</x-badge>
                                    @elseif($drw->status === 'review_required')
                                        <x-badge type="warning">Review Required</x-badge>
                                    @else
                                        <x-badge type="info">{{ ucfirst($drw->status) }}</x-badge>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <a href="{{ route('drawings.show', $drw) }}" class="text-blue-400 hover:underline text-xs font-medium">View Drawing &rarr;</a>
                                </td>
                            </tr>
                        @endforeach

                        @foreach($part->dfmeas as $dfmea)
                            @php $hasDocs = true; @endphp
                            <tr x-show="activeTab === 'all' || activeTab === 'dfmea'" class="hover:bg-slate-700/30 transition-colors">
                                <td class="px-6 py-4 text-xs font-semibold uppercase text-purple-400">DFMEA</td>
                                <td class="px-6 py-4 text-sm font-medium text-slate-100">{{ $dfmea->title }}</td>
                                <td class="px-6 py-4 text-sm">
                                    @if($dfmea->status === 'active' || $dfmea->status === 'released')
                                        <x-badge type="success">Active</x-badge>
                                    @elseif($dfmea->status === 'review_required')
                                        <x-badge type="warning">Review Required</x-badge>
                                    @else
                                        <x-badge type="info">{{ ucfirst($dfmea->status) }}</x-badge>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <a href="{{ route('dfmea.show', $dfmea) }}" class="text-blue-400 hover:underline text-xs font-medium">View DFMEA &rarr;</a>
                                </td>
                            </tr>
                        @endforeach

                        @foreach($part->pfmeas as $pfmea)
                            @php $hasDocs = true; @endphp
                            <tr x-show="activeTab === 'all' || activeTab === 'pfmea'" class="hover:bg-slate-700/30 transition-colors">
                                <td class="px-6 py-4 text-xs font-semibold uppercase text-amber-400">PFMEA</td>
                                <td class="px-6 py-4 text-sm font-medium text-slate-100">{{ $pfmea->title }}</td>
                                <td class="px-6 py-4 text-sm">
                                    @if($pfmea->status === 'active' || $pfmea->status === 'released')
                                        <x-badge type="success">Active</x-badge>
                                    @elseif($pfmea->status === 'review_required')
                                        <x-badge type="warning">Review Required</x-badge>
                                    @else
                                        <x-badge type="info">{{ ucfirst($pfmea->status) }}</x-badge>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <a href="{{ route('pfmea.show', $pfmea) }}" class="text-blue-400 hover:underline text-xs font-medium">View PFMEA &rarr;</a>
                                </td>
                            </tr>
                        @endforeach

                        @foreach($part->processFlows as $flow)
                            @php $hasDocs = true; @endphp
                            <tr x-show="activeTab === 'all' || activeTab === 'process_flows'" class="hover:bg-slate-700/30 transition-colors">
                                <td class="px-6 py-4 text-xs font-semibold uppercase text-cyan-400">Process Flow</td>
                                <td class="px-6 py-4 text-sm font-medium text-slate-100">{{ $flow->title }}</td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="font-mono text-xs text-slate-300 mr-2">Rev {{ $flow->revision }}</span>
                                    <x-badge type="success">{{ ucfirst($flow->status) }}</x-badge>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <a href="{{ route('process-flows.show', $flow) }}" class="text-blue-400 hover:underline text-xs font-medium">View Process Flow &rarr;</a>
                                </td>
                            </tr>
                        @endforeach

                        @foreach($part->controlPlans as $cp)
                            @php $hasDocs = true; @endphp
                            <tr x-show="activeTab === 'all' || activeTab === 'control_plans'" class="hover:bg-slate-700/30 transition-colors">
                                <td class="px-6 py-4 text-xs font-semibold uppercase text-emerald-400">Control Plan</td>
                                <td class="px-6 py-4 text-sm font-medium text-slate-100">{{ $cp->title }}</td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="font-mono text-xs text-slate-300 mr-2">Rev {{ $cp->revision }}</span>
                                    @if($cp->status === 'outdated')
                                        <x-badge type="warning">Outdated</x-badge>
                                    @else
                                        <x-badge type="success">{{ ucfirst($cp->status) }}</x-badge>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <a href="{{ route('control-plans.show', $cp) }}" class="text-blue-400 hover:underline text-xs font-medium">View Control Plan &rarr;</a>
                                </td>
                            </tr>
                        @endforeach

                        @foreach($part->workInstructions as $wi)
                            @php $hasDocs = true; @endphp
                            <tr x-show="activeTab === 'all' || activeTab === 'work_instructions'" class="hover:bg-slate-700/30 transition-colors">
                                <td class="px-6 py-4 text-xs font-semibold uppercase text-rose-400">Work Instruction</td>
                                <td class="px-6 py-4 text-sm font-medium text-slate-100">{{ $wi->title }}</td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="font-mono text-xs text-slate-300 mr-2">Rev {{ $wi->revision }}</span>
                                    @if($wi->locked)
                                        <x-badge type="danger">Locked (Shopfloor)</x-badge>
                                    @else
                                        <x-badge type="success">{{ ucfirst($wi->status) }}</x-badge>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <a href="{{ route('work-instructions.show', $wi) }}" class="text-blue-400 hover:underline text-xs font-medium">View Instruction &rarr;</a>
                                </td>
                            </tr>
                        @endforeach

                        @foreach($part->ppapPackages as $ppap)
                            @php $hasDocs = true; @endphp
                            <tr x-show="activeTab === 'all' || activeTab === 'ppap'" class="hover:bg-slate-700/30 transition-colors">
                                <td class="px-6 py-4 text-xs font-semibold uppercase text-indigo-400">PPAP Package</td>
                                <td class="px-6 py-4 text-sm font-medium text-slate-100">Level {{ $ppap->level }} Submission</td>
                                <td class="px-6 py-4 text-sm">
                                    @if($ppap->status === 'approved')
                                        <x-badge type="success">Approved</x-badge>
                                    @elseif($ppap->status === 'review_required')
                                        <x-badge type="warning">Review Required</x-badge>
                                    @else
                                        <x-badge type="info">{{ ucfirst($ppap->status) }}</x-badge>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <a href="{{ route('ppap.show', $ppap) }}" class="text-blue-400 hover:underline text-xs font-medium">View PPAP &rarr;</a>
                                </td>
                            </tr>
                        @endforeach

                        @if(!$hasDocs)
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-slate-400">
                                    No quality documentation has been created for this part yet.
                                </td>
                            </tr>
                        @endif
                    </x-data-table>
                </div>
            </div>
        </x-card>

        <!-- Key Product Characteristics Summary -->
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
@endsection

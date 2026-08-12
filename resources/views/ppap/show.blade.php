@extends('layouts.app')

@section('title', 'PPAP Package Details')

@section('content')
<x-page-header title="PPAP Package: #{{ $ppap->id }} (Level {{ $ppap->level }})">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['PPAP Packages' => route('ppap.index'), 'Package #' . $ppap->id => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        @php $ppapStatus = is_object($ppap->status) ? $ppap->status->value : ($ppap->status ?? ''); @endphp
        @if($ppapStatus !== 'approved' && $ppapStatus !== 'submitted')
            <form action="{{ route('ppap.submit', $ppap) }}" method="POST" class="inline">
                @csrf
                <x-button variant="primary" type="submit">Submit Package for Approval</x-button>
            </form>
        @endif
    </x-slot:actions>
</x-page-header>

{{-- APQP Pipeline Traceability Navigation --}}
<x-apqp-pipeline :part="$ppap->part" currentStage="ppap" />

<div class="space-y-6">
    <!-- Package Overview Grid -->
    <x-card header="Package Overview & APQP Traceability">
        <dl class="grid grid-cols-1 md:grid-cols-6 gap-6">
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Target Part</dt>
                <dd class="mt-1 text-sm font-semibold">
                    @if($ppap->part)
                        <a href="{{ route('parts.show', $ppap->part) }}" class="text-blue-400 hover:underline">
                            {{ $ppap->part->part_number }} - {{ $ppap->part->name }}
                        </a>
                    @else
                        <span class="text-slate-400 italic">Unassigned</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Linked Blueprint / Drawing</dt>
                <dd class="mt-1 text-sm font-semibold">
                    @if($ppap->part?->drawings?->first())
                        @php $latestDrw = $ppap->part->drawings->first(); @endphp
                        <a href="{{ route('drawings.show', $latestDrw) }}" class="text-cyan-400 hover:underline flex items-center gap-1">
                            <svg class="w-4 h-4 text-cyan-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>{{ $latestDrw->drawing_number }}</span>
                        </a>
                    @else
                        <span class="text-slate-500 text-xs italic">No drawing linked</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Supplier</dt>
                <dd class="mt-1 text-sm text-slate-200">
                    {{ $ppap->supplier->name ?? 'Internal Engineering' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Submission Level</dt>
                <dd class="mt-1 text-sm font-mono text-slate-100">Level {{ $ppap->level }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Overall Status</dt>
                <dd class="mt-1">
                    @if($ppapStatus === 'approved')
                        <x-badge type="success">Approved</x-badge>
                    @elseif($ppapStatus === 'submitted')
                        <x-badge type="warning">Submitted for Review</x-badge>
                    @elseif($ppapStatus === 'review_required')
                        <x-badge type="warning">Review Required</x-badge>
                    @elseif($ppapStatus === 'rejected')
                        <x-badge type="danger">Rejected</x-badge>
                    @else
                        <x-badge type="info">{{ is_object($ppap->status) ? $ppap->status->label() : ucfirst($ppap->status ?? 'Draft') }}</x-badge>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Submission Date</dt>
                <dd class="mt-1 text-sm text-slate-400">
                    {{ $ppap->submission_date ? \Carbon\Carbon::parse($ppap->submission_date)->format('Y-m-d') : 'Pending' }}
                </dd>
            </div>
        </dl>
    </x-card>

    <!-- Submission Progress Card -->
    @php
        $totalElements = $ppap->elements->count() > 0 ? $ppap->elements->count() : 18;
        $approvedElements = $ppap->elements->where('approval_status', 'approved')->count();
        $progressPercent = min(100, round(($approvedElements / $totalElements) * 100));
    @endphp
    <x-card>
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-base font-semibold text-slate-100">PPAP Element Completion Progress</h3>
            <span class="text-sm font-medium text-slate-300">{{ $approvedElements }}/{{ $totalElements }} Elements Approved ({{ $progressPercent }}%)</span>
        </div>
        <div class="w-full bg-slate-700/60 rounded-full h-3">
            <div class="bg-gradient-to-r from-blue-500 to-emerald-500 h-3 rounded-full transition-all duration-500" style="width: {{ $progressPercent }}%"></div>
        </div>
    </x-card>

    <!-- 18-Element Vault Data Table -->
    <x-card header="PPAP Element Vault & Submission Checklist">
        <x-data-table :headers="['#', 'Element Name', 'Status', 'Reviewer', 'Attached Vault File', 'Actions']">
            @forelse($ppap->elements as $index => $element)
                <tr class="hover:bg-slate-700/30 transition-colors">
                    <td class="px-6 py-4 text-sm font-mono text-slate-400 whitespace-nowrap">
                        {{ $index + 1 }}
                    </td>
                    <td class="px-6 py-4 text-sm font-medium text-slate-100">
                        <span>{{ $element->element_name }}</span>
                        
                        {{-- Smart Module Badges --}}
                        @if(str_contains(strtolower($element->element_name), 'design record') && $ppap->part?->drawings?->first())
                            <div class="mt-1">
                                <a href="{{ route('drawings.show', $ppap->part->drawings->first()) }}" class="inline-flex items-center gap-1 text-[11px] font-mono px-2 py-0.5 rounded bg-cyan-500/10 border border-cyan-500/30 text-cyan-400 hover:underline">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101" /></svg>
                                    Linked Drawing: {{ $ppap->part->drawings->first()->drawing_number }}
                                </a>
                            </div>
                        @elseif(str_contains(strtolower($element->element_name), 'dfmea') && $ppap->part?->dfmeas?->first())
                            <div class="mt-1">
                                <a href="{{ route('dfmea.show', $ppap->part->dfmeas->first()) }}" class="inline-flex items-center gap-1 text-[11px] font-mono px-2 py-0.5 rounded bg-indigo-500/10 border border-indigo-500/30 text-indigo-400 hover:underline">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101" /></svg>
                                    Linked DFMEA: {{ $ppap->part->dfmeas->first()->title }}
                                </a>
                            </div>
                        @elseif(str_contains(strtolower($element->element_name), 'pfmea') && $ppap->part?->pfmeas?->first())
                            <div class="mt-1">
                                <a href="{{ route('pfmea.show', $ppap->part->pfmeas->first()) }}" class="inline-flex items-center gap-1 text-[11px] font-mono px-2 py-0.5 rounded bg-purple-500/10 border border-purple-500/30 text-purple-400 hover:underline">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101" /></svg>
                                    Linked PFMEA: {{ $ppap->part->pfmeas->first()->title }}
                                </a>
                            </div>
                        @elseif(str_contains(strtolower($element->element_name), 'control plan') && $ppap->part?->controlPlans?->first())
                            <div class="mt-1">
                                <a href="{{ route('control-plans.show', $ppap->part->controlPlans->first()) }}" class="inline-flex items-center gap-1 text-[11px] font-mono px-2 py-0.5 rounded bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 hover:underline">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101" /></svg>
                                    Linked Control Plan
                                </a>
                            </div>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm whitespace-nowrap">
                        @if($element->approval_status === 'approved')
                            <x-badge type="success">Approved</x-badge>
                        @elseif($element->approval_status === 'under_review' || $element->approval_status === 'submitted')
                            <x-badge type="warning">Under Review</x-badge>
                        @elseif($element->approval_status === 'rejected')
                            <x-badge type="danger">Rejected</x-badge>
                        @elseif($element->approval_status === 'not_applicable' || $element->approval_status === 'waived')
                            <x-badge type="info">N/A / Waived</x-badge>
                        @else
                            <x-badge type="info">Pending Upload</x-badge>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-300 whitespace-nowrap">
                        {{ $element->reviewer->name ?? 'Quality System' }}
                    </td>
                    <td class="px-6 py-4 text-sm whitespace-nowrap">
                        @if($element->file_path)
                            <a href="{{ Storage::url($element->file_path) }}" target="_blank" class="inline-flex items-center text-blue-400 hover:underline font-medium text-xs">
                                <svg class="w-4 h-4 mr-1 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                </svg>
                                {{ $element->file_name ?? 'View Attachment' }}
                            </a>
                        @else
                            <span class="text-slate-500 text-xs italic">No file attached</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm font-medium whitespace-nowrap" x-data>
                        <x-button variant="secondary" x-on:click="$dispatch('open-modal', 'upload-modal-{{ $element->id }}')">
                            Update &amp; Vault File
                        </x-button>

                        <!-- Upload & Review Modal -->
                        <x-modal name="upload-modal-{{ $element->id }}" title="Update PPAP Element: {{ $element->element_name }}">
                            <form action="{{ route('ppap.elements.update', [$ppap, $element]) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                                @csrf
                                @method('PUT')

                                <div>
                                    <label class="block text-sm font-medium text-slate-300 mb-1">Attach Proof Document (PDF / Excel / Image)</label>
                                    <input type="file" name="file" class="block w-full text-sm text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-slate-700 file:text-slate-200 hover:file:bg-slate-600" />
                                </div>

                                <x-select id="status_{{ $element->id }}" name="status" label="Approval Status" required>
                                    <option value="pending" {{ $element->approval_status === 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="submitted" {{ $element->approval_status === 'submitted' ? 'selected' : '' }}>Submitted for Review</option>
                                    <option value="approved" {{ $element->approval_status === 'approved' ? 'selected' : '' }}>Approved</option>
                                    <option value="rejected" {{ $element->approval_status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                                    <option value="waived" {{ in_array($element->approval_status, ['waived', 'not_applicable']) ? 'selected' : '' }}>N/A / Waived</option>
                                </x-select>

                                <x-textarea id="comments_{{ $element->id }}" name="comments" label="Review Comments &amp; Notes" rows="3" placeholder="Review remarks or inspection findings...">{{ $element->comments }}</x-textarea>

                                <div class="pt-4 flex justify-end space-x-3">
                                    <x-button variant="secondary" type="button" x-on:click="$dispatch('close-modal', 'upload-modal-{{ $element->id }}')">Cancel</x-button>
                                    <x-button variant="primary" type="submit">Save Element &amp; Vault</x-button>
                                </div>
                            </form>
                        </x-modal>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-8 text-center text-slate-400">
                        No elements initialized for this PPAP package.
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-card>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Part Quality Vault - ' . ($ppap->part->part_number ?? 'PPAP #' . $ppap->id))

@section('content')
@php
    $part = $ppap->part;
    $elements = $ppap->elements;
    $totalElements = $elements->count() > 0 ? $elements->count() : 18;
    
    $fulfilledCount = 0;
    $missingCount = 0;
    $nativeCount = 0;

    foreach ($elements as $el) {
        $name = strtolower($el->element_name);
        $hasFiles = $el->files->count() > 0 || !empty($el->file_path);
        $statusStr = $el->approval_status instanceof \App\Enums\PpapElementStatus ? $el->approval_status->value : (string)$el->approval_status;
        $isApproved = $statusStr === 'approved';
        $isWaived = in_array($statusStr, ['waived', 'not_applicable']);

        $hasNative = false;
        if (str_contains($name, 'design record') && $part?->drawings?->count() > 0) $hasNative = true;
        elseif (str_contains($name, 'dfmea') && $part?->dfmeas?->count() > 0) $hasNative = true;
        elseif (str_contains($name, 'process flow') && $part?->processFlows?->count() > 0) $hasNative = true;
        elseif (str_contains($name, 'pfmea') && $part?->pfmeas?->count() > 0) $hasNative = true;
        elseif (str_contains($name, 'control plan') && $part?->controlPlans?->count() > 0) $hasNative = true;

        if ($hasNative) $nativeCount++;

        if ($hasFiles || $isApproved || $isWaived || $hasNative) {
            $fulfilledCount++;
        } else {
            $missingCount++;
        }
    }

    $readinessPercent = $totalElements > 0 ? round(($fulfilledCount / $totalElements) * 100) : 0;
@endphp

<div x-data="{ 
    elementTab: 'all', 
    previewUrl: null, 
    previewTitle: '', 
    previewElementId: null,
    previewStatus: 'pending',
    previewComments: '',
    previewFilesList: [],
    auditModalOpen: false, 
    batchModalOpen: false 
}">

    <x-page-header title="Part Quality Vault: {{ $part->part_number ?? 'Part #' . $ppap->part_id }}">
        <x-slot:breadcrumbs>
            <x-breadcrumbs :links="['Part Quality Vaults' => route('ppap.index'), $part->part_number ?? 'Vault #' . $ppap->id => null]" />
        </x-slot:breadcrumbs>
        <x-slot:actions>
            <div class="flex items-center gap-2">
                <x-button variant="secondary" class="text-xs" x-on:click="batchModalOpen = true">
                    + Batch Vault PDFs
                </x-button>
                @php $ppapStatus = is_object($ppap->status) ? $ppap->status->value : ($ppap->status ?? ''); @endphp
                @if($ppapStatus !== 'approved' && $ppapStatus !== 'submitted')
                    <form action="{{ route('ppap.submit', $ppap) }}" method="POST" class="inline">
                        @csrf
                        <x-button variant="primary" type="submit" class="text-xs">Submit Vault for Approval</x-button>
                    </form>
                @endif
            </div>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        <!-- Part Vault & Audit Readiness Card -->
        <x-card header="Part Quality Vault & AIAG Readiness Summary">
            <dl class="grid grid-cols-1 md:grid-cols-5 gap-6">
                <div>
                    <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Part Number &amp; Name</dt>
                    <dd class="mt-1 text-sm font-semibold">
                        @if($part)
                            <a href="{{ route('parts.show', $part) }}" class="text-blue-400 hover:underline">
                                {{ $part->part_number }}
                            </a>
                            <span class="text-xs text-slate-400 font-normal block truncate max-w-xs">{{ $part->name }}</span>
                        @else
                            <span class="text-slate-400 italic">Unassigned</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Linked Drawing</dt>
                    <dd class="mt-1 text-sm font-semibold">
                        @if($part?->drawings?->first())
                            @php $latestDrw = $part->drawings->first(); @endphp
                            <a href="{{ route('drawings.show', $latestDrw) }}" class="text-cyan-400 hover:underline block">
                                {{ $latestDrw->drawing_number }} (Rev {{ $latestDrw->revisions->last()?->revision ?? 'A.1' }})
                            </a>
                        @else
                            <span class="text-slate-500 text-xs italic">No drawing linked</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Audit Readiness Score</dt>
                    <dd class="mt-1 text-sm font-mono font-bold {{ $readinessPercent === 100 ? 'text-emerald-400' : ($readinessPercent >= 50 ? 'text-blue-400' : 'text-rose-400') }}">
                        {{ $fulfilledCount }}/{{ $totalElements }} ({{ $readinessPercent }}%)
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Missing Document Gaps</dt>
                    <dd class="mt-1">
                        @if($missingCount > 0)
                            <span class="px-2 py-0.5 rounded text-xs font-semibold bg-rose-500/10 border border-rose-500/30 text-rose-400">
                                {{ $missingCount }} Missing Gaps
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded text-xs font-semibold bg-emerald-500/10 border border-emerald-500/30 text-emerald-400">
                                0 Gaps (Complete)
                            </span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Submission Level</dt>
                    <dd class="mt-1 text-sm font-mono text-slate-100">Level {{ $ppap->level ?? 3 }}</dd>
                </div>
            </dl>
        </x-card>

        <!-- Element Filter Control Pills -->
        <x-card class="p-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" x-on:click="elementTab = 'all'" :class="elementTab === 'all' ? 'bg-blue-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700'" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                        All 18 Elements ({{ $totalElements }})
                    </button>
                    <button type="button" x-on:click="elementTab = 'missing'" :class="elementTab === 'missing' ? 'bg-rose-600 text-white' : 'bg-slate-800 text-rose-300 hover:bg-slate-700'" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                        Missing Document Gaps ({{ $missingCount }})
                    </button>
                    <button type="button" x-on:click="elementTab = 'fulfilled'" :class="elementTab === 'fulfilled' ? 'bg-emerald-600 text-white' : 'bg-slate-800 text-emerald-300 hover:bg-slate-700'" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                        Fulfilled ({{ $fulfilledCount }})
                    </button>
                    <button type="button" x-on:click="elementTab = 'native'" :class="elementTab === 'native' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-indigo-300 hover:bg-slate-700'" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                        eQMS Native Modules ({{ $nativeCount }})
                    </button>
                </div>

                <div class="text-xs text-slate-400">
                    Showing: <span class="font-medium text-slate-200 capitalize" x-text="elementTab"></span>
                </div>
            </div>
        </x-card>

        <!-- 18-Element Vault Data Table -->
        <x-card header="AIAG 18-Element Quality Checklist">
            <x-data-table :headers="['#', 'Element Name', 'Vault Source / Status', 'Reviewer', 'Attached Vault Documents', 'Actions']">
                @forelse($ppap->elements as $index => $element)
                    @php
                        $elName = strtolower($element->element_name);
                        $attachedFiles = $element->files;
                        $hasFiles = $attachedFiles->count() > 0 || !empty($element->file_path);
                        $statusVal = $element->approval_status instanceof \App\Enums\PpapElementStatus ? $element->approval_status->value : (string)$element->approval_status;
                        $isApproved = $statusVal === 'approved';
                        $isWaived = in_array($statusVal, ['waived', 'not_applicable']);

                        $hasNative = false;
                        $nativeRoute = null;
                        $nativeLabel = null;

                        if (str_contains($elName, 'design record') && $part?->drawings?->first()) {
                            $hasNative = true;
                            $nativeRoute = route('drawings.show', $part->drawings->first());
                            $nativeLabel = 'Drawing: ' . $part->drawings->first()->drawing_number;
                        } elseif (str_contains($elName, 'dfmea') && $part?->dfmeas?->first()) {
                            $hasNative = true;
                            $nativeRoute = route('dfmea.show', $part->dfmeas->first());
                            $nativeLabel = 'DFMEA: ' . $part->dfmeas->first()->title;
                        } elseif (str_contains($elName, 'process flow') && $part?->processFlows?->first()) {
                            $hasNative = true;
                            $nativeRoute = route('process-flows.show', $part->processFlows->first());
                            $nativeLabel = 'Process Flow';
                        } elseif (str_contains($elName, 'pfmea') && $part?->pfmeas?->first()) {
                            $hasNative = true;
                            $nativeRoute = route('pfmea.show', $part->pfmeas->first());
                            $nativeLabel = 'PFMEA: ' . $part->pfmeas->first()->title;
                        } elseif (str_contains($elName, 'control plan') && $part?->controlPlans?->first()) {
                            $hasNative = true;
                            $nativeRoute = route('control-plans.show', $part->controlPlans->first());
                            $nativeLabel = 'Control Plan';
                        }

                        $isFulfilled = $hasFiles || $isApproved || $isWaived || $hasNative;
                        $isMissing = !$isFulfilled;

                        // Build JSON list of files for JS inline viewer
                        $jsFiles = [];
                        foreach ($attachedFiles as $f) {
                            $jsFiles[] = [
                                'id' => $f->id,
                                'name' => $f->file_name,
                                'tag' => $f->document_tag ?? 'General Document',
                                'url' => route('ppap.element-files.preview', $f),
                                'is_expired' => $f->is_expired,
                                'expires_soon' => $f->expires_soon,
                                'expiration_date' => $f->expiration_date ? $f->expiration_date->format('Y-m-d') : null,
                            ];
                        }
                        if (empty($jsFiles) && !empty($element->file_path)) {
                            $jsFiles[] = [
                                'id' => 0,
                                'name' => $element->file_name ?? 'Vault Attachment',
                                'tag' => 'General Document',
                                'url' => route('ppap.elements.preview', $element),
                                'is_expired' => false,
                                'expires_soon' => false,
                                'expiration_date' => null,
                            ];
                        }
                    @endphp

                    <tr x-show="elementTab === 'all' || (elementTab === 'missing' && {{ $isMissing ? 'true' : 'false' }}) || (elementTab === 'fulfilled' && {{ $isFulfilled ? 'true' : 'false' }}) || (elementTab === 'native' && {{ $hasNative ? 'true' : 'false' }})" class="hover:bg-slate-700/30 transition-colors">
                        <td class="px-6 py-4 text-sm font-mono text-slate-400 whitespace-nowrap">
                            {{ $index + 1 }}
                        </td>
                        <td class="px-6 py-4 text-sm font-medium text-slate-100">
                            <div>{{ $element->element_name }}</div>
                            @if($hasNative && $nativeRoute)
                                <div class="mt-1">
                                    <a href="{{ $nativeRoute }}" class="inline-flex items-center text-[11px] font-mono px-2 py-0.5 rounded bg-indigo-500/10 border border-indigo-500/30 text-indigo-400 hover:underline">
                                        Linked eQMS {{ $nativeLabel }}
                                    </a>
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm whitespace-nowrap">
                            @if($statusVal === 'approved')
                                <x-badge type="success">Approved</x-badge>
                            @elseif(in_array($statusVal, ['under_review', 'submitted']))
                                <x-badge type="warning">Under Review</x-badge>
                            @elseif($statusVal === 'rejected')
                                <x-badge type="danger">Rejected</x-badge>
                            @elseif(in_array($statusVal, ['not_applicable', 'waived']))
                                <x-badge type="info">N/A / Waived</x-badge>
                            @elseif($hasFiles)
                                <x-badge type="info">Vault File Attached</x-badge>
                            @elseif($hasNative)
                                <x-badge type="success">eQMS Module Ready</x-badge>
                            @else
                                <span class="px-2 py-0.5 rounded text-xs font-semibold bg-rose-500/10 border border-rose-500/30 text-rose-400">
                                    Missing Document
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-300 whitespace-nowrap">
                            {{ $element->reviewer->name ?? 'Quality System' }}
                        </td>
                        <td class="px-6 py-4 text-sm">
                            @if(count($jsFiles) > 0)
                                <div class="flex flex-col gap-1.5">
                                    @foreach($jsFiles as $fItem)
                                        <div class="flex items-center gap-2">
                                            <button type="button" x-on:click="
                                                previewFilesList = {{ json_encode($jsFiles) }};
                                                previewUrl = '{{ $fItem['url'] }}';
                                                previewTitle = '{{ addslashes($element->element_name) }}';
                                                previewElementId = {{ $element->id }};
                                                previewStatus = '{{ $statusVal }}';
                                                previewComments = '{{ addslashes($element->comments ?? '') }}';
                                                auditModalOpen = true;
                                            " class="inline-flex items-center gap-1.5 text-xs text-blue-400 hover:underline">
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-slate-800 border border-slate-700 text-slate-300">
                                                    {{ $fItem['tag'] }}
                                                </span>
                                                <span>{{ $fItem['name'] }}</span>
                                            </button>

                                            @if($fItem['is_expired'])
                                                <span class="px-1.5 py-0.5 rounded text-[10px] bg-rose-500/20 border border-rose-500/40 text-rose-400 font-semibold">Expired</span>
                                            @elseif($fItem['expires_soon'])
                                                <span class="px-1.5 py-0.5 rounded text-[10px] bg-amber-500/20 border border-amber-500/40 text-amber-400 font-semibold">Expires Soon</span>
                                            @endif

                                            @if($fItem['id'] > 0)
                                                <form action="{{ route('ppap.element-files.destroy', $fItem['id']) }}" method="POST" class="inline" onsubmit="return confirm('Remove this vault attachment?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-rose-400 hover:text-rose-300 text-[10px] ml-1">Remove</button>
                                                </form>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-slate-500 text-xs italic">No files attached</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm font-medium whitespace-nowrap space-x-2">
                            @if(count($jsFiles) > 0)
                                <x-button variant="secondary" class="text-xs py-1" x-on:click="
                                    previewFilesList = {{ json_encode($jsFiles) }};
                                    previewUrl = '{{ $jsFiles[0]['url'] }}';
                                    previewTitle = '{{ addslashes($element->element_name) }}';
                                    previewElementId = {{ $element->id }};
                                    previewStatus = '{{ $statusVal }}';
                                    previewComments = '{{ addslashes($element->comments ?? '') }}';
                                    auditModalOpen = true;
                                ">
                                    Audit Document
                                </x-button>
                            @endif

                            <x-button variant="secondary" class="text-xs py-1" x-on:click="$dispatch('open-modal', 'upload-modal-{{ $element->id }}')">
                                + Add Attachment
                            </x-button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-slate-400">
                            No quality elements initialized for this vault.
                        </td>
                    </tr>
                @endforelse
            </x-data-table>
        </x-card>

        <!-- Inline Multi-PDF Audit Viewer Modal (Page Level Center Viewport) -->
        <div x-show="auditModalOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" x-transition>
            <div class="bg-slate-900 border border-slate-700 rounded-2xl w-full max-w-6xl h-[85vh] flex flex-col shadow-2xl overflow-hidden">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-800 flex justify-between items-center bg-slate-900/90">
                    <div>
                        <h3 class="text-base font-semibold text-slate-100" x-text="'Auditing Document: ' + previewTitle"></h3>
                        <!-- Multi-file file switcher tabs -->
                        <div class="flex items-center gap-2 mt-2" x-show="previewFilesList.length > 1">
                            <span class="text-xs text-slate-400">Attached Files:</span>
                            <template x-for="(f, idx) in previewFilesList" :key="idx">
                                <button type="button" x-on:click="previewUrl = f.url" :class="previewUrl === f.url ? 'bg-blue-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700'" class="px-2.5 py-1 rounded text-xs font-medium transition-colors flex items-center gap-1">
                                    <span x-text="f.tag"></span>: <span x-text="f.name"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <button type="button" x-on:click="auditModalOpen = false" class="text-slate-400 hover:text-slate-200 text-xs font-semibold uppercase tracking-wider">Close</button>
                </div>

                <!-- Modal Body Split Pane -->
                <div class="flex-1 grid grid-cols-1 lg:grid-cols-3 overflow-hidden">
                    <!-- Left: Inline PDF Iframe Viewer (2 Columns) -->
                    <div class="lg:col-span-2 bg-slate-950 p-2 border-r border-slate-800 h-full flex flex-col">
                        <template x-if="previewUrl">
                            <iframe :src="previewUrl" class="w-full h-full rounded-lg border-0"></iframe>
                        </template>
                    </div>

                    <!-- Right: Auditor Sign-off Form (1 Column) -->
                    <div class="p-6 overflow-y-auto bg-slate-900 flex flex-col justify-between">
                        <form x-bind:action="'{{ url('/ppap/' . $ppap->id . '/elements') }}/' + previewElementId" method="POST" class="space-y-4">
                            @csrf
                            @method('PUT')

                            <h4 class="text-sm font-semibold text-slate-200 uppercase tracking-wider">Auditor Decision &amp; Notes</h4>

                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Approval Disposition</label>
                                <select name="status" x-model="previewStatus" class="w-full bg-slate-800 border border-slate-700 rounded-lg px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-blue-500">
                                    <option value="approved">Approved</option>
                                    <option value="submitted">Under Review</option>
                                    <option value="rejected">Rejected</option>
                                    <option value="waived">N/A / Waived</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Auditor Remarks / Inspection Findings</label>
                                <textarea name="comments" x-model="previewComments" rows="5" placeholder="Enter findings, serials, heat numbers, or rejection reasons..." class="w-full bg-slate-800 border border-slate-700 rounded-lg p-3 text-xs text-slate-200 focus:outline-none focus:border-blue-500"></textarea>
                            </div>

                            <div class="pt-4 border-t border-slate-800 flex items-center justify-between">
                                <x-button variant="secondary" type="button" x-on:click="auditModalOpen = false" class="text-xs py-2">Cancel</x-button>
                                <x-button variant="primary" type="submit" class="text-xs py-2">Save Audit Sign-Off</x-button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Batch PDF Vaulting Modal -->
        <div x-show="batchModalOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" x-transition>
            <div class="bg-slate-900 border border-slate-700 rounded-2xl w-full max-w-3xl p-6 shadow-2xl space-y-6">
                <div class="flex justify-between items-center border-b border-slate-800 pb-4">
                    <h3 class="text-base font-semibold text-slate-100">Batch Vault Legacy Quality PDFs</h3>
                    <button type="button" x-on:click="batchModalOpen = false" class="text-slate-400 hover:text-slate-200 text-xs font-semibold uppercase tracking-wider">Close</button>
                </div>

                <form action="{{ route('ppap.batch-vault', $ppap) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <p class="text-xs text-slate-400">Select up to 3 legacy PDF files from your local storage and assign each file to its corresponding PPAP element gap.</p>

                    @for($i = 0; $i < 3; $i++)
                        <div class="p-3 bg-slate-800/60 rounded-xl border border-slate-700/50 space-y-2">
                            <div class="text-xs font-semibold text-slate-300">Document #{{ $i + 1 }}</div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-400 mb-1">Target PPAP Element Gap</label>
                                    <select name="uploads[{{ $i }}][element_id]" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-slate-200">
                                        <option value="">-- Select Target Element --</option>
                                        @foreach($ppap->elements as $el)
                                            <option value="{{ $el->id }}">{{ $el->element_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-400 mb-1">Document Sub-Type Tag</label>
                                    <select name="uploads[{{ $i }}][document_tag]" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-slate-200">
                                        <option value="General Document">General Document</option>
                                        <option value="Raw Material Cert">Raw Material Cert</option>
                                        <option value="Plating Cert">Plating Cert</option>
                                        <option value="Heat Treat Report">Heat Treat Report</option>
                                        <option value="CMM Cavity Layout">CMM Cavity Layout</option>
                                        <option value="Gage GR&R Study">Gage GR&R Study</option>
                                        <option value="ISO 17025 Lab Scope">ISO 17025 Lab Scope</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-400 mb-1">Upload PDF File</label>
                                    <input type="file" name="uploads[{{ $i }}][file]" class="block w-full text-xs text-slate-400 file:mr-2 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:bg-slate-700 file:text-slate-200 hover:file:bg-slate-600" />
                                </div>
                            </div>
                        </div>
                    @endfor

                    <div class="pt-4 flex justify-end space-x-3 border-t border-slate-800">
                        <x-button variant="secondary" type="button" x-on:click="batchModalOpen = false">Cancel</x-button>
                        <x-button variant="primary" type="submit">Vault Selected Documents</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Page-Level Single Element Upload Modals (Renders Outside Table Cells to Cover App Viewport) --}}
@foreach($ppap->elements as $element)
    @php
        $statusVal = $element->approval_status instanceof \App\Enums\PpapElementStatus ? $element->approval_status->value : (string)$element->approval_status;
    @endphp
    <x-modal name="upload-modal-{{ $element->id }}" title="Upload Vault Document: {{ $element->element_name }}">
        <form action="{{ route('ppap.elements.update', [$ppap, $element]) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1">Select Document (PDF / Image / Excel)</label>
                <input type="file" name="file" class="block w-full text-sm text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-slate-700 file:text-slate-200 hover:file:bg-slate-600" required />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Document Sub-Type Tag</label>
                    <select name="document_tag" class="w-full bg-slate-800 border border-slate-700 rounded-lg px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-blue-500">
                        <option value="General Document">General Document</option>
                        <option value="Raw Material Cert">Raw Material Cert</option>
                        <option value="Plating Cert">Plating Cert</option>
                        <option value="Heat Treat Report">Heat Treat Report</option>
                        <option value="CMM Cavity Layout">CMM Cavity Layout</option>
                        <option value="Gage GR&R Study">Gage GR&R Study</option>
                        <option value="ISO 17025 Lab Scope">ISO 17025 Lab Scope</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Optional Expiration Date</label>
                    <input type="date" name="expiration_date" class="w-full bg-slate-800 border border-slate-700 rounded-lg px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-blue-500" />
                </div>
            </div>

            <x-select id="status_{{ $element->id }}" name="status" label="Approval Status" required>
                <option value="pending" {{ $statusVal === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="submitted" {{ $statusVal === 'submitted' ? 'selected' : '' }}>Submitted / Under Review</option>
                <option value="approved" {{ $statusVal === 'approved' ? 'selected' : '' }}>Approved</option>
                <option value="rejected" {{ $statusVal === 'rejected' ? 'selected' : '' }}>Rejected</option>
                <option value="waived" {{ in_array($statusVal, ['waived', 'not_applicable']) ? 'selected' : '' }}>N/A / Waived</option>
            </x-select>

            <x-textarea id="comments_{{ $element->id }}" name="comments" label="Audit Remarks &amp; Notes" rows="3" placeholder="Inspection notes or document remarks...">{{ $element->comments }}</x-textarea>

            <div class="pt-4 flex justify-end space-x-3">
                <x-button variant="secondary" type="button" x-on:click="$dispatch('close-modal', 'upload-modal-{{ $element->id }}')">Cancel</x-button>
                <x-button variant="primary" type="submit">Save Vault File</x-button>
            </div>
        </form>
    </x-modal>
@endforeach
@endsection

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
    $expiredCertsCount = 0;
    $expiringSoonCount = 0;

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

        foreach ($el->files as $f) {
            if ($f->is_expired) $expiredCertsCount++;
            elseif ($f->expires_soon) $expiringSoonCount++;
        }
    }

    $readinessPercent = $totalElements > 0 ? round(($fulfilledCount / $totalElements) * 100) : 0;
@endphp

<div x-data="{ 
    elementTab: 'all', 
    previewUrl: null, 
    previewTitle: '', 
    previewElementId: null,
    activeFileId: null,
    activeFileStatus: 'pending',
    activeFileRemarks: '',
    previewStatus: 'pending',
    previewComments: '',
    previewFilesList: [],
    auditModalOpen: false, 
    batchModalOpen: false,
    editFileModalOpen: false,
    editFileId: null,
    editFileTag: '',
    editFileExpiration: '',
    editFileRemarks: '',
    editFileStatus: 'pending'
}">

    <x-page-header title="Part Quality Vault: {{ $part->part_number ?? 'Part #' . $ppap->part_id }}">
        <x-slot:breadcrumbs>
            <x-breadcrumbs :links="['Part Quality Vaults' => route('ppap.index'), $part->part_number ?? 'Vault #' . $ppap->id => null]" />
        </x-slot:breadcrumbs>
        <x-slot:actions>
            <div class="flex items-center gap-2">
                <x-button variant="secondary" class="text-xs" x-on:click="batchModalOpen = true">
                    Batch Upload PDFs
                </x-button>
                @php $ppapStatus = is_object($ppap->status) ? $ppap->status->value : ($ppap->status ?? ''); @endphp
                @if($ppapStatus !== 'approved' && $ppapStatus !== 'submitted')
                    <form action="{{ route('ppap.submit', $ppap) }}" method="POST" class="inline">
                        @csrf
                        <x-button variant="primary" type="submit" class="text-xs">Submit for Approval</x-button>
                    </form>
                @endif
            </div>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        <!-- Summary Stats Card -->
        <x-card header="Vault Summary & Readiness">
            <dl class="grid grid-cols-1 md:grid-cols-5 gap-6">
                <div>
                    <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Part</dt>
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
                    <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Drawing</dt>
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
                    <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Readiness Score</dt>
                    <dd class="mt-1 text-sm font-mono font-bold {{ $readinessPercent === 100 ? 'text-emerald-400' : ($readinessPercent >= 50 ? 'text-blue-400' : 'text-rose-400') }}">
                        {{ $fulfilledCount }}/{{ $totalElements }} ({{ $readinessPercent }}%)
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400 uppercase tracking-wider">Certs Status</dt>
                    <dd class="mt-1">
                        @if($expiredCertsCount > 0)
                            <span class="px-2 py-0.5 rounded text-xs font-semibold bg-rose-500/10 border border-rose-500/30 text-rose-400">
                                {{ $expiredCertsCount }} Expired
                            </span>
                        @elseif($expiringSoonCount > 0)
                            <span class="px-2 py-0.5 rounded text-xs font-semibold bg-amber-500/10 border border-amber-500/30 text-amber-400">
                                {{ $expiringSoonCount }} Expiring Soon
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded text-xs font-semibold bg-emerald-500/10 border border-emerald-500/30 text-emerald-400">
                                All Valid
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
                        All Elements ({{ $totalElements }})
                    </button>
                    <button type="button" x-on:click="elementTab = 'missing'" :class="elementTab === 'missing' ? 'bg-rose-600 text-white' : 'bg-slate-800 text-rose-300 hover:bg-slate-700'" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                        Missing Gaps ({{ $missingCount }})
                    </button>
                    <button type="button" x-on:click="elementTab = 'fulfilled'" :class="elementTab === 'fulfilled' ? 'bg-emerald-600 text-white' : 'bg-slate-800 text-emerald-300 hover:bg-slate-700'" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                        Fulfilled ({{ $fulfilledCount }})
                    </button>
                    <button type="button" x-on:click="elementTab = 'native'" :class="elementTab === 'native' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-indigo-300 hover:bg-slate-700'" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                        Native Modules ({{ $nativeCount }})
                    </button>
                </div>

                <div class="text-xs text-slate-400">
                    Filter: <span class="font-medium text-slate-200 capitalize" x-text="elementTab"></span>
                </div>
            </div>
        </x-card>

        <!-- 18-Element Vault Data Table -->
        <x-card header="AIAG 18-Element Checklist">
            <x-data-table :headers="['#', 'Element', 'Status', 'Reviewer', 'Vault Documents', 'Actions']">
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
                                'download_url' => route('ppap.element-files.download', $f),
                                'is_expired' => $f->is_expired,
                                'expires_soon' => $f->expires_soon,
                                'days_until' => $f->days_until_expiration,
                                'expiration_date' => $f->expiration_date ? $f->expiration_date->format('Y-m-d') : null,
                                'approval_status' => $f->approval_status ?? 'pending',
                                'audit_remarks' => $f->audit_remarks ?? '',
                                'reviewer_name' => $f->reviewer->name ?? null,
                                'reviewed_at' => $f->reviewed_at ? $f->reviewed_at->format('M d, Y') : null,
                                'uploader_name' => $f->uploadedBy->name ?? 'System',
                                'uploaded_at' => $f->created_at ? $f->created_at->format('M d, Y') : null,
                                'size' => $f->formatted_size,
                                'sha256' => $f->sha256,
                                'short_sha' => $f->short_sha256,
                                'version' => $f->version ?? 1,
                            ];
                        }
                        if (empty($jsFiles) && !empty($element->file_path)) {
                            $jsFiles[] = [
                                'id' => 0,
                                'name' => $element->file_name ?? 'Vault Attachment',
                                'tag' => 'General Document',
                                'url' => route('ppap.elements.preview', $element),
                                'download_url' => route('ppap.elements.preview', $element),
                                'is_expired' => false,
                                'expires_soon' => false,
                                'days_until' => null,
                                'expiration_date' => null,
                                'approval_status' => $statusVal,
                                'audit_remarks' => $element->comments ?? '',
                                'reviewer_name' => $element->reviewer->name ?? null,
                                'reviewed_at' => null,
                                'uploader_name' => 'System',
                                'uploaded_at' => null,
                                'size' => 'N/A',
                                'sha256' => null,
                                'short_sha' => null,
                                'version' => 1,
                            ];
                        }
                    @endphp

                    <tr x-show="elementTab === 'all' || (elementTab === 'missing' && {{ $isMissing ? 'true' : 'false' }}) || (elementTab === 'fulfilled' && {{ $isFulfilled ? 'true' : 'false' }}) || (elementTab === 'native' && {{ $hasNative ? 'true' : 'false' }})" class="hover:bg-slate-700/20 transition-colors">
                        <td class="px-6 py-4 text-sm font-mono text-slate-400 whitespace-nowrap align-top">
                            {{ $index + 1 }}
                        </td>
                        <td class="px-6 py-4 text-sm font-medium text-slate-100 align-top min-w-[200px]">
                            <div>{{ $element->element_name }}</div>
                            @if($hasNative && $nativeRoute)
                                <div class="mt-1.5">
                                    <a href="{{ $nativeRoute }}" class="inline-flex items-center text-[11px] font-mono px-2 py-0.5 rounded bg-indigo-500/10 border border-indigo-500/30 text-indigo-400 hover:underline">
                                        Linked: {{ $nativeLabel }}
                                    </a>
                                </div>
                            @endif
                            @if($element->comments && $attachedFiles->count() === 0)
                                <div class="mt-2 text-xs text-slate-400 italic bg-slate-900/60 p-2 rounded border border-slate-800">
                                    {{ $element->comments }}
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm whitespace-nowrap align-top">
                            @if($statusVal === 'approved')
                                <x-badge type="success">Approved</x-badge>
                            @elseif(in_array($statusVal, ['under_review', 'submitted']))
                                <x-badge type="warning">Under Review</x-badge>
                            @elseif($statusVal === 'rejected')
                                <x-badge type="danger">Rejected</x-badge>
                            @elseif(in_array($statusVal, ['not_applicable', 'waived']))
                                <x-badge type="info">N/A / Waived</x-badge>
                            @elseif($hasFiles)
                                <x-badge type="info">File Attached</x-badge>
                            @elseif($hasNative)
                                <x-badge type="success">Native Ready</x-badge>
                            @else
                                <span class="px-2 py-0.5 rounded text-xs font-semibold bg-rose-500/10 border border-rose-500/30 text-rose-400">
                                    Missing
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-300 whitespace-nowrap align-top">
                            {{ $element->reviewer->name ?? 'Quality System' }}
                        </td>
                        <td class="px-6 py-4 text-sm min-w-[400px]">
                            @if(count($jsFiles) > 0)
                                <div class="flex flex-col gap-2.5">
                                    @foreach($jsFiles as $fItem)
                                        <div class="p-3 bg-slate-900/90 rounded-lg border border-slate-800 hover:border-slate-700 transition-all space-y-2">
                                            <!-- Card Header: Tag, File Name, Size, Status -->
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex items-center gap-2">
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-blue-500/10 border border-blue-500/30 text-blue-400 font-medium">
                                                        {{ $fItem['tag'] }}
                                                    </span>
                                                    <span class="text-xs font-medium text-slate-200 truncate max-w-xs" title="{{ $fItem['name'] }}">
                                                        {{ $fItem['name'] }}
                                                    </span>
                                                    <span class="text-[11px] font-mono text-slate-500">
                                                        ({{ $fItem['size'] }})
                                                    </span>
                                                    @if($fItem['version'] > 1)
                                                        <span class="px-1.5 py-0.2 rounded text-[10px] font-mono bg-slate-800 text-slate-400 border border-slate-700">
                                                            v{{ $fItem['version'] }}
                                                        </span>
                                                    @endif
                                                </div>

                                                <!-- Status Badge -->
                                                <div>
                                                    @if($fItem['approval_status'] === 'approved')
                                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-500/10 border border-emerald-500/30 text-emerald-400">Approved</span>
                                                    @elseif($fItem['approval_status'] === 'rejected')
                                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-500/10 border border-rose-500/30 text-rose-400">Rejected</span>
                                                    @elseif(in_array($fItem['approval_status'], ['submitted', 'under_review']))
                                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-500/10 border border-amber-500/30 text-amber-400">In Review</span>
                                                    @elseif($fItem['approval_status'] === 'waived')
                                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-500/10 border border-indigo-500/30 text-indigo-400">Waived</span>
                                                    @else
                                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-800 border border-slate-700 text-slate-400">Pending</span>
                                                    @endif
                                                </div>
                                            </div>

                                            <!-- Card Body: Expiration & Remarks -->
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-xs pt-1.5 border-t border-slate-800/80">
                                                <div>
                                                    <span class="text-slate-400 text-[11px] block mb-0.5">Expiration:</span>
                                                    @if($fItem['is_expired'])
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-medium bg-rose-500/10 border border-rose-500/30 text-rose-400">
                                                            Expired ({{ $fItem['expiration_date'] }})
                                                        </span>
                                                    @elseif($fItem['expires_soon'])
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-medium bg-amber-500/10 border border-amber-500/30 text-amber-400">
                                                            Expires soon: {{ $fItem['expiration_date'] }}
                                                        </span>
                                                    @elseif($fItem['expiration_date'])
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-medium bg-emerald-500/10 border border-emerald-500/30 text-emerald-400">
                                                            Valid to {{ $fItem['expiration_date'] }}
                                                        </span>
                                                    @else
                                                        <span class="text-[11px] text-slate-500">No expiration</span>
                                                    @endif
                                                </div>

                                                <div>
                                                    <span class="text-slate-400 text-[11px] block mb-0.5">Auditor Remark:</span>
                                                    @if(!empty($fItem['audit_remarks']))
                                                        <div class="text-[11px] text-slate-200 bg-slate-950/70 px-2 py-1 rounded border border-slate-800 truncate" title="{{ $fItem['audit_remarks'] }}">
                                                            {{ $fItem['audit_remarks'] }}
                                                        </div>
                                                    @else
                                                        <span class="text-[11px] text-slate-500 italic">None</span>
                                                    @endif
                                                </div>
                                            </div>

                                            <!-- Card Footer: Attribution & Actions -->
                                            <div class="flex flex-wrap items-center justify-between pt-1.5 border-t border-slate-800/80 text-[10px] text-slate-500 gap-2">
                                                <div>
                                                    Uploaded by {{ $fItem['uploader_name'] }}
                                                    @if($fItem['uploaded_at'])
                                                        ({{ $fItem['uploaded_at'] }})
                                                    @endif
                                                </div>

                                                <div class="flex items-center gap-1.5">
                                                    <!-- Preview & Audit -->
                                                    <button type="button" x-on:click="
                                                        previewFilesList = {{ json_encode($jsFiles) }};
                                                        previewUrl = '{{ $fItem['url'] }}';
                                                        previewTitle = '{{ addslashes($element->element_name) }}';
                                                        previewElementId = {{ $element->id }};
                                                        activeFileId = {{ $fItem['id'] }};
                                                        activeFileStatus = '{{ $fItem['approval_status'] }}';
                                                        activeFileRemarks = '{{ addslashes($fItem['audit_remarks']) }}';
                                                        previewStatus = '{{ $statusVal }}';
                                                        previewComments = '{{ addslashes($element->comments ?? '') }}';
                                                        auditModalOpen = true;
                                                    " class="px-2 py-0.5 rounded text-[11px] font-medium bg-blue-600/20 border border-blue-500/40 text-blue-400 hover:bg-blue-600/30 transition-colors">
                                                        Audit
                                                    </button>

                                                    <!-- Direct Download -->
                                                    <a href="{{ $fItem['download_url'] }}" class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-800 border border-slate-700 text-slate-300 hover:bg-slate-700 transition-colors">
                                                        Download
                                                    </a>

                                                    <!-- Edit Metadata -->
                                                    @if($fItem['id'] > 0)
                                                        <button type="button" x-on:click="
                                                            editFileId = {{ $fItem['id'] }};
                                                            editFileTag = '{{ addslashes($fItem['tag']) }}';
                                                            editFileExpiration = '{{ $fItem['expiration_date'] ?? '' }}';
                                                            editFileRemarks = '{{ addslashes($fItem['audit_remarks']) }}';
                                                            editFileStatus = '{{ $fItem['approval_status'] }}';
                                                            editFileModalOpen = true;
                                                        " class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-800 border border-slate-700 text-slate-300 hover:bg-slate-700 transition-colors">
                                                            Edit
                                                        </button>

                                                        <form action="{{ route('ppap.element-files.destroy', $fItem['id']) }}" method="POST" class="inline" onsubmit="return confirm('Remove this document attachment?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="px-2 py-0.5 rounded text-[11px] font-medium bg-rose-500/10 border border-rose-500/30 text-rose-400 hover:bg-rose-500/20 transition-colors">
                                                                Remove
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-slate-500 text-xs italic">No documents attached</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm font-medium whitespace-nowrap align-top">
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

        <!-- Inline Multi-PDF Audit Viewer Modal (Split Pane) -->
        <div x-show="auditModalOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" x-transition>
            <div class="bg-slate-900 border border-slate-700 rounded-2xl w-full max-w-6xl h-[88vh] flex flex-col shadow-2xl overflow-hidden">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-800 flex justify-between items-center bg-slate-900/90">
                    <div>
                        <h3 class="text-base font-semibold text-slate-100" x-text="'Audit: ' + previewTitle"></h3>
                        <!-- Multi-file file switcher tabs -->
                        <div class="flex items-center gap-2 mt-2" x-show="previewFilesList.length > 1">
                            <span class="text-xs text-slate-400">Documents:</span>
                            <template x-for="(f, idx) in previewFilesList" :key="idx">
                                <button type="button" x-on:click="
                                    previewUrl = f.url;
                                    activeFileId = f.id;
                                    activeFileStatus = f.approval_status;
                                    activeFileRemarks = f.audit_remarks;
                                " :class="previewUrl === f.url ? 'bg-blue-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700'" class="px-2.5 py-1 rounded text-xs font-medium transition-colors flex items-center gap-1.5">
                                    <span class="opacity-80" x-text="f.tag"></span>: <span x-text="f.name"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <button type="button" x-on:click="auditModalOpen = false" class="text-slate-400 hover:text-slate-200 text-xs font-semibold uppercase tracking-wider">Close</button>
                </div>

                <!-- Modal Body Split Pane -->
                <div class="flex-1 grid grid-cols-1 lg:grid-cols-3 overflow-hidden">
                    <!-- Left: Inline PDF Viewer (2 Columns) -->
                    <div class="lg:col-span-2 bg-slate-950 p-2 border-r border-slate-800 h-full flex flex-col">
                        <template x-if="previewUrl">
                            <iframe :src="previewUrl" class="w-full h-full rounded-lg border-0"></iframe>
                        </template>
                    </div>

                    <!-- Right: Auditor Sign-off Form (1 Column) -->
                    <div class="p-6 overflow-y-auto bg-slate-900 flex flex-col justify-between space-y-6">
                        <!-- File-Specific Audit Sign-off Form -->
                        <template x-if="activeFileId && activeFileId > 0">
                            <form x-bind:action="'{{ url('/ppap/element-files') }}/' + activeFileId + '/audit'" method="POST" class="space-y-4">
                                @csrf
                                <div class="border-b border-slate-800 pb-2">
                                    <h4 class="text-xs font-semibold text-blue-400 uppercase tracking-wider">Document Sign-Off</h4>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-300 mb-1">Status</label>
                                    <select name="approval_status" x-model="activeFileStatus" class="w-full bg-slate-800 border border-slate-700 rounded-lg px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-blue-500">
                                        <option value="approved">Approved</option>
                                        <option value="submitted">Under Review</option>
                                        <option value="rejected">Rejected</option>
                                        <option value="waived">Waived</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-300 mb-1">Inspection Notes / Remarks</label>
                                    <textarea name="audit_remarks" x-model="activeFileRemarks" rows="3" placeholder="Enter findings for this cert..." class="w-full bg-slate-800 border border-slate-700 rounded-lg p-2.5 text-xs text-slate-200 focus:outline-none focus:border-blue-500"></textarea>
                                </div>

                                <x-button variant="primary" type="submit" class="text-xs py-1.5 w-full">Save Document Decision</x-button>
                            </form>
                        </template>

                        <!-- Overall Element-Level Sign-off Form -->
                        <form x-bind:action="'{{ url('/ppap/' . $ppap->id . '/elements') }}/' + previewElementId" method="POST" class="space-y-4 pt-4 border-t border-slate-800">
                            @csrf
                            @method('PUT')

                            <div class="border-b border-slate-800 pb-2">
                                <h4 class="text-xs font-semibold text-slate-200 uppercase tracking-wider">Element Gate Sign-Off</h4>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-300 mb-1">Element Status</label>
                                <select name="status" x-model="previewStatus" class="w-full bg-slate-800 border border-slate-700 rounded-lg px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-blue-500">
                                    <option value="approved">Approved</option>
                                    <option value="submitted">Under Review</option>
                                    <option value="rejected">Rejected</option>
                                    <option value="waived">N/A / Waived</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-300 mb-1">Element Comments</label>
                                <textarea name="comments" x-model="previewComments" rows="3" placeholder="General comments..." class="w-full bg-slate-800 border border-slate-700 rounded-lg p-2.5 text-xs text-slate-200 focus:outline-none focus:border-blue-500"></textarea>
                            </div>

                            <div class="pt-2 flex items-center justify-between">
                                <x-button variant="secondary" type="button" x-on:click="auditModalOpen = false" class="text-xs py-1.5">Close</x-button>
                                <x-button variant="primary" type="submit" class="text-xs py-1.5">Save Element Status</x-button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Document Metadata Modal -->
        <div x-show="editFileModalOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" x-transition>
            <div class="bg-slate-900 border border-slate-700 rounded-2xl w-full max-w-lg p-6 shadow-2xl space-y-4">
                <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                    <h3 class="text-base font-semibold text-slate-100">Edit Document Details</h3>
                    <button type="button" x-on:click="editFileModalOpen = false" class="text-slate-400 hover:text-slate-200 text-xs font-semibold uppercase tracking-wider">Close</button>
                </div>

                <form x-bind:action="'{{ url('/ppap/element-files') }}/' + editFileId" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')
                    
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Document Sub-Type Tag</label>
                        <select name="document_tag" x-model="editFileTag" class="w-full bg-slate-800 border border-slate-700 rounded-lg px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-blue-500">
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
                        <label class="block text-xs font-medium text-slate-300 mb-1">Expiration Date (Optional)</label>
                        <input type="date" name="expiration_date" x-model="editFileExpiration" class="w-full bg-slate-800 border border-slate-700 rounded-lg px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-blue-500" />
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Remarks / Notes</label>
                        <textarea name="audit_remarks" x-model="editFileRemarks" rows="3" placeholder="Inspection notes or findings..." class="w-full bg-slate-800 border border-slate-700 rounded-lg p-3 text-xs text-slate-200 focus:outline-none focus:border-blue-500"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Replace File (Optional)</label>
                        <input type="file" name="replacement_file" class="block w-full text-xs text-slate-400 file:mr-2 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:bg-slate-700 file:text-slate-200 hover:file:bg-slate-600" />
                    </div>

                    <div class="pt-3 border-t border-slate-800 flex justify-end space-x-3">
                        <x-button variant="secondary" type="button" x-on:click="editFileModalOpen = false" class="text-xs">Cancel</x-button>
                        <x-button variant="primary" type="submit" class="text-xs">Save Changes</x-button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Batch PDF Upload Modal -->
        <div x-show="batchModalOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" x-transition>
            <div class="bg-slate-900 border border-slate-700 rounded-2xl w-full max-w-3xl p-6 shadow-2xl space-y-6">
                <div class="flex justify-between items-center border-b border-slate-800 pb-4">
                    <h3 class="text-base font-semibold text-slate-100">Batch Upload PDFs</h3>
                    <button type="button" x-on:click="batchModalOpen = false" class="text-slate-400 hover:text-slate-200 text-xs font-semibold uppercase tracking-wider">Close</button>
                </div>

                <form action="{{ route('ppap.batch-vault', $ppap) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <p class="text-xs text-slate-400">Select up to 3 PDF files and assign each file to its corresponding PPAP element.</p>

                    @for($i = 0; $i < 3; $i++)
                        <div class="p-3 bg-slate-800/60 rounded-xl border border-slate-700/50 space-y-2">
                            <div class="text-xs font-semibold text-slate-300">Document #{{ $i + 1 }}</div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-400 mb-1">Target Element</label>
                                    <select name="uploads[{{ $i }}][element_id]" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-slate-200">
                                        <option value="">-- Select Element --</option>
                                        @foreach($ppap->elements as $el)
                                            <option value="{{ $el->id }}">{{ $el->element_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-400 mb-1">Document Tag</label>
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
                                    <label class="block text-[11px] font-medium text-slate-400 mb-1">PDF File</label>
                                    <input type="file" name="uploads[{{ $i }}][file]" class="block w-full text-xs text-slate-400 file:mr-2 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:bg-slate-700 file:text-slate-200 hover:file:bg-slate-600" />
                                </div>
                            </div>
                        </div>
                    @endfor

                    <div class="pt-4 flex justify-end space-x-3 border-t border-slate-800">
                        <x-button variant="secondary" type="button" x-on:click="batchModalOpen = false">Cancel</x-button>
                        <x-button variant="primary" type="submit">Upload Documents</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Page-Level Single Element Upload Modals --}}
@foreach($ppap->elements as $element)
    @php
        $statusVal = $element->approval_status instanceof \App\Enums\PpapElementStatus ? $element->approval_status->value : (string)$element->approval_status;
    @endphp
    <x-modal name="upload-modal-{{ $element->id }}" title="Upload Document: {{ $element->element_name }}">
        <form action="{{ route('ppap.elements.update', [$ppap, $element]) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1">Select Document (PDF / Image / Excel)</label>
                <input type="file" name="file" class="block w-full text-sm text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-slate-700 file:text-slate-200 hover:file:bg-slate-600" required />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Document Tag</label>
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
                    <label class="block text-xs font-medium text-slate-300 mb-1">Expiration Date (Optional)</label>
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

            <x-textarea id="comments_{{ $element->id }}" name="comments" label="Remarks & Notes" rows="3" placeholder="Inspection notes or remarks...">{{ $element->comments }}</x-textarea>

            <div class="pt-4 flex justify-end space-x-3">
                <x-button variant="secondary" type="button" x-on:click="$dispatch('close-modal', 'upload-modal-{{ $element->id }}')">Cancel</x-button>
                <x-button variant="primary" type="submit">Save Document</x-button>
            </div>
        </form>
    </x-modal>
@endforeach
@endsection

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
        $isWaived = $el->isWaived();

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
    drawerOpen: false,
    drawerElement: null,
    activeFileIndex: 0,
    activeFile: null,
    batchModalOpen: false,
    editFileModalOpen: false,
    editFileId: null,
    editFileTag: '',
    editFileExpiration: '',
    editFileRemarks: '',
    editFileStatus: 'pending',
    activeElementId: {{ session('active_element_id', 'null') }},
    activeFileIdFromSession: {{ session('active_file_id', 'null') }},

    init() {
        const targetId = this.activeElementId ? `element-${this.activeElementId}` : (window.location.hash ? window.location.hash.replace('#', '') : null);
        if (targetId) {
            this.$nextTick(() => {
                const target = document.getElementById(targetId);
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    target.classList.add('bg-blue-600/25', 'ring-1', 'ring-blue-500/50');
                    setTimeout(() => {
                        target.classList.remove('bg-blue-600/25', 'ring-1', 'ring-blue-500/50');
                    }, 3000);
                }
            });
        }
    },

    openDrawer(elData, fileIdx = 0) {
        this.drawerElement = elData;
        this.activeFileIndex = fileIdx;
        this.activeFile = (elData.files && elData.files.length > fileIdx) ? elData.files[fileIdx] : null;
        this.drawerOpen = true;
    },

    selectFile(idx) {
        this.activeFileIndex = idx;
        this.activeFile = this.drawerElement.files[idx] || null;
    },

    openEditModal(file) {
        this.editFileId = file.id;
        this.editFileTag = file.tag;
        this.editFileExpiration = file.expiration_date || '';
        this.editFileRemarks = file.audit_remarks || '';
        this.editFileStatus = file.approval_status;
        this.editFileModalOpen = true;
    }
}">

    <x-page-header title="Part Quality Vault: {{ $part->part_number ?? 'Part #' . $ppap->part_id }}">
        <x-slot:breadcrumbs>
            <x-breadcrumbs :links="['Part Quality Vaults' => route('ppap.index'), $part->part_number ?? 'Vault #' . $ppap->id => null]" />
        </x-slot:breadcrumbs>
        <x-slot:actions>
            <div class="flex items-center gap-2">
                @php
                    $pkgStatusVal = $ppap->status instanceof \BackedEnum ? $ppap->status->value : (string) $ppap->status;
                    $canSyncCsr = $ppap->part?->customer
                        && !in_array($pkgStatusVal, ['approved', 'released'], true)
                        && (auth()->user()?->isAdmin() || auth()->user()?->hasAnyRole(['quality_engineer', 'engineering']));
                @endphp
                @if($canSyncCsr)
                    <form action="{{ route('ppap.sync-csr', $ppap) }}" method="POST" class="inline">
                        @csrf
                        <x-button variant="secondary" type="submit" size="sm">Sync from Customer CSR</x-button>
                    </form>
                @endif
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

    <x-review-warning-banner :entity="$ppap" entityType="PpapPackage" label="PPAP Package" />

    <div class="space-y-6">
        <!-- Summary Stats Card -->
        <x-card header="Vault Summary & Readiness">
            <dl class="grid grid-cols-1 md:grid-cols-5 gap-6">
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Part</dt>
                    <dd class="mt-1 text-sm font-semibold">
                        @if($part)
                            <a href="{{ route('parts.show', $part) }}" class="text-blue-600 dark:text-blue-400 hover:underline">
                                {{ $part->part_number }}
                            </a>
                            <span class="text-xs text-slate-500 dark:text-slate-400 font-normal block truncate max-w-xs">{{ $part->name }}</span>
                        @else
                            <span class="text-slate-500 dark:text-slate-400 italic">Unassigned</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Drawing</dt>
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
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Readiness Score</dt>
                    <dd class="mt-1 text-sm font-mono font-bold {{ $readinessPercent === 100 ? 'text-emerald-600 dark:text-emerald-400' : ($readinessPercent >= 50 ? 'text-blue-600 dark:text-blue-400' : 'text-rose-600 dark:text-rose-400') }}">
                        {{ $fulfilledCount }}/{{ $totalElements }} ({{ $readinessPercent }}%)
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Certs Status</dt>
                    <dd class="mt-1">
                        @if($expiredCertsCount > 0)
                            <span class="px-2 py-0.5 rounded text-xs font-semibold bg-rose-500/10 border border-rose-500/30 text-rose-600 dark:text-rose-400">
                                {{ $expiredCertsCount }} Expired
                            </span>
                        @elseif($expiringSoonCount > 0)
                            <span class="px-2 py-0.5 rounded text-xs font-semibold bg-amber-500/10 border border-amber-500/30 text-amber-600 dark:text-amber-400">
                                {{ $expiringSoonCount }} Expiring Soon
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded text-xs font-semibold bg-emerald-500/10 border border-emerald-500/30 text-emerald-600 dark:text-emerald-400">
                                All Valid
                            </span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Submission Level</dt>
                    <dd class="mt-1 text-sm font-mono text-slate-900 dark:text-slate-100">
                        Level {{ $ppap->level }}
                        @if($ppap->submission_level)
                            <span class="text-xs text-slate-500">({{ $ppap->submission_level }})</span>
                        @endif
                    </dd>
                    @if($ppap->part?->customer)
                        @php $csr = $ppap->part->customer->getCsrProfile(); @endphp
                        <div class="mt-1 flex flex-wrap gap-1.5">
                            <span class="text-[11px] px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-mono">
                                Ppk &ge; {{ $csr['ppk_threshold'] }}
                            </span>
                            @if($csr['imds_required'])
                                <span class="text-[11px] px-1.5 py-0.5 rounded bg-cyan-500/10 border border-cyan-500/30 text-cyan-600 dark:text-cyan-400 font-mono">
                                    IMDS Required
                                </span>
                            @endif
                        </div>
                    @endif
                </div>
            </dl>
        </x-card>

        <!-- Element Filter Control Pills -->
        <x-card class="p-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" x-on:click="elementTab = 'all'" :class="elementTab === 'all' ? 'bg-blue-600 text-white' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-700'" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                        All Elements ({{ $totalElements }})
                    </button>
                    <button type="button" x-on:click="elementTab = 'missing'" :class="elementTab === 'missing' ? 'bg-rose-600 text-white' : 'bg-white dark:bg-slate-800 text-rose-300 hover:bg-slate-700'" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                        Missing Gaps ({{ $missingCount }})
                    </button>
                    <button type="button" x-on:click="elementTab = 'fulfilled'" :class="elementTab === 'fulfilled' ? 'bg-emerald-600 text-white' : 'bg-white dark:bg-slate-800 text-emerald-300 hover:bg-slate-700'" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                        Fulfilled ({{ $fulfilledCount }})
                    </button>
                    <button type="button" x-on:click="elementTab = 'native'" :class="elementTab === 'native' ? 'bg-indigo-600 text-white' : 'bg-white dark:bg-slate-800 text-indigo-300 hover:bg-slate-700'" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                        Native Modules ({{ $nativeCount }})
                    </button>
                </div>

                <div class="text-xs text-slate-500 dark:text-slate-400">
                    Filter: <span class="font-medium text-slate-800 dark:text-slate-200 capitalize" x-text="elementTab"></span>
                </div>
            </div>
        </x-card>

        <!-- 18-Element Vault Data Table (Compact & Scannable) -->
        <x-card header="AIAG 18-Element Checklist">
            <x-data-table :headers="['#', 'Element', 'Status', 'Reviewer', 'Vault Documents (Click to Inspect)', 'Actions']">
                @forelse($ppap->elements as $index => $element)
                    @php
                        $elName = strtolower($element->element_name);
                        $attachedFiles = $element->files;
                        $hasFiles = $attachedFiles->count() > 0 || !empty($element->file_path);
                        $statusVal = $element->approval_status instanceof \App\Enums\PpapElementStatus ? $element->approval_status->value : (string)$element->approval_status;
                        $isApproved = $statusVal === 'approved';
                        $isWaived = $element->isWaived();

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

                        // Build JSON structure for Alpine.js Drawer
                        $elementJsonFiles = [];
                        foreach ($attachedFiles as $f) {
                            $elementJsonFiles[] = [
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
                        if (empty($elementJsonFiles) && !empty($element->file_path)) {
                            $elementJsonFiles[] = [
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

                        $elementJson = [
                            'id' => $element->id,
                            'name' => $element->element_name,
                            'status' => $statusVal,
                            'comments' => $element->comments ?? '',
                            'files' => $elementJsonFiles,
                        ];
                    @endphp

                    <tr id="element-{{ $element->id }}" x-show="elementTab === 'all' || (elementTab === 'missing' && {{ $isMissing ? 'true' : 'false' }}) || (elementTab === 'fulfilled' && {{ $isFulfilled ? 'true' : 'false' }}) || (elementTab === 'native' && {{ $hasNative ? 'true' : 'false' }})" class="scroll-mt-28 transition-all duration-500 hover:bg-slate-700/20">
                        <td class="px-6 py-3.5 text-sm font-mono text-slate-500 dark:text-slate-400 whitespace-nowrap">
                            {{ $index + 1 }}
                        </td>
                        <td class="px-6 py-3.5 text-sm font-medium text-slate-900 dark:text-slate-100 min-w-[200px]">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span>{{ $element->element_name }}</span>
                                @php $reqType = $element->requirement_type ?? 'submit'; @endphp
                                @if($reqType === 'submit')
                                    <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-blue-500/10 border border-blue-500/30 text-blue-600 dark:text-blue-400">S</span>
                                @elseif($reqType === 'retain')
                                    <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-slate-500/10 border border-slate-500/30 text-slate-600 dark:text-slate-400">R</span>
                                @else
                                    <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-amber-500/10 border border-amber-500/30 text-amber-600 dark:text-amber-400">N/A</span>
                                @endif
                            </div>
                            @if($hasNative && $nativeRoute)
                                <div class="mt-1">
                                    <a href="{{ $nativeRoute }}" class="inline-flex items-center text-[11px] font-mono px-2 py-0.5 rounded bg-indigo-500/10 border border-indigo-500/30 text-indigo-400 hover:underline">
                                        Linked: {{ $nativeLabel }}
                                    </a>
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-3.5 text-sm whitespace-nowrap">
                            @if($statusVal === 'approved')
                                <x-badge type="success">Approved</x-badge>
                            @elseif(in_array($statusVal, ['under_review', 'submitted']))
                                <x-badge type="warning">In Review</x-badge>
                            @elseif($statusVal === 'rejected')
                                <x-badge type="danger">Rejected</x-badge>
                            @elseif($isWaived)
                                <x-badge type="info">N/A / Waived</x-badge>
                            @elseif($hasFiles)
                                <x-badge type="info">File Attached</x-badge>
                            @elseif($hasNative)
                                <x-badge type="success">Native Ready</x-badge>
                            @else
                                <span class="px-2 py-0.5 rounded text-xs font-semibold bg-rose-500/10 border border-rose-500/30 text-rose-600 dark:text-rose-400">
                                    Missing
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-3.5 text-sm text-slate-700 dark:text-slate-300 whitespace-nowrap">
                            {{ $element->reviewer->name ?? 'Quality System' }}
                        </td>
                        <td class="px-6 py-3.5 text-sm">
                            @if(count($elementJsonFiles) > 0)
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @foreach($elementJsonFiles as $fIdx => $fItem)
                                        <button type="button" x-on:click="openDrawer({{ json_encode($elementJson) }}, {{ $fIdx }})" 
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-white dark:bg-slate-800/90 border border-slate-200 dark:border-slate-700/80 hover:border-blue-500 hover:bg-slate-800 transition-colors text-left group">
                                            <span class="text-blue-600 dark:text-blue-400 font-mono text-[10px]">{{ $fItem['tag'] }}</span>
                                            <span class="text-slate-800 dark:text-slate-200 truncate max-w-[130px] group-hover:text-white" title="{{ $fItem['name'] }}">{{ $fItem['name'] }}</span>
                                            
                                            <!-- Mini Expiration Indicator Dot -->
                                            @if($fItem['is_expired'])
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-400" title="Expired: {{ $fItem['expiration_date'] }}"></span>
                                            @elseif($fItem['expires_soon'])
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400" title="Expires soon: {{ $fItem['expiration_date'] }}"></span>
                                            @endif

                                            <!-- Mini Status Pill -->
                                            @if($fItem['approval_status'] === 'approved')
                                                <span class="text-[10px] text-emerald-600 dark:text-emerald-400 font-bold" title="Approved">✓</span>
                                            @elseif($fItem['approval_status'] === 'rejected')
                                                <span class="text-[10px] text-rose-600 dark:text-rose-400 font-bold" title="Rejected">✗</span>
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-slate-500 text-xs italic">No documents attached</span>
                            @endif
                        </td>
                        <td class="px-6 py-3.5 text-sm font-medium whitespace-nowrap space-x-1.5">
                            @if(count($elementJsonFiles) > 0)
                                <x-button variant="secondary" class="text-xs py-1" x-on:click="openDrawer({{ json_encode($elementJson) }}, 0)">
                                    Inspect ({{ count($elementJsonFiles) }})
                                </x-button>
                            @endif
                            <x-button variant="secondary" class="text-xs py-1" x-on:click="$dispatch('open-modal', 'upload-modal-{{ $element->id }}')">
                                + Add
                            </x-button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                            No quality elements initialized for this vault.
                        </td>
                    </tr>
                @endforelse
            </x-data-table>
        </x-card>

        <!-- Slide-Over Document Inspector Drawer (Right Panel) -->
        <div x-show="drawerOpen" style="display: none;" class="fixed inset-0 z-50 overflow-hidden" x-transition:enter="transition-opacity ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition-opacity ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-slate-50 dark:bg-slate-950/70 backdrop-blur-sm transition-opacity" x-on:click="drawerOpen = false"></div>

            <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
                <div class="w-screen max-w-2xl bg-white dark:bg-slate-900 border-l border-slate-200 dark:border-slate-700 shadow-2xl flex flex-col justify-between"
                     x-show="drawerOpen"
                     x-transition:enter="transform transition ease-in-out duration-300"
                     x-transition:enter-start="translate-x-full"
                     x-transition:enter-end="translate-x-0"
                     x-transition:leave="transform transition ease-in-out duration-200"
                     x-transition:leave-start="translate-x-0"
                     x-transition:leave-end="translate-x-full">
                    
                    <!-- Drawer Header -->
                    <div class="p-6 border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 space-y-4">
                        <div class="flex items-start justify-between">
                            <div>
                                <div class="text-xs font-mono text-blue-600 dark:text-blue-400 uppercase tracking-wider">Quality Element Inspection</div>
                                <h3 class="text-lg font-bold text-slate-900 dark:text-slate-100 mt-0.5" x-text="drawerElement ? drawerElement.name : ''"></h3>
                            </div>
                            <button type="button" x-on:click="drawerOpen = false" class="text-slate-500 dark:text-slate-400 hover:text-slate-200 text-sm font-semibold p-1">
                                ✕
                            </button>
                        </div>

                        <!-- Multi-File Switcher (Wrapping, No Horizontal Scroll) -->
                        <template x-if="drawerElement && drawerElement.files && drawerElement.files.length > 1">
                            <div class="space-y-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-medium text-slate-700 dark:text-slate-300">Attached Documents (<span x-text="drawerElement.files.length"></span>)</span>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">Click to switch document</span>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="(f, idx) in drawerElement.files" :key="idx">
                                        <button type="button" x-on:click="selectFile(idx)" 
                                                :class="activeFileIndex === idx ? 'bg-blue-600 text-white border-blue-500 shadow-sm' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-700 border-slate-200 dark:border-slate-700'" 
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-medium border transition-colors flex items-center gap-1.5 text-left">
                                            <span class="opacity-80 font-mono text-[10px]" x-text="'#' + (idx + 1)"></span>
                                            <span class="font-semibold" x-text="f.tag"></span>
                                            <span class="text-slate-700 dark:text-slate-300 truncate max-w-[140px]" :class="activeFileIndex === idx ? 'text-blue-100' : ''" x-text="f.name"></span>
                                            <span x-show="f.is_expired" class="w-1.5 h-1.5 rounded-full bg-rose-400" title="Expired"></span>
                                            <span x-show="f.expires_soon" class="w-1.5 h-1.5 rounded-full bg-amber-400" title="Expires Soon"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Drawer Scrollable Body -->
                    <div class="flex-1 p-6 overflow-y-auto space-y-6">
                        <!-- Active File Detail Card -->
                        <template x-if="activeFile">
                            <div class="space-y-4">
                                <div class="p-4 bg-slate-50 dark:bg-slate-950/80 rounded-xl border border-slate-200 dark:border-slate-800 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-blue-500/10 border border-blue-500/30 text-blue-600 dark:text-blue-400 font-semibold" x-text="activeFile.tag"></span>
                                            <span class="text-sm font-semibold text-slate-900 dark:text-slate-100" x-text="activeFile.name"></span>
                                            <span class="text-xs font-mono text-slate-500 dark:text-slate-400" x-text="'(' + activeFile.size + ')'"></span>
                                            <span class="px-1.5 py-0.2 rounded text-[10px] font-mono bg-white dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700" x-show="activeFile.version > 1" x-text="'v' + activeFile.version"></span>
                                        </div>

                                        <span class="px-2 py-0.5 rounded text-xs font-semibold uppercase tracking-wider" 
                                              :class="{
                                                  'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30': activeFile.approval_status === 'approved',
                                                  'bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/30': activeFile.approval_status === 'rejected',
                                                  'bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/30': activeFile.approval_status === 'submitted' || activeFile.approval_status === 'under_review',
                                                  'bg-white dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700': activeFile.approval_status === 'pending'
                                              }" x-text="activeFile.approval_status">
                                        </span>
                                    </div>

                                    <!-- Expiration, Checksum & Uploader Metadata -->
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs pt-2 border-t border-slate-200 dark:border-slate-800/80 text-slate-500 dark:text-slate-400">
                                        <div>
                                            <span class="text-slate-500 block text-[11px]">Expiration Date:</span>
                                            <template x-if="activeFile.is_expired">
                                                <span class="text-rose-600 dark:text-rose-400 font-semibold" x-text="'Expired (' + activeFile.expiration_date + ')'"></span>
                                            </template>
                                            <template x-if="activeFile.expires_soon">
                                                <span class="text-amber-600 dark:text-amber-400 font-semibold" x-text="'Expires soon: ' + activeFile.expiration_date"></span>
                                            </template>
                                            <template x-if="!activeFile.is_expired && !activeFile.expires_soon && activeFile.expiration_date">
                                                <span class="text-emerald-600 dark:text-emerald-400 font-semibold" x-text="'Valid to ' + activeFile.expiration_date"></span>
                                            </template>
                                            <template x-if="!activeFile.expiration_date">
                                                <span class="text-slate-500">No expiration (Permanent)</span>
                                            </template>
                                        </div>

                                        <div>
                                            <span class="text-slate-500 block text-[11px]">Uploaded Attribution:</span>
                                            <span class="text-slate-700 dark:text-slate-300" x-text="'By ' + activeFile.uploader_name + ' on ' + activeFile.uploaded_at"></span>
                                        </div>
                                    </div>

                                    <template x-if="activeFile.sha256">
                                        <div class="text-[10px] font-mono text-slate-500 pt-1 border-t border-slate-200 dark:border-slate-800/60 flex items-center gap-1.5 truncate">
                                            <span class="text-slate-500 dark:text-slate-400">SHA-256:</span>
                                            <span class="truncate" x-text="activeFile.sha256" :title="activeFile.sha256"></span>
                                        </div>
                                    </template>

                                    <!-- Action Toolbar -->
                                    <div class="flex items-center gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                                        <a :href="activeFile.download_url" class="px-3 py-1 rounded text-xs font-medium bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 hover:bg-slate-700 transition-colors">
                                            Download File
                                        </a>

                                        <template x-if="activeFile.id > 0">
                                            <button type="button" x-on:click="openEditModal(activeFile)" class="px-3 py-1 rounded text-xs font-medium bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 hover:bg-slate-700 transition-colors">
                                                Edit Details
                                            </button>
                                        </template>

                                        <template x-if="activeFile.id > 0">
                                            <form :action="'{{ url('/ppap/element-files') }}/' + activeFile.id" method="POST" class="inline" onsubmit="return confirm('Remove this vault document?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-3 py-1 rounded text-xs font-medium bg-rose-500/10 border border-rose-500/30 text-rose-600 dark:text-rose-400 hover:bg-rose-500/20 transition-colors">
                                                    Remove
                                                </button>
                                            </form>
                                        </template>
                                    </div>
                                </div>

                                <!-- Inline Document Preview Box -->
                                <div>
                                    <div class="text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Document Preview</div>
                                    <div class="h-80 w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 overflow-hidden">
                                        <iframe :src="activeFile.url" class="w-full h-full border-0"></iframe>
                                    </div>
                                </div>

                                <!-- Specific Document Audit Decision Form -->
                                <template x-if="activeFile.id > 0">
                                    <form :action="'{{ url('/ppap/element-files') }}/' + activeFile.id + '/audit'" method="POST" class="p-4 bg-slate-50 dark:bg-slate-950/60 rounded-xl border border-slate-200 dark:border-slate-800 space-y-3">
                                        @csrf
                                        <div class="border-b border-slate-200 dark:border-slate-800 pb-1.5">
                                            <h4 class="text-xs font-semibold text-blue-600 dark:text-blue-400 uppercase tracking-wider">Document Audit Sign-Off</h4>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Record specific auditor findings and disposition for this certificate.</p>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Document Status</label>
                                            <select name="approval_status" x-model="activeFile.approval_status" class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500">
                                                <option value="approved">Approved</option>
                                                <option value="submitted">Under Review</option>
                                                <option value="rejected">Rejected</option>
                                                <option value="waived">Waived</option>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Inspection Notes / Heat Trace Remarks</label>
                                            <textarea name="audit_remarks" x-model="activeFile.audit_remarks" rows="2" placeholder="e.g. Tensile test results match drawing note 4..." class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500"></textarea>
                                        </div>

                                        <x-button variant="primary" type="submit" class="text-xs py-1.5 w-full">Save Document Sign-Off</x-button>
                                    </form>
                                </template>
                            </div>
                        </template>

                        <!-- Overall Element Gate Sign-off -->
                        <template x-if="drawerElement">
                            <form :action="'{{ url('/ppap/' . $ppap->id . '/elements') }}/' + drawerElement.id" method="POST" class="p-4 bg-slate-50 dark:bg-slate-950/40 rounded-xl border border-slate-200 dark:border-slate-800 space-y-3">
                                @csrf
                                @method('PUT')

                                <div class="border-b border-slate-200 dark:border-slate-800 pb-1.5">
                                    <h4 class="text-xs font-semibold text-slate-800 dark:text-slate-200 uppercase tracking-wider">Overall Element Gate Sign-Off</h4>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Applies to the entire AIAG Element # checklist milestone.</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Element Approval Disposition</label>
                                    <select name="status" x-model="drawerElement.status" class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500">
                                        <option value="approved">Approved</option>
                                        <option value="submitted">Under Review</option>
                                        <option value="rejected">Rejected</option>
                                        <option value="waived">N/A / Waived</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">General Element Comments</label>
                                    <textarea name="comments" x-model="drawerElement.comments" rows="2" placeholder="Overall review comments for this element..." class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500"></textarea>
                                </div>

                                <x-button variant="secondary" type="submit" class="text-xs py-1.5 w-full">Save Element Gate Status</x-button>
                            </form>
                        </template>
                    </div>

                    <!-- Drawer Footer -->
                    <div class="p-4 border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 flex justify-end">
                        <x-button variant="secondary" type="button" x-on:click="drawerOpen = false" class="text-xs">
                            Done Inspecting
                        </x-button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Document Details Modal -->
        <div x-show="editFileModalOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-slate-50 dark:bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" x-transition>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl w-full max-w-lg p-6 shadow-2xl space-y-4">
                <div class="flex justify-between items-center border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Edit Document Details</h3>
                    <button type="button" x-on:click="editFileModalOpen = false" class="text-slate-500 dark:text-slate-400 hover:text-slate-200 text-xs font-semibold uppercase tracking-wider">Close</button>
                </div>

                <form :action="'{{ url('/ppap/element-files') }}/' + editFileId" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')
                    
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Document Sub-Type Tag</label>
                        <select name="document_tag" x-model="editFileTag" class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500">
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
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Expiration Date (Optional)</label>
                        <input type="date" name="expiration_date" x-model="editFileExpiration" class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500" />
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Remarks & Notes</label>
                        <textarea name="audit_remarks" x-model="editFileRemarks" rows="3" placeholder="Inspection notes or findings..." class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-3 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Replace File (Optional)</label>
                        <input type="file" name="replacement_file" class="block w-full text-xs text-slate-500 dark:text-slate-400 file:mr-2 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:bg-slate-700 file:text-slate-200 hover:file:bg-slate-600" />
                        <p class="text-[10px] text-slate-500 mt-1">Replacing file increments version and updates SHA-256 checksum.</p>
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end space-x-3">
                        <x-button variant="secondary" type="button" x-on:click="editFileModalOpen = false" class="text-xs">Cancel</x-button>
                        <x-button variant="primary" type="submit" class="text-xs">Save Changes</x-button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Batch PDF Upload Modal -->
        <div x-show="batchModalOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-slate-50 dark:bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" x-transition>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl w-full max-w-3xl p-6 shadow-2xl space-y-6">
                <div class="flex justify-between items-center border-b border-slate-200 dark:border-slate-800 pb-4">
                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Batch Upload PDFs</h3>
                    <button type="button" x-on:click="batchModalOpen = false" class="text-slate-500 dark:text-slate-400 hover:text-slate-200 text-xs font-semibold uppercase tracking-wider">Close</button>
                </div>

                <form action="{{ route('ppap.batch-vault', $ppap) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <p class="text-xs text-slate-500 dark:text-slate-400">Select up to 3 PDF files and assign each file to its corresponding PPAP element.</p>

                    @for($i = 0; $i < 3; $i++)
                        <div class="p-3 bg-white dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700/50 space-y-2">
                            <div class="text-xs font-semibold text-slate-700 dark:text-slate-300">Document #{{ $i + 1 }}</div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Target Element</label>
                                    <select name="uploads[{{ $i }}][element_id]" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-slate-800 dark:text-slate-200">
                                        <option value="">-- Select Element --</option>
                                        @foreach($ppap->elements as $el)
                                            <option value="{{ $el->id }}">{{ $el->element_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Document Tag</label>
                                    <select name="uploads[{{ $i }}][document_tag]" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-slate-800 dark:text-slate-200">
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
                                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">PDF File</label>
                                    <input type="file" name="uploads[{{ $i }}][file]" class="block w-full text-xs text-slate-500 dark:text-slate-400 file:mr-2 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:bg-slate-700 file:text-slate-200 hover:file:bg-slate-600" />
                                </div>
                            </div>
                        </div>
                    @endfor

                    <div class="pt-4 flex justify-end space-x-3 border-t border-slate-200 dark:border-slate-800">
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
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Select Document (PDF / Image / Excel)</label>
                <input type="file" name="file" class="block w-full text-sm text-slate-500 dark:text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-slate-700 file:text-slate-200 hover:file:bg-slate-600" required />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Document Tag</label>
                    <select name="document_tag" class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500">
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
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Expiration Date (Optional)</label>
                    <input type="date" name="expiration_date" class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500" />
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

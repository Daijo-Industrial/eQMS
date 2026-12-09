@extends('layouts.app')

@section('title', 'Drawing Details - ' . $drawing->drawing_number)

@section('content')
<x-page-header title="Drawing: {{ $drawing->drawing_number }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Drawings' => route('drawings.index'), $drawing->drawing_number => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <div class="flex items-center space-x-3">
            <a href="{{ route('drawings.index') }}">
                <x-button variant="secondary">Back to List</x-button>
            </a>
            @php $drawingStatusVal = $drawing->status instanceof \App\Enums\DocumentStatus ? $drawing->status->value : (string)$drawing->status; @endphp
            @if($drawingStatusVal === 'draft' || $drawingStatusVal === 'review_required')
                <form action="{{ route('drawings.request-approval', $drawing) }}" method="POST" class="inline">
                    @csrf
                    <x-button type="submit" variant="primary">
                        <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                        </svg>
                        Submit for Approval
                    </x-button>
                </form>
            @elseif($drawingStatusVal === 'active' || $drawingStatusVal === 'released')
                <a href="{{ route('change-requests.create', ['entity_type' => 'Drawing', 'entity_id' => $drawing->id]) }}">
                    <x-button variant="primary">
                        <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                        Request ECR
                    </x-button>
                </a>
            @endif
            @if($drawingStatusVal === 'draft' || $drawingStatusVal === 'review_required')
                <x-button variant="secondary" x-data x-on:click="$dispatch('open-modal', 'replace-draft-file')">Replace Draft File</x-button>
            @elseif($drawingStatusVal === 'active' || $drawingStatusVal === 'released')
                <x-button variant="secondary" x-data x-on:click="$dispatch('open-modal', 'add-revision')">Add New Revision</x-button>
            @endif
        </div>
    </x-slot:actions>
</x-page-header>

{{-- APQP Pipeline Traceability Navigation --}}
@if($drawing->part)
    <x-apqp-pipeline :part="$drawing->part" currentStage="drawing" />
@endif

{{-- Approval Rejection Warning Banner --}}
<x-rejection-banner :approvable="$drawing" />

<div class="space-y-6" x-data="{ 
    previewOpen: false, 
    previewUrl: '', 
    previewName: '', 
    previewExt: '',
    openPreview(url, name, ext) {
        this.previewUrl = url;
        this.previewName = name;
        this.previewExt = ext.toLowerCase();
        this.previewOpen = true;
    }
}">
    <!-- Overview Stats Card -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <x-card class="bg-white dark:bg-slate-800/80">
            <div class="text-xs text-slate-500 dark:text-slate-400 font-medium">Part Number</div>
            <div class="mt-1 text-lg font-semibold text-slate-900 dark:text-slate-100">
                @if($drawing->part)
                    <a href="{{ route('parts.show', $drawing->part) }}" class="text-blue-600 dark:text-blue-400 hover:underline">
                        {{ $drawing->part->part_number }}
                    </a>
                @else
                    <span class="text-slate-500">Unassigned</span>
                @endif
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 truncate">{{ $drawing->part?->name }}</div>
        </x-card>

        <x-card class="bg-white dark:bg-slate-800/80">
            <div class="text-xs text-slate-500 dark:text-slate-400 font-medium">Drawing Title</div>
            <div class="mt-1 text-lg font-semibold text-slate-900 dark:text-slate-100 truncate" title="{{ $drawing->title }}">
                {{ $drawing->title }}
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Owner: {{ $drawing->owner?->name ?? 'System' }}</div>
        </x-card>

        <x-card class="bg-white dark:bg-slate-800/80">
            <div class="text-xs text-slate-500 dark:text-slate-400 font-medium">Current Status</div>
            <div class="mt-2">
                @if($drawingStatusVal === 'active' || $drawingStatusVal === 'released')
                    <x-badge type="success">Active / Released</x-badge>
                @elseif($drawingStatusVal === 'pending_approval')
                    <x-badge type="secondary">Pending Approval</x-badge>
                @elseif($drawingStatusVal === 'review_required')
                    <x-badge type="warning">Review Required</x-badge>
                @elseif($drawingStatusVal === 'rejected')
                    <x-badge type="danger">Rejected</x-badge>
                @else
                    <x-badge type="info">Draft</x-badge>
                @endif
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400 mt-2">{{ $drawing->revisions->count() }} Revision(s) Recorded</div>
        </x-card>

        <x-card class="bg-white dark:bg-slate-800/80">
            <div class="text-xs text-slate-500 dark:text-slate-400 font-medium">Latest Revision</div>
            @php $latestRev = $drawing->revisions->last(); @endphp
            <div class="mt-1 text-lg font-semibold text-slate-900 dark:text-slate-100">
                {{ $latestRev ? $latestRev->revision : 'N/A' }}
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                Updated: {{ $latestRev ? $latestRev->created_at->format('M d, Y') : $drawing->created_at->format('M d, Y') }}
            </div>
        </x-card>
    </div>

    <!-- Revision History Table -->
    <x-card header="Revision History">
        <x-data-table :headers="['Rev', 'File Name', 'Notes / Changes', 'Author', 'Uploaded Date', 'Status', 'Actions']">
            @forelse($drawing->revisions as $revision)
                @php
                    $fileName = $revision->file_name ?? basename($revision->file_path);
                    $fileExt = pathinfo($fileName, PATHINFO_EXTENSION);
                    $previewUrl = route('drawings.revisions.preview', $revision);
                    $downloadUrl = route('drawings.revisions.download', $revision);
                @endphp
                <tr class="hover:bg-slate-700/30 transition-colors">
                    <td class="px-6 py-4 text-sm font-semibold text-blue-600 dark:text-blue-400">
                        {{ $revision->revision }}
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-800 dark:text-slate-200 font-medium">
                        <div class="flex items-center space-x-2">
                            <svg class="w-5 h-5 text-slate-500 dark:text-slate-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                            <span class="truncate max-w-xs" title="{{ $fileName }}">{{ $fileName }}</span>
                            @if($revision->file_size)
                                <span class="text-xs text-slate-500">({{ round($revision->file_size / 1024, 1) }} KB)</span>
                            @endif
                        </div>
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                        {{ $revision->notes ?? 'Initial Upload' }}
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">
                        {{ $revision->uploadedBy?->name ?? 'System' }}
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">
                        {{ $revision->created_at->format('M d, Y H:i') }}
                    </td>
                    <td class="px-6 py-4 text-sm">
                        @if($revision->approval_state === 'approved' || $revision->status === 'released')
                            <x-badge type="success">Released</x-badge>
                        @elseif($revision->approval_state === 'pending' || $drawingStatusVal === 'pending_approval')
                            <x-badge type="warning">Pending Review</x-badge>
                        @elseif($drawingStatusVal === 'review_required' && $loop->last)
                            <x-badge type="warning">Review Required</x-badge>
                        @else
                            <x-badge type="info">Draft</x-badge>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm">
                        <div class="flex items-center space-x-2">
                            <!-- Preview Button -->
                            <button 
                                type="button"
                                @click="openPreview('{{ $previewUrl }}', '{{ addslashes($fileName) }}', '{{ $fileExt }}')"
                                class="inline-flex items-center px-3 py-1.5 bg-blue-600/20 text-blue-600 dark:text-blue-400 hover:bg-blue-600/30 border border-blue-500/30 text-xs font-medium rounded-lg transition-colors"
                            >
                                <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.573 16.49 16.638 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                Preview
                            </button>

                            <!-- Download Link -->
                            <a 
                                href="{{ $downloadUrl }}" 
                                class="inline-flex items-center px-3 py-1.5 bg-slate-100 dark:bg-slate-700/50 text-slate-700 dark:text-slate-300 hover:bg-slate-700 hover:text-slate-100 border border-slate-600/50 text-xs font-medium rounded-lg transition-colors"
                                title="Download File"
                            >
                                <svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                </svg>
                                Download
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                        No drawing revisions uploaded yet. Click <strong>Add Revision</strong> above to upload a drawing file.
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-card>

    <!-- Drawing Characteristics Card -->
    @php
        $characteristics = $drawing->revisions->flatMap->characteristics;
        if($characteristics->isEmpty() && $drawing->part) {
            $characteristics = $drawing->part->characteristics;
        }
    @endphp
    <x-card header="Drawing Characteristics & Specifications (KCC / KPC)">
        <x-slot:action>
            @if(auth()->user()?->hasAnyRole(['admin', 'engineering', 'quality_engineer']))
                <x-button variant="primary" x-data x-on:click="$dispatch('open-modal', 'add-characteristic')">
                    <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Add Characteristic
                </x-button>
            @endif
        </x-slot:action>

        <x-data-table :headers="['#', 'Feature / Characteristic', 'Classification', 'Nominal Spec', 'Tolerance', 'Measurement Method', 'Actions']">
            @forelse($characteristics as $index => $char)
                <tr class="hover:bg-slate-700/30 transition-colors">
                    <td class="px-6 py-4 text-sm font-mono text-slate-500 dark:text-slate-400">
                        {{ $char->number ?? ($index + 1) }}
                    </td>
                    <td class="px-6 py-4 text-sm font-semibold text-slate-900 dark:text-slate-100">
                        {{ $char->name }}
                        @if($char->notes)
                            <span class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $char->notes }}</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm">
                        @if($char->type === 'key' || $char->is_critical)
                            <x-badge type="danger">Key / Critical (KPC)</x-badge>
                        @else
                            <x-badge type="info">Standard</x-badge>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm font-mono text-slate-800 dark:text-slate-200">
                        {{ $char->specification ?? 'N/A' }}
                    </td>
                    <td class="px-6 py-4 text-sm font-mono text-slate-800 dark:text-slate-200">
                        {{ $char->tolerance ?? 'N/A' }}
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                        {{ $char->measurement_method ?? 'Visual / Caliper' }}
                    </td>
                    <td class="px-6 py-4 text-sm space-x-2">
                        @if(auth()->user()?->hasAnyRole(['admin', 'engineering', 'quality_engineer']) && $drawingStatusVal !== 'rejected' && $drawingStatusVal !== 'pending_approval')
                            <button type="button" class="text-blue-600 dark:text-blue-400 hover:text-blue-300 text-xs font-semibold mr-2" x-data x-on:click="$dispatch('open-modal', 'edit-char-{{ $char->id }}')">
                                Edit
                            </button>

                            <form action="{{ route('drawings.characteristics.destroy', [$drawing, $char]) }}" method="POST" class="inline" onsubmit="return confirm('Remove characteristic?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 dark:text-rose-400 hover:text-rose-300 text-xs font-semibold">Delete</button>
                            </form>
                        @else
                            <span class="text-slate-500 text-xs italic">Read Only</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                        No key characteristics recorded for this drawing yet. Click <strong>Add Characteristic</strong> to define nominal specifications & tolerances.
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-card>

    <!-- File Preview Modal -->
    <div 
        x-show="previewOpen" 
        x-cloak 
        @keydown.escape.window="previewOpen = false"
        class="fixed inset-0 z-50 overflow-y-auto"
    >
        <!-- Overlay -->
        <div class="fixed inset-0 bg-slate-50 dark:bg-slate-950/80 backdrop-blur-sm transition-opacity" @click="previewOpen = false"></div>

        <!-- Modal Content Container -->
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-5xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
                <!-- Modal Header -->
                <div class="px-6 py-4 bg-white dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="p-2 bg-blue-600/20 text-blue-600 dark:text-blue-400 rounded-xl">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100" x-text="previewName"></h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Drawing File Viewer</p>
                        </div>
                    </div>

                    <div class="flex items-center space-x-3">
                        <a 
                            :href="previewUrl + '/../download'" 
                            class="inline-flex items-center px-3 py-1.5 bg-blue-600 text-white text-xs font-semibold rounded-lg hover:bg-blue-500 transition-colors"
                        >
                            <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                            Download Original
                        </a>
                        <button 
                            @click="previewOpen = false" 
                            type="button" 
                            class="p-2 text-slate-500 dark:text-slate-400 hover:text-slate-200 hover:bg-slate-800 rounded-lg transition-colors"
                        >
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Modal Body (Preview Viewport) -->
                <div class="flex-1 bg-slate-50 dark:bg-slate-950 p-4 min-h-[60vh] flex items-center justify-center overflow-auto">
                    <!-- PDF Viewer -->
                    <template x-if="previewExt === 'pdf'">
                        <iframe 
                            :src="previewUrl" 
                            class="w-full h-[70vh] rounded-xl border border-slate-200 dark:border-slate-800 bg-white"
                        ></iframe>
                    </template>

                    <!-- Image Viewer -->
                    <template x-if="['png', 'jpg', 'jpeg', 'gif', 'svg', 'webp'].includes(previewExt)">
                        <div class="flex items-center justify-center p-4">
                            <img 
                                :src="previewUrl" 
                                :alt="previewName" 
                                class="max-h-[70vh] max-w-full rounded-xl object-contain shadow-xl border border-slate-200 dark:border-slate-800" 
                            />
                        </div>
                    </template>

                    <!-- Non-previewable (CAD DWG / DXF / Other) Fallback -->
                    <template x-if="!['pdf', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp'].includes(previewExt)">
                        <div class="text-center p-8 max-w-md">
                            <div class="w-16 h-16 bg-white dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/60 rounded-2xl flex items-center justify-center mx-auto mb-4 text-blue-600 dark:text-blue-400">
                                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                </svg>
                            </div>
                            <h4 class="text-lg font-semibold text-slate-800 dark:text-slate-200 mb-2">CAD / Binary Format</h4>
                            <p class="text-sm text-slate-500 dark:text-slate-400 mb-6">
                                Direct in-browser visual preview is not supported for <span class="font-mono text-blue-600 dark:text-blue-400 font-semibold" x-text="'.' + previewExt"></span> CAD files. Please download the file to open in your local CAD software.
                            </p>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>

<x-modal name="replace-draft-file" title="Replace Draft Drawing File">
    <form action="{{ route('drawings.update-draft-file', $drawing) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
        @csrf
        <div>
            <label for="draft_file" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Select New File (PDF, Image, CAD) *</label>
            <input type="file" id="draft_file" name="file" required class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-2 text-sm text-slate-800 dark:text-slate-200">
        </div>
        <div>
            <label for="draft_notes" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Update Notes</label>
            <x-input id="draft_notes" name="notes" placeholder="e.g. Updated dimensions / fixed title block" class="w-full" />
        </div>
        <div class="flex justify-end space-x-3 pt-4 border-t border-slate-200 dark:border-slate-700">
            <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'replace-draft-file')">Cancel</x-button>
            <x-button type="submit" variant="primary">Replace File</x-button>
        </div>
    </form>
</x-modal>

<x-modal name="add-revision" title="Add Revision">
    <div class="p-6">
        <h2 class="text-lg font-medium text-slate-900 dark:text-slate-100 mb-4">Add Drawing Revision</h2>
        @include('drawings._revision-form', ['drawing' => $drawing])
    </div>
</x-modal>

<x-modal name="add-characteristic" title="Add Drawing Characteristic">
    <form action="{{ route('drawings.characteristics.store', $drawing) }}" method="POST" class="p-6 space-y-4">
        @csrf
        <div>
            <label for="char_name" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Characteristic / Feature Name *</label>
            <x-input id="char_name" name="name" required placeholder="e.g. Outer Diameter, Bore Depth, Flatness" class="w-full" />
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="char_type" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Classification *</label>
                <select id="char_type" name="type" required class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-2.5 text-sm text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-blue-500">
                    <option value="standard">Standard</option>
                    <option value="key">Key / Critical (KPC)</option>
                </select>
            </div>
            <div>
                <label for="specification" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Nominal Specification</label>
                <x-input id="specification" name="specification" placeholder="e.g. 300.0 mm" class="w-full" />
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="tolerance" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Tolerance</label>
                <x-input id="tolerance" name="tolerance" placeholder="e.g. ± 0.05 mm" class="w-full" />
            </div>
            <div>
                <label for="measurement_method" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Measurement Method</label>
                <x-input id="measurement_method" name="measurement_method" placeholder="e.g. CMM, Digital Micrometer" class="w-full" />
            </div>
        </div>

        <div>
            <label for="notes" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Notes / Instructions</label>
            <textarea id="notes" name="notes" rows="2" class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-2.5 text-sm text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-blue-500" placeholder="Optional inspection notes..."></textarea>
        </div>

        <div class="flex justify-end space-x-3 pt-4 border-t border-slate-200 dark:border-slate-700">
            <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'add-characteristic')">Cancel</x-button>
            <x-button type="submit" variant="primary">Save Characteristic</x-button>
        </div>
    </form>
</x-modal>

@foreach($characteristics as $char)
    <x-modal name="edit-char-{{ $char->id }}" focusable>
        <form action="{{ route('drawings.characteristics.update', [$drawing, $char]) }}" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-slate-700">
                <h3 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Edit Characteristic</h3>
                <button type="button" class="text-slate-500 dark:text-slate-400 hover:text-slate-200" x-on:click="$dispatch('close-modal', 'edit-char-{{ $char->id }}')">&times;</button>
            </div>

            <div>
                <label for="name_{{ $char->id }}" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Characteristic Name *</label>
                <x-input id="name_{{ $char->id }}" name="name" value="{{ old('name', $char->name) }}" required class="w-full" />
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="type_{{ $char->id }}" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Classification *</label>
                    <select id="type_{{ $char->id }}" name="type" class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-2.5 text-sm text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-blue-500">
                        <option value="standard" {{ old('type', $char->type) === 'standard' ? 'selected' : '' }}>Standard Feature</option>
                        <option value="key" {{ old('type', $char->type) === 'key' ? 'selected' : '' }}>Key / Critical (KPC)</option>
                    </select>
                </div>
                <div>
                    <label for="specification_{{ $char->id }}" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Nominal Specification</label>
                    <x-input id="specification_{{ $char->id }}" name="specification" value="{{ old('specification', $char->specification) }}" class="w-full" />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="tolerance_{{ $char->id }}" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Tolerance</label>
                    <x-input id="tolerance_{{ $char->id }}" name="tolerance" value="{{ old('tolerance', $char->tolerance) }}" class="w-full" />
                </div>
                <div>
                    <label for="measurement_method_{{ $char->id }}" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Measurement Method</label>
                    <x-input id="measurement_method_{{ $char->id }}" name="measurement_method" value="{{ old('measurement_method', $char->measurement_method) }}" class="w-full" />
                </div>
            </div>

            <div>
                <label for="notes_{{ $char->id }}" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Notes / Instructions</label>
                <textarea id="notes_{{ $char->id }}" name="notes" rows="2" class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-2.5 text-sm text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-blue-500">{{ old('notes', $char->notes) }}</textarea>
            </div>

            <div class="flex justify-end space-x-3 pt-4 border-t border-slate-200 dark:border-slate-700">
                <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'edit-char-{{ $char->id }}')">Cancel</x-button>
                <x-button type="submit" variant="primary">Update Characteristic</x-button>
            </div>
        </form>
    </x-modal>
@endforeach
@endsection

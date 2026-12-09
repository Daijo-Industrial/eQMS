@extends('layouts.app')

@section('title', 'Create DFMEA')

@section('content')
<x-page-header title="Create Design FMEA (DFMEA)">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['DFMEA' => route('dfmea.index'), 'Create DFMEA' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl" x-data="{ 
    selectedPartId: '{{ old('part_id', $selectedPartId ?? request('part_id')) }}', 
    partsMap: {{ json_encode($partsMetadata ?? []) }},
    selectedDrawingId: '{{ old('drawing_id') }}',
    number: '{{ old('number', $defaultNumber ?? '') }}',
    title: '{{ old('title', $defaultTitle ?? '') }}',
    description: '{{ old('description', $defaultDescription ?? '') }}',
    revision: '{{ old('revision', $defaultRevision ?? 'A.1') }}',
    get isCreationBlocked() {
        if (!this.selectedPartId || !this.partsMap[this.selectedPartId]) return false;
        const p = this.partsMap[this.selectedPartId];
        return p.has_active_dfmea && (!p.drawings || p.drawings.length <= 1);
    },
    onPartChange() {
        if (this.selectedPartId && this.partsMap[this.selectedPartId]) {
            const p = this.partsMap[this.selectedPartId];
            this.number = 'DFMEA-' + p.part_number;
            this.title = 'DFMEA: ' + p.name + ' (' + p.part_number + ')';
            this.description = 'Design Failure Mode and Effects Analysis (DFMEA) for Part ' + p.part_number;
            if (!this.revision) {
                this.revision = 'A.1';
            }
            if (p.drawings && p.drawings.length > 0) {
                this.selectedDrawingId = p.drawings[0].id;
            } else {
                this.selectedDrawingId = '';
            }
        }
    }
}" x-init="onPartChange()">
    <x-card>
        <form action="{{ route('dfmea.store') }}" method="POST" class="space-y-6">
            @csrf

            <div>
                <label for="part_id" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Target Part <span class="text-rose-500">*</span></label>
                <select id="part_id" name="part_id" x-model="selectedPartId" x-on:change="onPartChange()" required class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 text-sm">
                    <option value="">Select Target Part</option>
                    @foreach($parts as $part)
                        <option value="{{ $part->id }}" {{ old('part_id', $selectedPartId ?? request('part_id')) == $part->id ? 'selected' : '' }}>
                            {{ $part->part_number }} - {{ $part->name }} ({{ is_object($part->status) ? $part->status->label() : ucfirst($part->status) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Intelligent Drawing Selector (Appears only if Part has >1 Drawing) -->
            <template x-if="selectedPartId && partsMap[selectedPartId] && partsMap[selectedPartId].drawings && partsMap[selectedPartId].drawings.length > 1">
                <div>
                    <label for="drawing_id" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Target Blueprint Drawing <span class="text-rose-500">*</span></label>
                    <select id="drawing_id" name="drawing_id" x-model="selectedDrawingId" required class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 text-sm">
                        <template x-for="dwg in partsMap[selectedPartId].drawings" :key="dwg.id">
                            <option :value="dwg.id" x-text="dwg.drawing_number + ' - ' + dwg.title + ' (Rev ' + dwg.revision + ')'"></option>
                        </template>
                    </select>
                </div>
            </template>

            <!-- Strict Enforcement Notice for Single-Drawing Parts with Existing DFMEA -->
            <template x-if="isCreationBlocked">
                <div class="p-4 rounded-xl bg-rose-950/40 border border-rose-500/50 text-rose-200 space-y-3 text-sm">
                    <div class="font-bold text-rose-300 flex items-center space-x-2">
                        <span>Creation Blocked: Existing Active DFMEA Detected</span>
                    </div>
                    <p class="text-xs text-rose-200/90 leading-relaxed">
                        Part <strong class="text-rose-100" x-text="partsMap[selectedPartId].part_number"></strong> has only 1 blueprint drawing and already has an established DFMEA: 
                        <strong class="text-rose-100" x-text="partsMap[selectedPartId].existing_dfmea_code + ' (Rev ' + partsMap[selectedPartId].existing_dfmea_rev + ')'"></strong>.
                    </p>
                    <div class="p-3 rounded-lg bg-white dark:bg-slate-900/80 border border-rose-500/30 text-xs space-y-2">
                        <p class="font-semibold text-slate-800 dark:text-slate-200">You must choose one of the following options:</p>
                        <div class="flex flex-col sm:flex-row gap-2 pt-1">
                            <a :href="'/dfmea/' + partsMap[selectedPartId].existing_dfmea_id" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-white font-semibold text-xs transition-colors">
                                Review Existing DFMEA &rarr;
                            </a>
                            <a href="{{ route('change-requests.create') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-500 text-white font-semibold text-xs transition-colors">
                                Request ECR (Design Change) &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </template>

            <div>
                <label for="number" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">DFMEA Document #</label>
                <input type="text" id="number" name="number" x-model="number" :disabled="isCreationBlocked" placeholder="Auto-generated on part selection" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm font-mono disabled:opacity-50 disabled:cursor-not-allowed" />
            </div>

            <div>
                <label for="title" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">DFMEA Title / Subject</label>
                <input type="text" id="title" name="title" x-model="title" :disabled="isCreationBlocked" placeholder="Auto-generated on part selection" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm disabled:opacity-50 disabled:cursor-not-allowed" />
            </div>

            <div>
                <label for="revision" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Initial Revision Code</label>
                <input type="text" id="revision" name="revision" x-model="revision" required :disabled="isCreationBlocked" placeholder="A.1" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm font-mono disabled:opacity-50 disabled:cursor-not-allowed" />
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Description & Scope</label>
                <textarea id="description" name="description" x-model="description" rows="3" :disabled="isCreationBlocked" placeholder="Auto-generated scope" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm disabled:opacity-50 disabled:cursor-not-allowed"></textarea>
            </div>

            <div class="pt-4 flex justify-end space-x-3 border-t border-slate-200 dark:border-slate-800">
                <a href="{{ route('dfmea.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <button type="submit" :disabled="isCreationBlocked" :class="isCreationBlocked ? 'bg-slate-100 dark:bg-slate-700 text-slate-500 dark:text-slate-400 cursor-not-allowed' : 'bg-blue-600 hover:bg-blue-500 text-white'" class="px-5 py-2.5 rounded-lg font-medium text-sm transition-colors">
                    Create DFMEA
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection

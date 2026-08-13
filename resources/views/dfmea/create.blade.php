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
                <label for="part_id" class="block text-sm font-medium text-slate-300 mb-1">Target Part <span class="text-rose-500">*</span></label>
                <select id="part_id" name="part_id" x-model="selectedPartId" x-on:change="onPartChange()" required class="w-full bg-slate-900 border border-slate-700 text-slate-100 rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 text-sm">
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
                    <label for="drawing_id" class="block text-sm font-medium text-slate-300 mb-1">Target Blueprint Drawing <span class="text-rose-500">*</span></label>
                    <select id="drawing_id" name="drawing_id" x-model="selectedDrawingId" required class="w-full bg-slate-900 border border-slate-700 text-slate-100 rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 text-sm">
                        <template x-for="dwg in partsMap[selectedPartId].drawings" :key="dwg.id">
                            <option :value="dwg.id" x-text="dwg.drawing_number + ' - ' + dwg.title + ' (Rev ' + dwg.revision + ')'"></option>
                        </template>
                    </select>
                </div>
            </template>

            <!-- Dynamic Smart Lifecycle Acknowledgment Banners -->
            <template x-if="selectedPartId && partsMap[selectedPartId]">
                <div>
                    <!-- Case 1: Active Part with Existing Active DFMEA -->
                    <template x-if="partsMap[selectedPartId].status === 'active' && partsMap[selectedPartId].has_active_dfmea">
                        <div class="p-4 rounded-xl bg-amber-950/40 border border-amber-500/40 text-amber-200 space-y-2 text-sm">
                            <div class="font-semibold text-amber-300">Existing Active DFMEA Detected</div>
                            <p class="text-xs text-amber-200/90 leading-relaxed">
                                Active production part <strong class="text-amber-100" x-text="partsMap[selectedPartId].part_number"></strong> already has an established DFMEA: 
                                <strong class="text-amber-100" x-text="partsMap[selectedPartId].existing_dfmea_code + ' (Rev ' + partsMap[selectedPartId].existing_dfmea_rev + ')'"></strong>.
                            </p>
                            <div class="pt-1 flex flex-wrap gap-2 text-xs">
                                <a :href="'/dfmea/' + partsMap[selectedPartId].existing_dfmea_id" class="font-semibold text-amber-300 hover:underline">
                                    View Existing DFMEA &rarr;
                                </a>
                                <span class="text-amber-500/50">|</span>
                                <a href="{{ route('change-requests.create') }}" class="font-semibold text-blue-400 hover:underline">
                                    Submit Change Request (ECR) &rarr;
                                </a>
                            </div>
                        </div>
                    </template>

                    <!-- Case 2: Active Part without DFMEA -->
                    <template x-if="partsMap[selectedPartId].status === 'active' && !partsMap[selectedPartId].has_active_dfmea">
                        <div class="p-4 rounded-xl bg-yellow-950/40 border border-yellow-500/40 text-yellow-200 space-y-1 text-sm">
                            <div class="font-semibold text-yellow-300">Active Part Baseline Creation</div>
                            <p class="text-xs text-yellow-200/90">
                                Establishing initial baseline DFMEA for active production part <strong class="text-yellow-100" x-text="partsMap[selectedPartId].part_number"></strong>.
                            </p>
                        </div>
                    </template>

                    <!-- Case 3: Draft Part (NPD Phase) -->
                    <template x-if="partsMap[selectedPartId].status === 'draft'">
                        <div class="p-4 rounded-xl bg-emerald-950/40 border border-emerald-500/40 text-emerald-200 space-y-1 text-sm">
                            <div class="font-semibold text-emerald-300">New Product Development (NPD) Authoring</div>
                            <p class="text-xs text-emerald-200/90">
                                Authoring initial DFMEA for Draft Part <strong class="text-emerald-100" x-text="partsMap[selectedPartId].part_number"></strong>. This DFMEA is required prior to production release approval.
                            </p>
                        </div>
                    </template>
                </div>
            </template>

            <!-- DFMEA Document # (Auto-filled on part selection, fully editable) -->
            <div>
                <label for="number" class="block text-sm font-medium text-slate-300 mb-1">DFMEA Document #</label>
                <input type="text" id="number" name="number" x-model="number" placeholder="Auto-generated on part selection" class="w-full bg-slate-900 border border-slate-700 text-slate-100 rounded-lg p-2.5 text-sm font-mono" />
            </div>

            <div>
                <label for="title" class="block text-sm font-medium text-slate-300 mb-1">DFMEA Title / Subject</label>
                <input type="text" id="title" name="title" x-model="title" placeholder="Auto-generated on part selection" class="w-full bg-slate-900 border border-slate-700 text-slate-100 rounded-lg p-2.5 text-sm" />
            </div>

            <div>
                <label for="revision" class="block text-sm font-medium text-slate-300 mb-1">Initial Revision Code</label>
                <input type="text" id="revision" name="revision" x-model="revision" required placeholder="A.1" class="w-full bg-slate-900 border border-slate-700 text-slate-100 rounded-lg p-2.5 text-sm font-mono" />
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-300 mb-1">Description &amp; Scope</label>
                <textarea id="description" name="description" x-model="description" rows="3" placeholder="Auto-generated scope" class="w-full bg-slate-900 border border-slate-700 text-slate-100 rounded-lg p-2.5 text-sm"></textarea>
            </div>

            <div class="pt-4 flex justify-end space-x-3 border-t border-slate-800">
                <a href="{{ route('dfmea.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Create DFMEA</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

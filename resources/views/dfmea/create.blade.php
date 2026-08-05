@extends('layouts.app')

@section('title', 'Create DFMEA')

@section('content')
<x-page-header title="Create Design FMEA (DFMEA)">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['DFMEA' => route('dfmea.index'), 'Create DFMEA' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl" x-data="{ selectedPartId: '{{ old('part_id') }}', partsMap: {{ json_encode($partsMetadata ?? []) }} }">
    <x-card>
        <form action="{{ route('dfmea.store') }}" method="POST" class="space-y-6">
            @csrf

            <div>
                <label for="part_id" class="block text-sm font-medium text-slate-300 mb-1">Target Part <span class="text-rose-500">*</span></label>
                <select id="part_id" name="part_id" x-model="selectedPartId" required class="w-full bg-slate-900 border border-slate-700 text-slate-100 rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 sm:text-sm">
                    <option value="">Select Target Part</option>
                    @foreach($parts as $part)
                        <option value="{{ $part->id }}" {{ old('part_id', request('part_id')) == $part->id ? 'selected' : '' }}>
                        {{ $part->part_number }} - {{ $part->name }} ({{ is_object($part->status) ? $part->status->label() : ucfirst($part->status) }})
                    </option>
                    @endforeach
                </select>
            </div>

            <!-- Dynamic Smart Lifecycle Acknowledgment Banners -->
            <template x-if="selectedPartId && partsMap[selectedPartId]">
                <div>
                    <!-- Case 1: Active Part with Existing Active DFMEA -->
                    <template x-if="partsMap[selectedPartId].status === 'active' && partsMap[selectedPartId].has_active_dfmea">
                        <div class="p-4 rounded-xl bg-amber-950/40 border border-amber-500/40 text-amber-200 space-y-2 text-sm shadow-sm">
                            <div class="flex items-center space-x-2 font-semibold text-amber-300">
                                <svg class="w-5 h-5 text-amber-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <span>Existing Active DFMEA Detected</span>
                            </div>
                            <p class="text-xs text-amber-200/90 leading-relaxed">
                                Active production part <strong class="text-amber-100" x-text="partsMap[selectedPartId].part_number"></strong> already has an established DFMEA: 
                                <strong class="text-amber-100" x-text="partsMap[selectedPartId].existing_dfmea_code + ' (Rev ' + partsMap[selectedPartId].existing_dfmea_rev + ')'"></strong>.
                            </p>
                            <div class="pt-1 flex flex-wrap gap-2 text-xs">
                                <a :href="'/dfmea/' + partsMap[selectedPartId].existing_dfmea_id" class="inline-flex items-center font-semibold text-amber-300 hover:text-amber-100 underline">
                                    View Existing DFMEA &rarr;
                                </a>
                                <span class="text-amber-500/50">|</span>
                                <a href="{{ route('change-requests.create') }}" class="inline-flex items-center font-semibold text-blue-400 hover:text-blue-300 underline">
                                    Submit Change Request (ECR) &rarr;
                                </a>
                            </div>
                        </div>
                    </template>

                    <!-- Case 2: Active Part without DFMEA -->
                    <template x-if="partsMap[selectedPartId].status === 'active' && !partsMap[selectedPartId].has_active_dfmea">
                        <div class="p-4 rounded-xl bg-yellow-950/40 border border-yellow-500/40 text-yellow-200 space-y-1 text-sm shadow-sm">
                            <div class="flex items-center space-x-2 font-semibold text-yellow-300">
                                <svg class="w-5 h-5 text-yellow-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Active Part Baseline Creation</span>
                            </div>
                            <p class="text-xs text-yellow-200/90">
                                Establishing initial baseline DFMEA for active production part <strong class="text-yellow-100" x-text="partsMap[selectedPartId].part_number"></strong>.
                            </p>
                        </div>
                    </template>

                    <!-- Case 3: Draft Part (NPD Phase) -->
                    <template x-if="partsMap[selectedPartId].status === 'draft'">
                        <div class="p-4 rounded-xl bg-emerald-950/40 border border-emerald-500/40 text-emerald-200 space-y-1 text-sm shadow-sm">
                            <div class="flex items-center space-x-2 font-semibold text-emerald-300">
                                <svg class="w-5 h-5 text-emerald-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>New Product Development (NPD) Authoring</span>
                            </div>
                            <p class="text-xs text-emerald-200/90">
                                Authoring initial DFMEA for Draft Part <strong class="text-emerald-100" x-text="partsMap[selectedPartId].part_number"></strong>. This DFMEA is required prior to production release approval.
                            </p>
                        </div>
                    </template>
                </div>
            </template>

            <x-input id="title" name="title" label="DFMEA Title / Subject" value="{{ old('title') }}" placeholder="e.g. Front Brake Rotor Design Risk Analysis" required />

            <x-textarea id="description" name="description" label="Description & Scope" rows="3" placeholder="Brief scope of the design risk analysis...">{{ old('description') }}</x-textarea>

            <x-input id="revision" name="revision" label="Initial Revision" value="{{ old('revision', 'A.1') }}" required />

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('dfmea.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Create DFMEA</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

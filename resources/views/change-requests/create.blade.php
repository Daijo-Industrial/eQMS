@extends('layouts.app')

@section('title', 'Create Change Request')

@section('content')
<x-page-header title="Create Engineering Change Request (ECR)">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Change Requests' => route('change-requests.index'), 'Create ECR' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl" x-data="{ entityType: '{{ old('entity_type', request('entity_type', 'Part')) }}' }">
    <x-card>
        <form action="{{ route('change-requests.store') }}" method="POST" class="space-y-6">
            @csrf

            <x-input id="title" name="title" label="Title / Subject" value="{{ old('title') }}" placeholder="e.g. Modify tolerance on mounting bore" required />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-select id="entity_type" name="entity_type" label="Target Entity Type" x-model="entityType" required>
                    <option value="App\Models\Part" {{ old('entity_type', request('entity_type')) == 'Part' || old('entity_type', request('entity_type')) == 'App\Models\Part' ? 'selected' : '' }}>Part</option>
                    <option value="App\Models\Drawing" {{ old('entity_type', request('entity_type')) == 'Drawing' || old('entity_type', request('entity_type')) == 'App\Models\Drawing' ? 'selected' : '' }}>Drawing</option>
                </x-select>

                <div>
                    <!-- Target Part Selector -->
                    <div x-show="entityType.includes('Part')">
                        <label class="block text-sm font-medium text-slate-300 mb-1">Target Part</label>
                        <select name="entity_id" :disabled="!entityType.includes('Part')" required class="block w-full rounded-lg bg-slate-900 border border-slate-700 text-slate-100 text-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Select Part</option>
                            @foreach($parts as $part)
                                <option value="{{ $part->id }}" {{ old('entity_id', request('entity_id')) == $part->id ? 'selected' : '' }}>
                                    Part: {{ $part->part_number }} - {{ $part->name }} ({{ is_object($part->status) ? $part->status->label() : ucfirst($part->status) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Target Drawing Selector -->
                    <div x-show="entityType.includes('Drawing')" style="display: none;">
                        <label class="block text-sm font-medium text-slate-300 mb-1">Target Drawing</label>
                        <select name="entity_id" :disabled="!entityType.includes('Drawing')" required class="block w-full rounded-lg bg-slate-900 border border-slate-700 text-slate-100 text-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Select Drawing</option>
                            @foreach($drawings as $drawing)
                                <option value="{{ $drawing->id }}" {{ old('entity_id', request('entity_id')) == $drawing->id ? 'selected' : '' }}>
                                    Drawing: {{ $drawing->drawing_number }} - {{ $drawing->title }} ({{ is_object($drawing->status) ? $drawing->status->label() : ucfirst($drawing->status) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <x-select id="priority" name="priority" label="Priority" required>
                <option value="low" {{ old('priority') == 'low' ? 'selected' : '' }}>Low</option>
                <option value="medium" {{ old('priority', 'medium') == 'medium' ? 'selected' : '' }}>Medium</option>
                <option value="high" {{ old('priority') == 'high' ? 'selected' : '' }}>High</option>
                <option value="critical" {{ old('priority') == 'critical' ? 'selected' : '' }}>Critical</option>
            </x-select>

            <x-textarea id="description" name="description" label="Detailed Description & Reason for Change" rows="4" required placeholder="Explain why this change is needed and the expected quality impact...">{{ old('description') }}</x-textarea>

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('change-requests.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Submit Change Request</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

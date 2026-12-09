@extends('layouts.app')

@section('title', 'Create Work Instruction')

@section('content')
<x-page-header title="Create Work Instruction (Shopfloor SOP)">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Work Instructions' => route('work-instructions.index'), 'Create Work Instruction' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-3xl" x-data="{ selectedPartId: '{{ old('part_id') }}' }">
    <x-card>
        <form action="{{ route('work-instructions.store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="part_id" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Target Part</label>
                    <select id="part_id" name="part_id" x-model="selectedPartId" required class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 sm:text-sm">
                        <option value="">Select Part</option>
                        @foreach($parts as $part)
                            <option value="{{ $part->id }}" {{ old('part_id', request('part_id')) == $part->id ? 'selected' : '' }}>
                                {{ $part->part_number }} - {{ $part->name }} ({{ is_object($part->status) ? $part->status->label() : ucfirst($part->status) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="control_plan_id" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Linked Control Plan</label>
                    <select id="control_plan_id" name="control_plan_id" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 sm:text-sm">
                        <option value="">Select Control Plan (Optional)</option>
                        @foreach($controlPlans as $cp)
                            <option value="{{ $cp->id }}" x-show="!selectedPartId || selectedPartId == '{{ $cp->part_id }}'" {{ old('control_plan_id') == $cp->id ? 'selected' : '' }}>
                                {{ $cp->title }} (Part #{{ $cp->part_id }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <x-input id="title" name="title" label="Instruction Title" value="{{ old('title') }}" placeholder="e.g. Finish Turning Operation - Op 30" required />

            <x-input id="revision" name="revision" label="Initial Revision" value="{{ old('revision', 'A.1') }}" required />

            <x-textarea id="content" name="content" label="Standard Operating Procedure (SOP Steps)" rows="8" placeholder="Detailed step-by-step instructions for shopfloor operators..." required>{{ old('content') }}</x-textarea>

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('work-instructions.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Create Work Instruction</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

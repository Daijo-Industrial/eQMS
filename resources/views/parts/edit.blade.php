@extends('layouts.app')

@section('title', 'Parts Management')

@section('content')
<x-page-header title="Edit Part: {{ $part->part_number }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Parts' => route('parts.index'), $part->part_number => route('parts.show', $part), 'Edit' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    @if($errors->any())
        <div class="mb-6 p-4 bg-rose-500/10 border border-rose-500/30 rounded-xl text-rose-600 dark:text-rose-400 text-sm flex items-start space-x-3">
            <svg class="w-5 h-5 flex-shrink-0 mt-0.5 text-rose-600 dark:text-rose-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 01-18 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
            <div>
                <h4 class="font-semibold text-rose-300 mb-1">Please fix the following validation errors:</h4>
                <ul class="list-disc list-inside space-y-1 text-xs text-rose-600 dark:text-rose-400">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <x-card>
        <form action="{{ route('parts.update', $part) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-input 
                    id="part_number" 
                    name="part_number" 
                    label="Internal Part Number" 
                    value="{{ old('part_number', $part->part_number) }}" 
                    :error="$errors->first('part_number')" 
                    required 
                />

                <x-input 
                    id="name" 
                    name="name" 
                    label="Part Name" 
                    value="{{ old('name', $part->name) }}" 
                    :error="$errors->first('name')" 
                    required 
                />

                <x-input 
                    id="model" 
                    name="model" 
                    label="Model / Program" 
                    value="{{ old('model', $part->model) }}" 
                    :error="$errors->first('model')" 
                    placeholder="e.g. Model Y / Platform X"
                />
            </div>

            <!-- Customer & Supplier Relationships -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 p-4 rounded-xl bg-white dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800">
                <div>
                    <label for="supplier_id" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Assigned Vendor (Supplier)</label>
                    <select id="supplier_id" name="supplier_id" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-xs">
                        <option value="">Select Primary Supplier</option>
                        @foreach($suppliers ?? [] as $sup)
                            <option value="{{ $sup->id }}" {{ old('supplier_id', $part->supplier_id) == $sup->id ? 'selected' : '' }}>
                                {{ $sup->name }} ({{ $sup->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="customer_id" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">OEM Customer</label>
                    <select id="customer_id" name="customer_id" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-xs">
                        <option value="">Select OEM Customer</option>
                        @foreach($customers ?? [] as $cust)
                            <option value="{{ $cust->id }}" {{ old('customer_id', $part->customer_id) == $cust->id ? 'selected' : '' }}>
                                {{ $cust->name }} ({{ $cust->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="customer_part_number" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Customer Part #</label>
                    <input type="text" id="customer_part_number" name="customer_part_number" value="{{ old('customer_part_number', $part->customer_part_number) }}" placeholder="e.g. FORD-W3001-B" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-xs font-mono" />
                </div>
            </div>

            <x-textarea 
                id="description" 
                name="description" 
                label="Description" 
                rows="3"
                :error="$errors->first('description')"
            >{{ old('description', $part->description) }}</x-textarea>
            
            <div class="grid grid-cols-2 gap-4">
                <x-select 
                    id="status" 
                    name="status" 
                    label="Status"
                    :error="$errors->first('status')"
                >
                    <option value="draft" {{ old('status', $part->status) == 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="active" {{ old('status', $part->status) == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="obsolete" {{ old('status', $part->status) == 'obsolete' ? 'selected' : '' }}>Obsolete</option>
                </x-select>
                
                <x-input 
                    id="revision" 
                    name="revision" 
                    label="Current Revision" 
                    value="{{ old('revision', $part->revision) }}" 
                    :error="$errors->first('revision')"
                    required
                />
            </div>
            
            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('parts.show', $part) }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Update Part</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

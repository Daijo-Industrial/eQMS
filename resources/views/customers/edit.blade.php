@extends('layouts.app')

@section('title', 'Edit Customer Account')

@section('content')
<x-page-header title="Edit Customer: {{ $customer->name }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Customers' => route('customers.index'), $customer->name => route('customers.show', $customer), 'Edit' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('customers.update', $customer) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Customer Account Name <span class="text-rose-500">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name', $customer->name) }}" required class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm" />
                </div>

                <div>
                    <label for="code" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Customer Code <span class="text-rose-500">*</span></label>
                    <input type="text" id="code" name="code" value="{{ old('code', $customer->code) }}" required class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm font-mono uppercase" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="contact_name" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Contact Representative</label>
                    <input type="text" id="contact_name" name="contact_name" value="{{ old('contact_name', $customer->contact_name) }}" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm" />
                </div>

                <div>
                    <label for="contact_email" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Contact Email</label>
                    <input type="email" id="contact_email" name="contact_email" value="{{ old('contact_email', $customer->contact_email) }}" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm" />
                </div>

                <div>
                    <label for="contact_phone" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Contact Phone</label>
                    <input type="text" id="contact_phone" name="contact_phone" value="{{ old('contact_phone', $customer->contact_phone) }}" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm" />
                </div>
            </div>

            <div>
                <label for="status" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Status</label>
                <select id="status" name="status" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm">
                    <option value="active" {{ old('status', $customer->status) == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ old('status', $customer->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <div>
                <label for="address" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Address / Plant Locations</label>
                <textarea id="address" name="address" rows="2" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm">{{ old('address', $customer->address) }}</textarea>
            </div>

            <div>
                <label for="notes" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Customer Notes & Quality Specifications</label>
                <textarea id="notes" name="notes" rows="3" placeholder="Special customer quality requirements..." class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm">{{ old('notes', $customer->notes) }}</textarea>
            </div>

            <div class="pt-4 flex justify-end space-x-3 border-t border-slate-200 dark:border-slate-800">
                <a href="{{ route('customers.show', $customer) }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Update Customer Profile</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

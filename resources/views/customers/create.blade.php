@extends('layouts.app')

@section('title', 'New Customer Account')

@section('content')
<x-page-header title="Create Customer Account">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Customers' => route('customers.index'), 'New Customer' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('customers.store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Customer Account Name <span class="text-rose-500">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required placeholder="e.g. Ford Motor Company" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm" />
                </div>

                <div>
                    <label for="code" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Customer Code <span class="text-rose-500">*</span></label>
                    <input type="text" id="code" name="code" value="{{ old('code') }}" required placeholder="e.g. CUST-FORD" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm font-mono uppercase" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="contact_name" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Contact Representative</label>
                    <input type="text" id="contact_name" name="contact_name" value="{{ old('contact_name') }}" placeholder="e.g. Quality Engineer Manager" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm" />
                </div>

                <div>
                    <label for="contact_email" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Contact Email</label>
                    <input type="email" id="contact_email" name="contact_email" value="{{ old('contact_email') }}" placeholder="contact@customer.com" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm" />
                </div>

                <div>
                    <label for="contact_phone" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Contact Phone</label>
                    <input type="text" id="contact_phone" name="contact_phone" value="{{ old('contact_phone') }}" placeholder="+1-555-0199" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm" />
                </div>
            </div>

            <div>
                <label for="status" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Status</label>
                <select id="status" name="status" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm">
                    <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <div>
                <label for="address" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Address / Plant Locations</label>
                <textarea id="address" name="address" rows="2" placeholder="Plant location address" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm">{{ old('address') }}</textarea>
            </div>

            <div>
                <label for="notes" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Customer Notes & Quality Specifications</label>
                <textarea id="notes" name="notes" rows="3" placeholder="Special customer quality requirements..." class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-sm">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-4 flex justify-end space-x-3 border-t border-slate-200 dark:border-slate-800">
                <a href="{{ route('customers.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Create Customer Account</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

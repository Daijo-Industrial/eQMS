@extends('layouts.app')

@section('title', 'Create Change Request')

@section('content')
<x-page-header title="Create Engineering Change Request">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Change Requests' => route('change-requests.index'), 'Create' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-2xl">
    <x-card>
        <form action="{{ route('change-requests.store') }}" method="POST" class="space-y-6">
            @csrf

            <x-input id="title" name="title" label="Title / Subject" value="{{ old('title') }}" required />

            <x-select id="priority" name="priority" label="Priority" required>
                <option value="low" {{ old('priority') == 'low' ? 'selected' : '' }}>Low</option>
                <option value="medium" {{ old('priority') == 'medium' ? 'selected' : '' }}>Medium</option>
                <option value="high" {{ old('priority') == 'high' ? 'selected' : '' }}>High</option>
                <option value="critical" {{ old('priority') == 'critical' ? 'selected' : '' }}>Critical</option>
            </x-select>

            <x-textarea id="description" name="description" label="Detailed Description of Requested Change" rows="5" required>{{ old('description') }}</x-textarea>

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('change-requests.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Submit Request</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

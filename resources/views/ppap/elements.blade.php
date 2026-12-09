@extends('layouts.app')

@section('title', 'Manage PPAP Elements')

@section('content')
<x-page-header title="Manage PPAP Elements - Package #{{ $ppap->id }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['PPAP' => route('ppap.index'), 'Package #' . $ppap->id => route('ppap.show', $ppap), 'Elements' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<x-card>
    <div class="space-y-6">
        @forelse($ppap->elements as $element)
            <div class="p-4 border border-slate-200 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-800/50 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ $element->element_name }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Element #{{ $element->element_number ?? $loop->iteration }}</p>
                    </div>
                    <div>
                        @if($element->status === 'approved')
                            <x-badge type="success">Approved</x-badge>
                        @elseif($element->status === 'rejected')
                            <x-badge type="danger">Rejected</x-badge>
                        @elseif($element->status === 'submitted')
                            <x-badge type="warning">Submitted</x-badge>
                        @else
                            <x-badge type="info">Pending</x-badge>
                        @endif
                    </div>
                </div>

                <form action="{{ route('ppap.elements.update', [$ppap, $element]) }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-select id="status_{{ $element->id }}" name="status" label="Status" required>
                            <option value="pending" {{ $element->status == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="submitted" {{ $element->status == 'submitted' ? 'selected' : '' }}>Submitted</option>
                            <option value="approved" {{ $element->status == 'approved' ? 'selected' : '' }}>Approved</option>
                            <option value="rejected" {{ $element->status == 'rejected' ? 'selected' : '' }}>Rejected</option>
                        </x-select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Attachment File</label>
                        <input type="file" name="file" class="block w-full text-xs text-slate-500 dark:text-slate-400 file:mr-2 file:py-1 file:px-3 file:rounded file:border-0 file:bg-blue-600 file:text-white hover:file:bg-blue-500 cursor-pointer" />
                        @if($element->file_path)
                            <a href="{{ Storage::url($element->file_path) }}" target="_blank" class="text-xs text-blue-600 dark:text-blue-400 hover:underline mt-1 inline-block">View Current File</a>
                        @endif
                    </div>

                    <div>
                        <x-input id="comments_{{ $element->id }}" name="comments" label="Comments" value="{{ old('comments', $element->comments) }}" />
                    </div>

                    <div class="md:col-span-3 flex justify-end">
                        <x-button variant="primary" type="submit" size="sm">Save Element</x-button>
                    </div>
                </form>
            </div>
        @empty
            <div class="text-center py-8 text-slate-500 dark:text-slate-400">
                No PPAP elements configured for this package.
            </div>
        @endforelse
    </div>
</x-card>
@endsection

@extends('layouts.app')

@section('title', 'Supplier Submissions')

@section('content')
<x-page-header title="Supplier Submissions">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['PPAP' => null, 'Submissions' => null]" />
    </x-slot:breadcrumbs>
    @if(auth()->user()?->hasRole('supplier'))
    <x-slot:actions>
        <a href="{{ route('supplier-submissions.create') }}">
            <x-button variant="primary">
                <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                New Submission
            </x-button>
        </a>
    </x-slot:actions>
    @endif
</x-page-header>

<x-card>
    <x-data-table :headers="['ID', 'Supplier', 'PPAP Package Part', 'Revision', 'Status', 'Submitted At', 'Actions']">
        @forelse($submissions as $submission)
            <tr>
                <td class="px-6 py-4 text-sm font-mono text-slate-500 dark:text-slate-400">#{{ $submission->id }}</td>
                <td class="px-6 py-4 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    {{ $submission->supplier->name ?? 'N/A' }}
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300">
                    {{ $submission->ppapPackage->part->part_number ?? ('PPAP #' . $submission->ppap_package_id) }}
                </td>
                <td class="px-6 py-4 text-sm text-slate-700 dark:text-slate-300 font-mono">{{ $submission->revision }}</td>
                <td class="px-6 py-4 text-sm">
                    @php
                        $badgeType = match($submission->status) {
                            'approved' => 'success',
                            'rejected' => 'danger',
                            'submitted' => 'warning',
                            default => 'info'
                        };
                    @endphp
                    <x-badge :type="$badgeType">
                        {{ ucfirst($submission->status) }}
                    </x-badge>
                </td>
                <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">
                    {{ $submission->submitted_at ? $submission->submitted_at->format('M d, Y H:i') : '—' }}
                </td>
                <td class="px-6 py-4 text-sm">
                    <a href="{{ route('supplier-submissions.show', $submission) }}" class="text-blue-600 dark:text-blue-400 hover:underline">View & Review</a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-6 py-12">
                    <x-empty-state 
                        title="No supplier submissions found" 
                        message="Wait for incoming supplier uploads or log in as a supplier to submit."
                    >
                        @if(auth()->user()?->hasRole('supplier'))
                            <x-slot:action>
                                <a href="{{ route('supplier-submissions.create') }}">
                                    <x-button variant="primary">Create Submission</x-button>
                                </a>
                            </x-slot:action>
                        @endif
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-data-table>

    @if(method_exists($submissions, 'links'))
        <div class="mt-4">
            {{ $submissions->links() }}
        </div>
    @endif
</x-card>
@endsection

@extends('layouts.app')

@section('title', 'Submission #' . $supplierSubmission->id)

@section('content')
<x-page-header :title="'Submission #' . $supplierSubmission->id">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Submissions' => route('supplier-submissions.index'), '#' . $supplierSubmission->id => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('supplier-submissions.index') }}">
            <x-button variant="secondary">Back to List</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<div class="space-y-6 max-w-4xl">
    <x-card>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div>
                <h3 class="text-xs font-semibold uppercase text-slate-500 dark:text-slate-400 tracking-wider mb-1">Supplier</h3>
                <p class="text-slate-900 dark:text-slate-100 font-medium text-base">{{ $supplierSubmission->supplier->name ?? 'N/A' }}</p>
            </div>
            <div>
                <h3 class="text-xs font-semibold uppercase text-slate-500 dark:text-slate-400 tracking-wider mb-1">Status</h3>
                @php
                    $badgeType = match($supplierSubmission->status) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        'submitted' => 'warning',
                        default => 'info'
                    };
                @endphp
                <x-badge :type="$badgeType">
                    {{ ucfirst($supplierSubmission->status) }}
                </x-badge>
            </div>
            <div>
                <h3 class="text-xs font-semibold uppercase text-slate-500 dark:text-slate-400 tracking-wider mb-1">PPAP Package Part</h3>
                <p class="text-slate-800 dark:text-slate-200 text-sm font-mono">{{ $supplierSubmission->ppapPackage->part->part_number ?? ('PPAP #' . $supplierSubmission->ppap_package_id) }}</p>
            </div>
            <div>
                <h3 class="text-xs font-semibold uppercase text-slate-500 dark:text-slate-400 tracking-wider mb-1">Revision</h3>
                <p class="text-slate-800 dark:text-slate-200 text-sm font-mono">{{ $supplierSubmission->revision }}</p>
            </div>
            <div>
                <h3 class="text-xs font-semibold uppercase text-slate-500 dark:text-slate-400 tracking-wider mb-1">Submitted By</h3>
                <p class="text-slate-700 dark:text-slate-300 text-sm">{{ $supplierSubmission->submittedBy->name ?? 'System / Unknown' }}</p>
            </div>
            <div>
                <h3 class="text-xs font-semibold uppercase text-slate-500 dark:text-slate-400 tracking-wider mb-1">Submitted At</h3>
                <p class="text-slate-700 dark:text-slate-300 text-sm">{{ $supplierSubmission->submitted_at ? $supplierSubmission->submitted_at->format('M d, Y H:i:s') : '—' }}</p>
            </div>
        </div>

        <div class="border-t border-slate-200 dark:border-slate-700/50 pt-4">
            <h3 class="text-xs font-semibold uppercase text-slate-500 dark:text-slate-400 tracking-wider mb-2">Submission Notes</h3>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700/50 rounded-lg p-4 text-slate-800 dark:text-slate-200 text-sm whitespace-pre-wrap font-sans">
                {{ $supplierSubmission->comments ?: 'No comments recorded.' }}
            </div>
        </div>
    </x-card>

    @if($supplierSubmission->reviewedBy)
        <x-card>
            <h3 class="text-sm font-semibold uppercase text-slate-700 dark:text-slate-300 tracking-wider mb-4">Review Decision Record</h3>
            <div class="grid grid-cols-2 gap-4 text-sm mb-4">
                <div>
                    <span class="text-xs text-slate-500 dark:text-slate-400 block">Reviewed By</span>
                    <span class="text-slate-900 dark:text-slate-100 font-medium">{{ $supplierSubmission->reviewedBy->name }}</span>
                </div>
                <div>
                    <span class="text-xs text-slate-500 dark:text-slate-400 block">Reviewed At</span>
                    <span class="text-slate-900 dark:text-slate-100">{{ $supplierSubmission->reviewed_at ? $supplierSubmission->reviewed_at->format('M d, Y H:i:s') : '—' }}</span>
                </div>
            </div>
        </x-card>
    @else
        {{-- Review Action Box for Quality Engineers / Admin --}}
        <x-card>
            <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100 uppercase tracking-wider mb-4">Quality Engineer Review Action</h3>
            <form action="{{ route('supplier-submissions.status', $supplierSubmission) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-2">Decision</label>
                    <div class="flex gap-6">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="status" value="approved" class="text-emerald-500 bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 focus:ring-emerald-500" required>
                            <span class="text-emerald-600 dark:text-emerald-400 font-semibold text-sm">Approve Submission</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="status" value="rejected" class="text-rose-500 bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 focus:ring-rose-500" required>
                            <span class="text-rose-600 dark:text-rose-400 font-semibold text-sm">Reject Submission</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="comments" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Reviewer Feedback / Reason</label>
                    <textarea name="comments" id="comments" rows="3" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-3 text-slate-800 dark:text-slate-200 text-sm focus:outline-none focus:border-blue-500" placeholder="Provide notes or feedback regarding approval/rejection..."></textarea>
                </div>

                <div class="flex justify-end">
                    <x-button variant="primary" type="submit">Submit Decision</x-button>
                </div>
            </form>
        </x-card>
    @endif
</div>
@endsection

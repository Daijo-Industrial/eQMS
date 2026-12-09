@extends('layouts.app')

@section('title', 'Review Approval Request')

@section('content')
<x-page-header title="{{ $approval->title ?? ('Approval #' . $approval->id) }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Approvals' => route('approvals.index'), 'Review Request' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

@php
    $target = $approval->approvable;
    $targetType = class_basename($approval->approvable_type);
    $approvalStatus = is_object($approval->status) ? $approval->status->value : ($approval->status ?? '');
@endphp

<div class="space-y-6">
    <!-- Top Information Row -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-card header="Approval Request Info" class="lg:col-span-2">
            <dl class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Target Module</dt>
                    <dd class="mt-1 text-sm font-semibold text-blue-600 dark:text-blue-400">
                        <x-badge type="info">{{ $targetType }}</x-badge>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Requested By</dt>
                    <dd class="mt-1 text-sm text-slate-800 dark:text-slate-200">
                        {{ $approval->requestedBy?->name ?? 'System User' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Assigned Approver</dt>
                    <dd class="mt-1 text-sm text-slate-800 dark:text-slate-200">
                        {{ $approval->assignedTo?->name ?? 'Unassigned' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Status</dt>
                    <dd class="mt-1 text-sm">
                        @if($approvalStatus === 'approved')
                            <x-badge type="success">Approved</x-badge>
                        @elseif($approvalStatus === 'rejected')
                            <x-badge type="danger">Rejected</x-badge>
                        @else
                            <x-badge type="warning">Pending Review</x-badge>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Date Requested</dt>
                    <dd class="mt-1 text-sm text-slate-700 dark:text-slate-300">
                        {{ $approval->created_at ? $approval->created_at->format('M d, Y H:i A') : 'N/A' }}
                    </dd>
                </div>
            </dl>
        </x-card>

        <!-- Decision Form Card -->
        <x-card header="Approval Decision">
            @if($approvalStatus === 'pending')
                <div class="space-y-4">
                    <!-- Approve Form -->
                    <form action="{{ route('approvals.approve', $approval) }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <label for="approve_comments" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Approval Comments (Optional)</label>
                            <textarea id="approve_comments" name="comments" rows="2" class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-2 text-xs text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-blue-500" placeholder="Sign-off notes..."></textarea>
                        </div>
                        <x-button type="submit" variant="success" class="w-full justify-center">
                            <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                            Approve Request
                        </x-button>
                    </form>

                    <div class="border-t border-slate-200 dark:border-slate-700/50 pt-3">
                        <!-- Reject Form -->
                        <form action="{{ route('approvals.reject', $approval) }}" method="POST" class="space-y-3">
                            @csrf
                            <div>
                                <label for="reject_comments" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Rejection Reason (Required)</label>
                                <textarea id="reject_comments" name="comments" rows="2" required class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-2 text-xs text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-rose-500" placeholder="Reason for rejection..."></textarea>
                            </div>
                            <x-button type="submit" variant="danger" class="w-full justify-center">
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                Reject Request
                            </x-button>
                        </form>
                    </div>
                </div>
            @else
                <div class="p-4 bg-white dark:bg-slate-800/50 rounded-lg border border-slate-200 dark:border-slate-700/50 text-center">
                    <p class="text-sm text-slate-700 dark:text-slate-300 font-medium">Decision: <strong>{{ ucfirst($approvalStatus) }}</strong></p>
                </div>
            @endif
        </x-card>
    </div>

    <!-- DYNAMIC TARGET ENTITY REVIEW CARD -->
    @if($targetType === 'Drawing' && $target)
        {{-- ============================================================ --}}
        {{-- DRAWING REVIEW CARD WITH INLINE FILE PREVIEW                 --}}
        {{-- ============================================================ --}}
        @php
            $latestRev = $target->revisions->last();
            $fileName = $latestRev?->file_name ?? basename($latestRev?->file_path ?? '');
            $fileExt = pathinfo($fileName, PATHINFO_EXTENSION);
            $previewUrl = $latestRev ? route('drawings.revisions.preview', $latestRev) : null;
            $downloadUrl = $latestRev ? route('drawings.revisions.download', $latestRev) : null;
        @endphp
        <x-card header="Review Target: Drawing Details">
            <x-slot:action>
                <a href="{{ route('drawings.show', $target) }}" target="_blank">
                    <x-button variant="secondary" class="text-xs">
                        Open Full Drawing Page &rarr;
                    </x-button>
                </a>
            </x-slot:action>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left: Drawing Metadata -->
                <div class="space-y-4">
                    <div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Drawing Number</span>
                        <p class="text-base font-semibold text-slate-900 dark:text-slate-100 font-mono">{{ $target->drawing_number }}</p>
                    </div>
                    <div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Drawing Title</span>
                        <p class="text-sm text-slate-800 dark:text-slate-200">{{ $target->title }}</p>
                    </div>
                    <div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Parent Part Number</span>
                        <p class="text-sm text-slate-800 dark:text-slate-200">
                            @if($target->part)
                                <a href="{{ route('parts.show', $target->part) }}" class="text-blue-600 dark:text-blue-400 hover:underline">
                                    {{ $target->part->part_number }} - {{ $target->part->name }}
                                </a>
                            @else
                                <span class="text-slate-500 italic">Unassigned</span>
                            @endif
                        </p>
                    </div>
                    <div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Revision Pending Approval</span>
                        <p class="text-sm font-bold font-mono text-blue-600 dark:text-blue-400">{{ $latestRev->revision ?? 'A.1' }}</p>
                    </div>
                    @if($latestRev?->notes)
                        <div>
                            <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Revision Notes</span>
                            <p class="text-xs text-slate-700 dark:text-slate-300 italic bg-white dark:bg-slate-800/60 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700/50 mt-1">
                                "{{ $latestRev->notes }}"
                            </p>
                        </div>
                    @endif

                    @if($downloadUrl)
                        <div class="pt-2">
                            <a href="{{ $downloadUrl }}" class="inline-flex items-center px-3 py-2 bg-blue-600/20 text-blue-600 dark:text-blue-400 hover:bg-blue-600/30 border border-blue-500/30 text-xs font-semibold rounded-lg transition-colors">
                                <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                                Download Blueprint File
                            </a>
                        </div>
                    @endif
                </div>

                <!-- Right (2 cols): File Preview Embed -->
                <div class="lg:col-span-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700/60 rounded-xl p-4 flex flex-col items-center justify-center min-h-[350px]">
                    @if($previewUrl && in_array(strtolower($fileExt), ['pdf']))
                        <iframe src="{{ $previewUrl }}" class="w-full h-[380px] rounded-lg bg-white border border-slate-200 dark:border-slate-800"></iframe>
                    @elseif($previewUrl && in_array(strtolower($fileExt), ['png', 'jpg', 'jpeg', 'svg', 'webp']))
                        <img src="{{ $previewUrl }}" alt="Drawing Preview" class="max-h-[380px] max-w-full rounded-lg object-contain">
                    @else
                        <div class="text-center p-6">
                            <svg class="w-12 h-12 text-slate-600 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" /></svg>
                            <p class="text-sm text-slate-700 dark:text-slate-300 font-medium">CAD / Binary File ({{ strtoupper($fileExt) }})</p>
                            <p class="text-xs text-slate-500 mt-1">Direct browser preview is not supported for CAD formats. Click Download Blueprint File to inspect.</p>
                        </div>
                    @endif
                </div>
            </div>
        </x-card>

    @elseif($targetType === 'Part' && $target)
        {{-- ============================================================ --}}
        {{-- PART REVIEW CARD WITH APQP READINESS CHECKLIST               --}}
        {{-- ============================================================ --}}
        <x-card header="Review Target: Part Production Release">
            <x-slot:action>
                <a href="{{ route('parts.show', $target) }}" target="_blank">
                    <x-button variant="secondary" class="text-xs">
                        Open Full Part Page &rarr;
                    </x-button>
                </a>
            </x-slot:action>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Left: Part Info -->
                <div class="space-y-4">
                    <div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Part Number</span>
                        <p class="text-base font-semibold text-slate-900 dark:text-slate-100 font-mono">{{ $target->part_number }}</p>
                    </div>
                    <div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Part Name</span>
                        <p class="text-sm text-slate-800 dark:text-slate-200">{{ $target->name }}</p>
                    </div>
                    <div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Part Revision</span>
                        <p class="text-sm font-bold font-mono text-blue-600 dark:text-blue-400">{{ $target->revision }}</p>
                    </div>
                    @if($target->description)
                        <div>
                            <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Description</span>
                            <p class="text-xs text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-800/60 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700/50 mt-1">
                                {{ $target->description }}
                            </p>
                        </div>
                    @endif
                </div>

                <!-- Right: APQP Progress Meter -->
                <div>
                    <x-apqp-progress-meter :part="$target" />
                </div>
            </div>
        </x-card>

    @elseif($targetType === 'ChangeRequest' && $target)
        {{-- ============================================================ --}}
        {{-- CHANGE REQUEST (ECR) REVIEW CARD                             --}}
        {{-- ============================================================ --}}
        <x-card header="Review Target: Engineering Change Request (ECR)">
            <x-slot:action>
                <a href="{{ route('change-requests.show', $target) }}" target="_blank">
                    <x-button variant="secondary" class="text-xs">
                        Open ECR Page &rarr;
                    </x-button>
                </a>
            </x-slot:action>

            <div class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">ECR Number</span>
                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100 font-mono">{{ $target->number ?? ('ECR #' . $target->id) }}</p>
                    </div>
                    <div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Affected Entity</span>
                        <p class="text-sm font-semibold text-blue-600 dark:text-blue-400">{{ $target->entity_type }} #{{ $target->entity_id }}</p>
                    </div>
                    <div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Requested By</span>
                        <p class="text-sm text-slate-800 dark:text-slate-200">{{ $target->user?->name ?? 'System' }}</p>
                    </div>
                </div>

                <div class="border-t border-slate-200 dark:border-slate-700/50 pt-3">
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Reason for Change</span>
                    <p class="text-sm text-slate-800 dark:text-slate-200 mt-1 bg-white dark:bg-slate-800/60 p-3 rounded-lg border border-slate-200 dark:border-slate-700/50">
                        {{ $target->reason ?: 'No reason provided.' }}
                    </p>
                </div>
            </div>
        </x-card>

    @elseif($targetType === 'Dfmea' && $target)
        {{-- ============================================================ --}}
        {{-- DFMEA REVIEW CARD WITH RISK ANALYSIS REVISONS TABLE          --}}
        {{-- ============================================================ --}}
        <x-card header="Review Target: Design Risk Analysis (DFMEA)">
            <x-slot:action>
                <a href="{{ route('dfmea.show', $target) }}" target="_blank">
                    <x-button variant="secondary" class="text-xs">
                        Open Full DFMEA Page &rarr;
                    </x-button>
                </a>
            </x-slot:action>

            <div class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Document Control #</span>
                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100 font-mono">{{ $target->document_number }}</p>
                    </div>
                    <div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">DFMEA Title</span>
                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $target->title }}</p>
                    </div>
                    <div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Associated Part</span>
                        <p class="text-sm text-slate-800 dark:text-slate-200">
                            @if($target->part)
                                <a href="{{ route('parts.show', $target->part) }}" class="text-blue-600 dark:text-blue-400 hover:underline">
                                    {{ $target->part->part_number }} - {{ $target->part->name }}
                                </a>
                            @else
                                <span class="text-slate-500 italic">None</span>
                            @endif
                        </p>
                    </div>
                    <div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Max RPN Score</span>
                        @php
                            $maxRpn = $target->revisions?->max('rpn');
                            $rpnColor = $maxRpn > 100 ? 'text-rose-600 dark:text-rose-400 font-bold' : ($maxRpn > 50 ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'text-emerald-600 dark:text-emerald-400 font-semibold');
                        @endphp
                        <p class="text-sm font-mono {{ $rpnColor }}">{{ $maxRpn ?: '—' }}</p>
                    </div>
                </div>

                @if($target->revisions && $target->revisions->count() > 0)
                    <div class="border-t border-slate-200 dark:border-slate-700/50 pt-4 space-y-3">
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider block">Design Risk Items Pending Approval</span>
                        <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-700/60">
                            <table class="w-full text-left text-xs text-slate-800 dark:text-slate-200">
                                <thead class="bg-white dark:bg-slate-800/80 text-slate-500 dark:text-slate-400 uppercase font-semibold">
                                    <tr>
                                        <th class="px-3 py-2">Rev</th>
                                        <th class="px-3 py-2">Failure Mode</th>
                                        <th class="px-3 py-2">Cause</th>
                                        <th class="px-3 py-2">Effect</th>
                                        <th class="px-3 py-2 text-center">S</th>
                                        <th class="px-3 py-2 text-center">O</th>
                                        <th class="px-3 py-2 text-center">D</th>
                                        <th class="px-3 py-2 text-center">RPN</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                    @foreach($target->revisions as $rev)
                                        @php
                                            $c = $rev->content ?? [];
                                            $fm = is_array($c) ? ($c['failure_mode'] ?? '—') : '—';
                                            $cause = is_array($c) ? ($c['cause'] ?? '—') : '—';
                                            $effect = is_array($c) ? ($c['effect'] ?? '—') : '—';
                                            $rpnCol = $rev->rpn > 100 ? 'text-rose-600 dark:text-rose-400 font-bold' : ($rev->rpn > 50 ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'text-emerald-600 dark:text-emerald-400');
                                        @endphp
                                        <tr class="hover:bg-slate-800/40">
                                            <td class="px-3 py-2 font-mono text-blue-600 dark:text-blue-400 font-semibold">{{ $rev->revision }}</td>
                                            <td class="px-3 py-2 font-medium text-slate-900 dark:text-slate-100">{{ $fm }}</td>
                                            <td class="px-3 py-2 text-slate-700 dark:text-slate-300">{{ $cause }}</td>
                                            <td class="px-3 py-2 text-slate-700 dark:text-slate-300">{{ $effect }}</td>
                                            <td class="px-3 py-2 text-center font-mono">{{ $rev->severity ?? '—' }}</td>
                                            <td class="px-3 py-2 text-center font-mono">{{ $rev->occurrence ?? '—' }}</td>
                                            <td class="px-3 py-2 text-center font-mono">{{ $rev->detection ?? '—' }}</td>
                                            <td class="px-3 py-2 text-center font-mono {{ $rpnCol }}">{{ $rev->rpn ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </x-card>

    @else
        <x-card header="Review Target Details">
            <p class="text-sm text-slate-700 dark:text-slate-300">
                Reviewing <strong>{{ $targetType }}</strong> (ID: {{ $approval->approvable_id }}).
            </p>
        </x-card>
    @endif
</div>
@endsection

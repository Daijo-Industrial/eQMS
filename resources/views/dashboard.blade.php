@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">

    @if(($roleType ?? 'internal') === 'supplier')
        {{-- SUPPLIER PORTAL DASHBOARD --}}
        <x-page-header title="Supplier Portal Dashboard" description="Manage your assigned PPAP quality submissions and review feedback">
            <x-slot:breadcrumbs>
                <x-breadcrumbs :links="['Supplier Portal' => null]" />
            </x-slot:breadcrumbs>
            <x-slot:actions>
                <a href="{{ route('supplier-submissions.create') }}">
                    <x-button variant="primary">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Upload New Submission
                    </x-button>
                </a>
            </x-slot:actions>
        </x-page-header>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <x-stat-card title="Submissions Sent" value="{{ number_format($kpis['my_submissions'] ?? 0) }}" color="blue">
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                </x-slot:icon>
            </x-stat-card>

            <x-stat-card title="Approved Submissions" value="{{ number_format($kpis['approved_submissions'] ?? 0) }}" color="emerald">
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </x-slot:icon>
            </x-stat-card>

            <x-stat-card title="Pending Review" value="{{ number_format($kpis['pending_submissions'] ?? 0) }}" color="amber">
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </x-slot:icon>
            </x-stat-card>

            <x-stat-card title="Assigned PPAPs" value="{{ number_format($kpis['assigned_ppap'] ?? 0) }}" color="purple">
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                </x-slot:icon>
            </x-stat-card>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2">
                <x-card>
                    <x-slot:header>
                        <div class="flex items-center justify-between w-full">
                            <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">My Recent Submissions</h2>
                            <a href="{{ route('supplier-submissions.index') }}" class="text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline">View All</a>
                        </div>
                    </x-slot:header>

                    <x-data-table :headers="['PPAP Part', 'Revision', 'Status', 'Date', 'Action']">
                        @forelse($recentSubmissions as $submission)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-5 py-3.5 text-sm font-semibold text-slate-900 dark:text-slate-100">
                                    {{ $submission->ppapPackage->part->part_number ?? ('PPAP #' . $submission->ppap_package_id) }}
                                </td>
                                <td class="px-5 py-3.5 text-sm font-mono">{{ $submission->revision }}</td>
                                <td class="px-5 py-3.5 text-sm">
                                    @php
                                        $badgeType = match($submission->status) {
                                            'approved' => 'success',
                                            'rejected' => 'danger',
                                            'submitted' => 'warning',
                                            default => 'info'
                                        };
                                    @endphp
                                    <x-badge :type="$badgeType">{{ ucfirst($submission->status) }}</x-badge>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-500">{{ $submission->created_at->format('Y-m-d') }}</td>
                                <td class="px-5 py-3.5 text-sm">
                                    <a href="{{ route('supplier-submissions.show', $submission) }}" class="text-blue-600 dark:text-blue-400 hover:underline font-medium">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">
                                    No submissions sent yet. Click "Upload New Submission" to get started.
                                </td>
                            </tr>
                        @endforelse
                    </x-data-table>
                </x-card>
            </div>

            <div>
                <x-card header="Quick Actions">
                    <div class="space-y-2.5">
                        <a href="{{ route('ppap.index') }}" class="flex items-center justify-between p-3 rounded-xl border border-slate-200 dark:border-slate-800 hover:border-blue-400 dark:hover:border-blue-500/50 transition-colors">
                            <div>
                                <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">Assigned PPAP Vaults</p>
                                <p class="text-xs text-slate-500">Upload 18-element evidence</p>
                            </div>
                            <span class="text-blue-600 dark:text-blue-400">&rarr;</span>
                        </a>
                        <a href="{{ route('supplier-submissions.create') }}" class="flex items-center justify-between p-3 rounded-xl border border-slate-200 dark:border-slate-800 hover:border-blue-400 dark:hover:border-blue-500/50 transition-colors">
                            <div>
                                <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">Upload New Submission</p>
                                <p class="text-xs text-slate-500">Submit formal PPAP package</p>
                            </div>
                            <span class="text-blue-600 dark:text-blue-400">&rarr;</span>
                        </a>
                    </div>
                </x-card>
            </div>
        </div>

    @elseif(($roleType ?? 'internal') === 'production')
        {{-- PRODUCTION FLOOR WORKBENCH --}}
        <x-page-header title="Production Floor Workbench" description="Effective released parts and active shopfloor work instructions only">
            <x-slot:breadcrumbs>
                <x-breadcrumbs :links="['Production Floor' => null]" />
            </x-slot:breadcrumbs>
        </x-page-header>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <x-stat-card title="Released Parts" value="{{ number_format($kpis['total_parts'] ?? 0) }}" color="emerald">
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card title="Active Work Instructions" value="{{ number_format($kpis['active_work_instructions'] ?? 0) }}" color="blue">
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card title="Locked Work Instructions" value="{{ number_format($kpis['locked_work_instructions'] ?? 0) }}" color="rose">
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                </x-slot:icon>
            </x-stat-card>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <x-card header="Effective Released Parts">
                <x-data-table :headers="['Part Number', 'Name', 'Effective Rev', 'Action']">
                    @forelse($releasedParts as $part)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-5 py-3 font-mono font-semibold text-slate-900 dark:text-slate-100">{{ $part->part_number }}</td>
                            <td class="px-5 py-3">{{ $part->name }}</td>
                            <td class="px-5 py-3"><x-badge type="success">Rev {{ $part->revisions->first()?->revision ?? $part->revision }}</x-badge></td>
                            <td class="px-5 py-3"><a href="{{ route('parts.show', $part) }}" class="text-blue-600 dark:text-blue-400 hover:underline font-medium">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-6 text-center text-sm text-slate-500">No released parts available for production.</td></tr>
                    @endforelse
                </x-data-table>
            </x-card>

            <x-card header="Shopfloor Work Instructions">
                <x-data-table :headers="['Title', 'Part', 'State', 'Action']">
                    @forelse($workInstructions as $wi)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-5 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $wi->title }}</td>
                            <td class="px-5 py-3 font-mono text-xs">{{ $wi->part?->part_number }}</td>
                            <td class="px-5 py-3">
                                @if($wi->locked)
                                    <x-badge type="danger">LOCKED — DO NOT USE</x-badge>
                                @else
                                    <x-badge type="success">Active</x-badge>
                                @endif
                            </td>
                            <td class="px-5 py-3"><a href="{{ route('work-instructions.show', $wi) }}" class="text-blue-600 dark:text-blue-400 hover:underline font-medium">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-6 text-center text-sm text-slate-500">No work instructions found.</td></tr>
                    @endforelse
                </x-data-table>
            </x-card>
        </div>

    @else
        {{-- INTERNAL ENGINEERING / QUALITY / ADMIN DASHBOARD --}}
        <x-page-header title="Dashboard Overview" description="Real-time APQP, PPAP, ECR, and production release readiness across all programs">
            <x-slot:breadcrumbs>
                <x-breadcrumbs :links="['Overview' => null]" />
            </x-slot:breadcrumbs>
            <x-slot:actions>
                <a href="{{ route('parts.create') }}">
                    <x-button variant="primary">New Part</x-button>
                </a>
                <a href="{{ route('change-requests.create') }}">
                    <x-button variant="secondary">New 4M ECR</x-button>
                </a>
            </x-slot:actions>
        </x-page-header>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <x-stat-card title="Total Parts" value="{{ number_format($kpis['total_parts'] ?? 0) }}" color="blue">
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                </x-slot:icon>
            </x-stat-card>

            <x-stat-card title="Pending Approvals" value="{{ number_format($kpis['pending_approvals'] ?? 0) }}" color="amber">
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </x-slot:icon>
            </x-stat-card>

            <x-stat-card title="Active Change Requests" value="{{ number_format($kpis['active_change_requests'] ?? 0) }}" color="rose">
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                </x-slot:icon>
            </x-stat-card>

            <x-stat-card title="Released Revisions" value="{{ number_format($kpis['released_parts'] ?? 0) }}" color="emerald">
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </x-slot:icon>
            </x-stat-card>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2">
                <x-card>
                    <x-slot:header>
                        <div class="flex items-center justify-between w-full">
                            <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">My Approval Queue</h2>
                            <a href="{{ route('approvals.index') }}" class="text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline">Open Queue</a>
                        </div>
                    </x-slot:header>

                    <x-data-table :headers="['Request', 'Entity', 'Mode', 'Requested', 'Action']">
                        @forelse($pendingApprovals ?? [] as $approval)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-5 py-3.5 text-sm font-medium text-slate-900 dark:text-slate-100">{{ $approval->title }}</td>
                                <td class="px-5 py-3.5 text-xs font-mono">{{ class_basename($approval->approvable_type) }} #{{ $approval->approvable_id }}</td>
                                <td class="px-5 py-3.5 text-xs"><x-badge type="info">{{ ucfirst($approval->approval_mode ?? 'sequential') }}</x-badge></td>
                                <td class="px-5 py-3.5 text-xs text-slate-500">{{ $approval->created_at?->diffForHumans() }}</td>
                                <td class="px-5 py-3.5 text-sm">
                                    <a href="{{ route('approvals.show', $approval) }}" class="text-blue-600 dark:text-blue-400 hover:underline font-semibold">Review &rarr;</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">
                                    All caught up! You have no pending approvals.
                                </td>
                            </tr>
                        @endforelse
                    </x-data-table>
                </x-card>
            </div>

            <div>
                <x-card>
                    <x-slot:header>
                        <div class="flex items-center justify-between w-full">
                            <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">Recent Audit Activity</h2>
                            <a href="{{ route('audit.index') }}" class="text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline">Full Log</a>
                        </div>
                    </x-slot:header>

                    <div class="space-y-3">
                        @forelse($recentAudits ?? [] as $audit)
                            <div class="flex items-start gap-3 pb-3 border-b border-slate-100 dark:border-slate-800 last:border-0 last:pb-0">
                                <span class="mt-1 w-2 h-2 rounded-full bg-blue-500 flex-shrink-0"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold text-slate-900 dark:text-slate-100 truncate">
                                        {{ ucfirst(str_replace('_', ' ', $audit->action)) }} • {{ $audit->entity_type }} #{{ $audit->entity_id }}
                                    </p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                        {{ $audit->user?->name ?? $audit->user_name ?? 'System' }} • {{ $audit->created_at?->diffForHumans() }}
                                    </p>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500 text-center py-4">No recent audit events.</p>
                        @endforelse
                    </div>
                </x-card>
            </div>
        </div>
    @endif

</div>
@endsection

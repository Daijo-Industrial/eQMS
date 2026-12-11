@extends('layouts.app')

@section('title', $part->part_number . ' — ' . $part->name)

@section('content')
@php
    $statusVal = $part->status instanceof \App\Enums\PartStatus ? $part->status->value : (string) $part->status;
    $statusLabel = $part->status instanceof \App\Enums\PartStatus ? $part->status->label() : ucfirst($statusVal);
    $statusBadge = $part->status instanceof \App\Enums\PartStatus ? $part->status->badgeType() : 'default';
    $effectiveRev = $part->effectiveRevision();
    $isProductionOnly = auth()->user()?->hasRole('production') && !auth()->user()?->hasAnyRole(['admin', 'engineering', 'quality_engineer']);
    $canManageBom = !$isProductionOnly && (auth()->user()?->isAdmin() || auth()->user()?->hasAnyRole(['engineering', 'quality_engineer']));
    $canRelease = $latestRevision && !$isProductionOnly && auth()->user()?->hasAnyRole(['admin', 'quality_engineer']);
    $readinessPercent = (int) ($part->audit_readiness['percent'] ?? 0);
    $blockerCount = count($structuredBlockers ?? []);
    $allowedTabs = ['documents', 'revisions', 'traceability', 'ppap', 'bom'];
    $initialTab = in_array(request('tab'), $allowedTabs, true) ? request('tab') : 'documents';
@endphp

<div
    class="space-y-4"
    x-data="{
        mainTab: @js($initialTab),
        docSubTab: 'all',
        showBlockers: false,
        showNewRevisionModal: false,
        setTab(tab) {
            this.mainTab = tab;
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url);
        }
    }"
>
    <!-- Compact Hero Header -->
    <x-page-header
        :title="$part->part_number . ' — ' . $part->name"
        :description="'Customer: ' . ($part->customer?->name ?? 'Unassigned') . ($part->customer_part_number ? ' (' . $part->customer_part_number . ')' : '') . ' • Supplier: ' . ($part->supplier?->name ?? 'Internal') . ($part->model ? ' • Model: ' . $part->model : '')"
    >
        <x-slot:breadcrumbs>
            <x-breadcrumbs :links="['Parts' => route('parts.index'), $part->part_number => null]" />
        </x-slot:breadcrumbs>
        <x-slot:actions>
            <x-badge :type="$statusBadge">{{ $statusLabel }}</x-badge>
            <x-badge type="info">Rev {{ $part->revision }}</x-badge>
            @if(!$isProductionOnly && !in_array($statusVal, ['active', 'released', 'rejected']))
                <a href="{{ route('parts.edit', $part) }}"><x-button variant="secondary" size="sm">Edit Part</x-button></a>
            @endif
            @if(!$isProductionOnly && in_array($statusVal, ['draft', 'review_required']))
                <form action="{{ route('parts.request-approval', $part) }}" method="POST" class="inline">
                    @csrf
                    <x-button type="submit" variant="primary" size="sm">Submit for Approval</x-button>
                </form>
            @endif
            @if(!$isProductionOnly && (auth()->user()?->isAdmin() || (auth()->user()?->hasAnyRole(['engineering', 'quality_engineer']) && !$effectiveRev && in_array($statusVal, ['draft', 'rejected', 'review_required'], true))))
                <form action="{{ route('parts.destroy', $part) }}" method="POST" class="inline" onsubmit="return confirm('Move {{ $part->part_number }} to Trash? An administrator can restore it if needed.');">
                    @csrf
                    @method('DELETE')
                    <x-button type="submit" variant="danger" size="sm">Move to Trash</x-button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-rejection-banner :approvable="$part" />

    <!-- Single Compact Readiness, Release Gate & 6-Gate APQP Strip -->
    <x-card :compact="true">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <!-- Readiness Meter -->
            @php
                $gates = $latestRevision?->apqpGates ?? collect();
                $approvedGatesCount = $gates->where('status', 'approved')->count();
                $totalGatesCount = $gates->count() > 0 ? $gates->count() : 6;
            @endphp
            <div class="flex items-center gap-3 min-w-[240px]">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">APQP Release Readiness</div>
                <div class="w-24 bg-slate-200 dark:bg-slate-700 rounded-full h-2 overflow-hidden">
                    <div class="h-2 rounded-full transition-all {{ $readinessPercent >= 100 ? 'bg-emerald-500' : 'bg-primary-600' }}" style="width: {{ $readinessPercent }}%"></div>
                </div>
                <span class="text-sm font-bold font-mono text-slate-900 dark:text-slate-100">{{ $readinessPercent }}%</span>
                <span class="text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">({{ $approvedGatesCount }} of {{ $totalGatesCount }} Gates)</span>
            </div>

            <!-- Effective Revision Chip -->
            @if($effectiveRev)
                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 text-xs text-emerald-800 dark:text-emerald-300">
                    <span class="font-semibold">Released:</span>
                    <span class="font-mono">Rev {{ $effectiveRev->revision }}</span>
                </div>
            @endif

            <!-- Compact 6-Gate Mini Stepper -->
            @if($latestRevision && $latestRevision->apqpGates->isNotEmpty())
                <div class="flex items-center gap-1.5" title="6-Gate APQP Lifecycle">
                    @foreach($latestRevision->apqpGates as $gate)
                        @php $isGateDone = $gate->status === 'approved'; @endphp
                        <span
                            title="Gate {{ $gate->gate_number }}: {{ $gate->gate_name }} ({{ ucfirst($gate->status) }})"
                            class="px-2 py-0.5 rounded-md text-[11px] font-mono font-semibold border {{ $isGateDone
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/30'
                                : 'bg-slate-50 text-slate-500 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700' }}"
                        >G{{ $gate->gate_number }}</span>
                    @endforeach
                </div>
            @endif

            <!-- Release Action or Expandable Blockers Pill -->
            <div class="flex items-center gap-2 ml-auto">
                @if($releaseReadiness['can_release'])
                    <x-badge type="success">Ready to Release</x-badge>
                    @if($canRelease)
                        <form action="{{ route('part-revisions.release', $latestRevision) }}" method="POST">
                            @csrf
                            <x-button type="submit" variant="success" size="sm">
                                Release Rev {{ $latestRevision->revision }}
                            </x-button>
                        </form>
                    @endif
                @else
                    <button
                        type="button"
                        @click="showBlockers = !showBlockers"
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20 transition-colors"
                    >
                        <span>{{ $blockerCount }} Release {{ $blockerCount === 1 ? 'Blocker' : 'Blockers' }}</span>
                        <span x-text="showBlockers ? '▲' : '▼'" class="text-[10px]"></span>
                    </button>
                @endif
            </div>
        </div>

        <!-- Expandable Actionable Blocker Drawer -->
        @if(!$releaseReadiness['can_release'] && $blockerCount > 0)
            <div x-show="showBlockers" x-cloak class="mt-3 pt-3 border-t border-slate-200 dark:border-slate-800 space-y-2">
                @foreach($structuredBlockers as $blocker)
                    <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-lg bg-amber-50/70 dark:bg-amber-500/5 border border-amber-200/70 dark:border-amber-500/20 text-xs">
                        <span class="text-slate-800 dark:text-slate-200">{{ $blocker['message'] }}</span>
                        @if(!empty($blocker['action_url']) && $blocker['action_url'] !== '#')
                            <a href="{{ $blocker['action_url'] }}" class="font-semibold text-primary-600 dark:text-primary-400 hover:underline whitespace-nowrap">
                                {{ $blocker['action_label'] }} &rarr;
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>

    <!-- Main Workspace Tabs (URL-synced via ?tab=) -->
    <div class="border-b border-slate-200 dark:border-slate-800 flex flex-wrap gap-2">
        <button @click="setTab('documents')" type="button" :class="mainTab === 'documents' ? 'border-primary-600 text-primary-600 dark:text-primary-400' : 'border-transparent text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'" class="px-4 py-2.5 text-sm font-semibold border-b-2 transition-colors">Quality Artifacts</button>
        <button @click="setTab('revisions')" type="button" :class="mainTab === 'revisions' ? 'border-primary-600 text-primary-600 dark:text-primary-400' : 'border-transparent text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'" class="px-4 py-2.5 text-sm font-semibold border-b-2 transition-colors">Part Revisions ({{ $part->revisions->count() }})</button>
        <button @click="setTab('traceability')" type="button" :class="mainTab === 'traceability' ? 'border-primary-600 text-primary-600 dark:text-primary-400' : 'border-transparent text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'" class="px-4 py-2.5 text-sm font-semibold border-b-2 transition-colors">Traceability Matrix ({{ $traceabilityGraph->count() }})</button>
        <button @click="setTab('ppap')" type="button" :class="mainTab === 'ppap' ? 'border-primary-600 text-primary-600 dark:text-primary-400' : 'border-transparent text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'" class="px-4 py-2.5 text-sm font-semibold border-b-2 transition-colors">PPAP Vaults ({{ $part->ppapPackages->count() }})</button>
        <button @click="setTab('bom')" type="button" :class="mainTab === 'bom' ? 'border-primary-600 text-primary-600 dark:text-primary-400' : 'border-transparent text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'" class="px-4 py-2.5 text-sm font-semibold border-b-2 transition-colors">BOM & Where-Used ({{ $latestRevision?->bomItems?->count() ?? 0 }})</button>
    </div>

    <!-- Tab 1: Quality Artifacts Matrix (preserves docSubTab Alpine state & labels) -->
    <div x-show="mainTab === 'documents'" class="space-y-4">
        <div class="flex flex-wrap items-center gap-2">
            <button @click="docSubTab = 'all'" type="button" :class="docSubTab === 'all' ? 'bg-primary-600 text-white' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800'" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors">All Docs</button>
            <button @click="docSubTab = 'drawings'" type="button" :class="docSubTab === 'drawings' ? 'bg-primary-600 text-white' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800'" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors">Drawings ({{ $part->drawings->count() }})</button>
            <button @click="docSubTab = 'dfmeas'" type="button" :class="docSubTab === 'dfmeas' ? 'bg-primary-600 text-white' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800'" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors">DFMEAs ({{ $part->dfmeas->count() }})</button>
            <button @click="docSubTab = 'pfmeas'" type="button" :class="docSubTab === 'pfmeas' ? 'bg-primary-600 text-white' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800'" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors">PFMEAs ({{ $part->pfmeas->count() }})</button>
            <button @click="docSubTab = 'control_plans'" type="button" :class="docSubTab === 'control_plans' ? 'bg-primary-600 text-white' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800'" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors">Control Plans ({{ $part->controlPlans->count() }})</button>
            <button @click="docSubTab = 'instructions'" type="button" :class="docSubTab === 'instructions' ? 'bg-primary-600 text-white' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800'" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors">Instructions ({{ $part->workInstructions->count() }})</button>
        </div>

        <x-data-table :headers="['Type', 'Document / Number', 'Title', 'Status', 'Action']">
            @foreach($part->drawings as $d)
                <tr x-show="docSubTab === 'all' || docSubTab === 'drawings'" class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                    <td class="px-5 py-3 text-xs font-semibold uppercase text-primary-600 dark:text-primary-400">Drawing</td>
                    <td class="px-5 py-3 font-mono text-sm font-semibold">{{ $d->drawing_number }}</td>
                    <td class="px-5 py-3 text-sm">{{ $d->title }}</td>
                    <td class="px-5 py-3"><x-badge type="info">{{ $d->status?->value ?? $d->status }}</x-badge></td>
                    <td class="px-5 py-3"><a href="{{ route('drawings.show', $d) }}" class="text-primary-600 dark:text-primary-400 hover:underline text-sm font-medium">Open</a></td>
                </tr>
            @endforeach
            @foreach($part->dfmeas as $df)
                <tr x-show="docSubTab === 'all' || docSubTab === 'dfmeas'" class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                    <td class="px-5 py-3 text-xs font-semibold uppercase text-indigo-600 dark:text-indigo-400">DFMEA</td>
                    <td class="px-5 py-3 font-mono text-sm">DFMEA-{{ $df->id }}</td>
                    <td class="px-5 py-3 text-sm">{{ $df->title }}</td>
                    <td class="px-5 py-3"><x-badge type="info">{{ $df->status?->value ?? $df->status }}</x-badge></td>
                    <td class="px-5 py-3"><a href="{{ route('dfmea.show', $df) }}" class="text-primary-600 dark:text-primary-400 hover:underline text-sm font-medium">Open</a></td>
                </tr>
            @endforeach
            @foreach($part->pfmeas as $pf)
                <tr x-show="docSubTab === 'all' || docSubTab === 'pfmeas'" class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                    <td class="px-5 py-3 text-xs font-semibold uppercase text-purple-600 dark:text-purple-400">PFMEA</td>
                    <td class="px-5 py-3 font-mono text-sm">PFMEA-{{ $pf->id }}</td>
                    <td class="px-5 py-3 text-sm">{{ $pf->title }}</td>
                    <td class="px-5 py-3"><x-badge type="info">{{ $pf->status?->value ?? $pf->status }}</x-badge></td>
                    <td class="px-5 py-3"><a href="{{ route('pfmea.show', $pf) }}" class="text-primary-600 dark:text-primary-400 hover:underline text-sm font-medium">Open</a></td>
                </tr>
            @endforeach
            @foreach($part->controlPlans as $cp)
                <tr x-show="docSubTab === 'all' || docSubTab === 'control_plans'" class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                    <td class="px-5 py-3 text-xs font-semibold uppercase text-emerald-600 dark:text-emerald-400">Control Plan</td>
                    <td class="px-5 py-3 font-mono text-sm">CP-{{ $cp->id }}</td>
                    <td class="px-5 py-3 text-sm">{{ $cp->title }}</td>
                    <td class="px-5 py-3"><x-badge type="info">{{ $cp->status?->value ?? $cp->status }}</x-badge></td>
                    <td class="px-5 py-3"><a href="{{ route('control-plans.show', $cp) }}" class="text-primary-600 dark:text-primary-400 hover:underline text-sm font-medium">Open</a></td>
                </tr>
            @endforeach
            @foreach($part->workInstructions as $wi)
                <tr x-show="docSubTab === 'all' || docSubTab === 'instructions'" class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                    <td class="px-5 py-3 text-xs font-semibold uppercase text-rose-600 dark:text-rose-400">Work Instruction</td>
                    <td class="px-5 py-3 font-mono text-sm">WI-{{ $wi->id }}</td>
                    <td class="px-5 py-3 text-sm">{{ $wi->title }}</td>
                    <td class="px-5 py-3">
                        @if($wi->locked)
                            <x-badge type="danger">Locked</x-badge>
                        @else
                            <x-badge type="info">{{ $wi->status?->value ?? $wi->status }}</x-badge>
                        @endif
                    </td>
                    <td class="px-5 py-3"><a href="{{ route('work-instructions.show', $wi) }}" class="text-primary-600 dark:text-primary-400 hover:underline text-sm font-medium">Open</a></td>
                </tr>
            @endforeach
        </x-data-table>

        @if($part->characteristics->isNotEmpty())
            <x-card header="Key & Critical Characteristics (CTQ / KPC)" :compact="true">
                <x-data-table :headers="['Characteristic', 'Type', 'Specification', 'Tolerance', 'Measurement Method']">
                    @foreach($part->characteristics as $char)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-5 py-3 font-semibold text-slate-900 dark:text-slate-100">{{ $char->name }}</td>
                            <td class="px-5 py-3"><x-badge type="warning">{{ strtoupper((string) $char->type) }}</x-badge></td>
                            <td class="px-5 py-3 font-mono text-xs">{{ $char->specification ?? '—' }}</td>
                            <td class="px-5 py-3 font-mono text-xs">{{ $char->tolerance ?? '—' }}</td>
                            <td class="px-5 py-3 text-xs">{{ $char->measurement_method ?? '—' }}</td>
                        </tr>
                    @endforeach
                </x-data-table>
            </x-card>
        @endif
    </div>

    <!-- Tab 2: Part Revisions -->
    <div x-show="mainTab === 'revisions'" x-cloak class="space-y-4">
        @if(!$isProductionOnly && auth()->user()?->hasAnyRole(['admin', 'engineering', 'quality_engineer']))
            <div class="flex justify-end">
                <x-button @click="showNewRevisionModal = true" variant="primary" size="sm">Create New Revision</x-button>
            </div>
        @endif

        <x-data-table :headers="['Revision', 'State', 'Effective Date', 'Summary', 'Actions']">
            @forelse($part->revisions as $rev)
                @php
                    $rState = $rev->state instanceof \App\Enums\RevisionState ? $rev->state : \App\Enums\RevisionState::tryFrom((string) $rev->state);
                @endphp
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                    <td class="px-5 py-3.5 font-mono font-bold">Rev {{ $rev->revision }}</td>
                    <td class="px-5 py-3.5"><x-badge :type="$rState?->badgeType() ?? 'default'">{{ $rState?->label() ?? ucfirst((string) $rev->state) }}</x-badge></td>
                    <td class="px-5 py-3.5 text-xs text-slate-500">{{ $rev->effective_at?->format('Y-m-d H:i') ?? '—' }}</td>
                    <td class="px-5 py-3.5 text-sm">{{ $rev->change_summary ?? '—' }}</td>
                    <td class="px-5 py-3.5 space-x-2 whitespace-nowrap">
                        @if(!$isProductionOnly && in_array($rState?->value, ['draft', 'review_required']))
                            <form action="{{ route('part-revisions.submit', $rev) }}" method="POST" class="inline">
                                @csrf
                                <x-button type="submit" variant="secondary" size="sm">Submit</x-button>
                            </form>
                        @endif
                        @if(!$isProductionOnly && $rState?->value === 'approved' && auth()->user()?->hasAnyRole(['admin', 'quality_engineer']))
                            <form action="{{ route('part-revisions.release', $rev) }}" method="POST" class="inline">
                                @csrf
                                <x-button type="submit" variant="success" size="sm">Release</x-button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-6 text-center text-sm text-slate-500">No revisions recorded.</td></tr>
            @endforelse
        </x-data-table>

        <!-- New Revision Modal -->
        <div x-show="showNewRevisionModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-md w-full p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900 dark:text-slate-100 mb-4">Create New Part Revision</h3>
                <form action="{{ route('parts.revisions.store', $part) }}" method="POST" class="space-y-4">
                    @csrf
                    <x-input id="new_revision_code" name="revision" label="Revision Code" placeholder="e.g. B or B.1" required />
                    <x-textarea id="new_revision_summary" name="change_summary" label="Change Summary" rows="3" placeholder="Reason for new revision..." />
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button @click="showNewRevisionModal = false" type="button" variant="secondary" size="sm">Cancel</x-button>
                        <x-button type="submit" variant="primary" size="sm">Create Revision</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Tab 3: Traceability Matrix -->
    <div x-show="mainTab === 'traceability'" x-cloak>
        <x-data-table :headers="['Target Entity Type', 'Entity ID', 'Dependency Type', 'Required']">
            @forelse($traceabilityGraph as $edge)
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                    <td class="px-5 py-3 font-semibold">{{ $edge['entity_type'] }}</td>
                    <td class="px-5 py-3 font-mono">#{{ $edge['entity_id'] }}</td>
                    <td class="px-5 py-3"><x-badge type="info">{{ $edge['dependency_type'] }}</x-badge></td>
                    <td class="px-5 py-3"><x-badge :type="$edge['required'] ? 'success' : 'secondary'">{{ $edge['required'] ? 'Mandatory' : 'Optional' }}</x-badge></td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-5 py-6 text-center text-sm text-slate-500">No downstream dependencies linked yet.</td></tr>
            @endforelse
        </x-data-table>
    </div>

    <!-- Tab 4: PPAP Vaults (per-package readiness) -->
    <div x-show="mainTab === 'ppap'" x-cloak>
        <x-data-table :headers="['Package', 'Level', 'Status', 'Elements Ready', 'Action']">
            @forelse($part->ppapPackages as $ppap)
                @php
                    $pkgTotal = $ppap->elements->count();
                    $pkgDone = $ppap->elements->filter(function ($el) {
                        $s = $el->approval_status instanceof \BackedEnum ? $el->approval_status->value : (string) $el->approval_status;
                        return $s === 'approved' || $el->isWaived();
                    })->count();
                    $pkgPct = $pkgTotal > 0 ? (int) round(($pkgDone / $pkgTotal) * 100) : 0;
                @endphp
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                    <td class="px-5 py-3 font-semibold">PPAP #{{ $ppap->id }}</td>
                    <td class="px-5 py-3 font-mono text-xs">Level {{ $ppap->level }}</td>
                    <td class="px-5 py-3"><x-badge type="info">{{ $ppap->status?->value ?? $ppap->status }}</x-badge></td>
                    <td class="px-5 py-3 font-mono text-xs">{{ $pkgDone }}/{{ $pkgTotal }} ({{ $pkgPct }}%)</td>
                    <td class="px-5 py-3"><a href="{{ route('ppap.show', $ppap) }}" class="text-primary-600 dark:text-primary-400 hover:underline font-medium">Open Vault</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-6 text-center text-sm text-slate-500">No PPAP packages initialized.</td></tr>
            @endforelse
        </x-data-table>
    </div>

    <!-- Tab 5: BOM Hierarchy & Where-Used -->
    <div x-show="mainTab === 'bom'" x-cloak class="space-y-4">
        <x-card header="BOM Hierarchy & Tier-3 PPAP Readiness" :compact="true">
            @if($latestRevision)
                <x-slot:actions>
                    @if($canManageBom)
                        <x-button variant="primary" size="sm" x-on:click="$dispatch('open-modal', 'add-bom-modal')">
                            + Add Child Part
                        </x-button>
                    @endif
                </x-slot:actions>

                <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
                    <div class="text-sm text-slate-700 dark:text-slate-300">
                        Revision <span class="font-mono font-semibold">{{ $latestRevision->revision }}</span>:
                        <span class="font-semibold">{{ $bomReadiness['satisfied'] }}/{{ $bomReadiness['required'] }}</span> required child PPAPs satisfied
                        @if($bomReadiness['blocking'] > 0)
                            <x-badge type="danger" class="ml-2">{{ $bomReadiness['blocking'] }} Blocking</x-badge>
                        @else
                            <x-badge type="success" class="ml-2">Ready</x-badge>
                        @endif
                    </div>
                    <div class="w-48 bg-slate-200 dark:bg-slate-700 rounded-full h-2 overflow-hidden">
                        <div class="h-2 rounded-full {{ $bomReadiness['percent'] >= 100 ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ $bomReadiness['percent'] }}%"></div>
                    </div>
                </div>

                <x-data-table :headers="['Child Part #', 'Name', 'Sourcing', 'Qty', 'PPAP Status', 'Required', 'Actions']">
                    @forelse($latestRevision->bomItems as $item)
                        @php
                            $childStatus = $item->childPpapStatus();
                            $childPpap = $item->resolvedChildPpap();
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-5 py-3 font-mono font-semibold">
                                @if($item->childPart)
                                    <a href="{{ route('parts.show', $item->childPart) }}" class="text-primary-600 dark:text-primary-400 hover:underline">{{ $item->childPart->part_number }}</a>
                                @else
                                    #{{ $item->child_part_id }}
                                @endif
                            </td>
                            <td class="px-5 py-3 text-sm">{{ $item->childPart?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-xs capitalize">{{ str_replace('_', ' ', $item->sourcing_type) }}</td>
                            <td class="px-5 py-3 font-mono text-xs">{{ $item->quantity }} {{ $item->unit }}</td>
                            <td class="px-5 py-3">
                                @if(in_array($childStatus, ['approved', 'waived'], true))
                                    <x-badge type="success">{{ ucfirst($childStatus) }}</x-badge>
                                @elseif($childStatus === 'missing')
                                    <x-badge type="danger">Missing</x-badge>
                                @else
                                    <x-badge type="warning">{{ ucfirst($childStatus) }}</x-badge>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-xs">
                                <x-badge :type="$item->is_ppap_required ? 'info' : 'neutral'">
                                    {{ $item->is_ppap_required ? 'Required' : 'Optional' }}
                                </x-badge>
                            </td>
                            <td class="px-5 py-3 text-xs whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    @if($childPpap)
                                        <a href="{{ route('ppap.show', $childPpap) }}" class="font-medium text-primary-600 dark:text-primary-400 hover:underline">Open PPAP</a>
                                    @endif
                                    @if($canManageBom)
                                        <form action="{{ route('parts.bom.update', [$part, $latestRevision, $item]) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_ppap_required" value="{{ $item->is_ppap_required ? 0 : 1 }}">
                                            <button type="submit" class="text-slate-600 dark:text-slate-300 hover:underline">
                                                {{ $item->is_ppap_required ? 'Make Optional' : 'Make Required' }}
                                            </button>
                                        </form>
                                        <form action="{{ route('parts.bom.destroy', [$part, $latestRevision, $item]) }}" method="POST" onsubmit="return confirm('Remove this child part from the BOM?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 dark:text-rose-400 hover:underline">Remove</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-6 text-center text-sm text-slate-500">No BOM child parts linked to this revision yet.</td></tr>
                    @endforelse
                </x-data-table>
            @else
                <p class="text-sm text-slate-500">Create a Part Revision before linking BOM child parts.</p>
            @endif
        </x-card>

        <x-card header="Where Used (Parent Assemblies)" :compact="true">
            <x-data-table :headers="['Parent Part #', 'Parent Name', 'Parent Revision', 'Qty', 'Sourcing']">
                @forelse($part->usedInBomItems as $usage)
                    @php
                        $parentRev = $usage->parentRevision;
                        $parentPart = $parentRev?->part;
                    @endphp
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                        <td class="px-5 py-3 font-mono font-semibold">
                            @if($parentPart)
                                <a href="{{ route('parts.show', $parentPart) }}" class="text-primary-600 dark:text-primary-400 hover:underline">{{ $parentPart->part_number }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $parentPart?->name ?? '—' }}</td>
                        <td class="px-5 py-3 font-mono text-xs">{{ $parentRev?->revision ?? '—' }}</td>
                        <td class="px-5 py-3 font-mono text-xs">{{ $usage->quantity }} {{ $usage->unit }}</td>
                        <td class="px-5 py-3 text-xs capitalize">{{ str_replace('_', ' ', $usage->sourcing_type) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-6 text-center text-sm text-slate-500">This part is not currently used in any parent assembly BOM.</td></tr>
                @endforelse
            </x-data-table>
        </x-card>
    </div>
</div>

@if($latestRevision && $canManageBom)
    <x-modal name="add-bom-modal" title="Add Child Part to BOM (Rev {{ $latestRevision->revision }})">
        <form action="{{ route('parts.bom.store', [$part, $latestRevision]) }}" method="POST" class="p-6 space-y-4">
            @csrf
            <x-select id="bom_child_part_id" name="child_part_id" label="Child Part" required>
                <option value="">Select Part</option>
                @foreach($availableChildParts as $candidate)
                    <option value="{{ $candidate->id }}">{{ $candidate->part_number }} — {{ $candidate->name }}</option>
                @endforeach
            </x-select>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-input id="bom_quantity" name="quantity" type="number" step="0.01" min="0.01" label="Quantity" value="1" required />
                <x-input id="bom_unit" name="unit" label="Unit" value="ea" />
                <x-select id="bom_sourcing_type" name="sourcing_type" label="Sourcing Type">
                    <option value="purchased">Purchased (Tier-3)</option>
                    <option value="in_house">In-House</option>
                    <option value="assembly">Assembly</option>
                </x-select>
            </div>
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                <input type="hidden" name="is_ppap_required" value="0">
                <input type="checkbox" name="is_ppap_required" value="1" checked class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                <span>Require child PPAP approval before parent release</span>
            </label>
            <div class="pt-4 flex justify-end gap-2 border-t border-slate-200 dark:border-slate-700">
                <x-button type="button" variant="secondary" size="sm" x-on:click="$dispatch('close-modal', 'add-bom-modal')">Cancel</x-button>
                <x-button type="submit" variant="primary" size="sm">Add to BOM</x-button>
            </div>
        </form>
    </x-modal>
@endif
@endsection

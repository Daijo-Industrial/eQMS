@extends('layouts.app')

@section('title', 'Parts Trash — Admin')

@section('content')
<x-page-header title="Parts Trash">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Parts' => route('parts.index'), 'Trash' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('parts.index') }}">
            <x-button variant="secondary">← Back to Parts</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

{{-- Contextual explanation --}}
<div class="mb-6 p-4 bg-amber-500/10 border border-amber-500/30 rounded-xl text-sm text-amber-300 flex items-start gap-3">
    <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
    </svg>
    <div>
        <p class="font-semibold text-amber-200">Soft-Deleted Parts</p>
        <p class="mt-0.5 text-amber-300/80">
            These parts have been soft-deleted. Their part numbers are locked and cannot be reused until an admin acts.
            <strong class="text-amber-200">Restore</strong> brings the part back to its <em>exact state before deletion</em>. (If it was Pending Approval, notifications are re-sent).
            <strong class="text-rose-300">Purge</strong> permanently deletes the part <em>and all linked records</em> — this cannot be undone.
        </p>
    </div>
</div>

<x-card>
    @if($trashedParts->isEmpty())
        <div class="py-16 text-center text-slate-500 dark:text-slate-400">
            <svg class="mx-auto w-12 h-12 mb-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-.375c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v.375c0 .621.504 1.125 1.125 1.125z" />
            </svg>
            <p class="font-medium">Parts Trash is Empty</p>
            <p class="text-sm mt-1">No soft-deleted parts found.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-700 dark:text-slate-300">
                <thead class="bg-white dark:bg-slate-900/50 text-xs uppercase text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-700/50">
                    <tr>
                        <th class="px-6 py-4 font-semibold">Part Number</th>
                        <th class="px-6 py-4 font-semibold">Name</th>
                        <th class="px-6 py-4 font-semibold">Owner</th>
                        <th class="px-6 py-4 font-semibold">Deleted At</th>
                        <th class="px-6 py-4 font-semibold">Linked Records</th>
                        <th class="px-6 py-4 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700/50">
                    @foreach($trashedParts as $part)
                    @php
                        $orphans = array_filter([
                            'Drawings'       => $part->drawings->count(),
                            'DFMEAs'         => $part->dfmeas->count(),
                            'PFMEAs'         => $part->pfmeas->count(),
                            'Process Flows'  => $part->processFlows->count(),
                            'Control Plans'  => $part->controlPlans->count(),
                            'Work Instr.'    => $part->workInstructions->count(),
                            'PPAP Pkgs'      => $part->ppapPackages->count(),
                            'Characteristics'=> $part->characteristics->count(),
                            'ECRs'           => $part->changeRequests->count(),
                        ]);
                        $totalOrphans = array_sum($orphans);
                    @endphp
                    <tr class="hover:bg-slate-700/20 transition-colors">
                        <td class="px-6 py-4 font-semibold text-slate-900 dark:text-slate-100 font-mono">{{ $part->part_number }}</td>
                        <td class="px-6 py-4 text-slate-700 dark:text-slate-300">{{ $part->name }}</td>
                        <td class="px-6 py-4 text-slate-500 dark:text-slate-400 text-xs">{{ $part->owner?->name ?? '—' }}</td>
                        <td class="px-6 py-4 text-slate-500 dark:text-slate-400 text-xs">
                            {{ $part->deleted_at->format('Y-m-d H:i') }}
                            <span class="block text-slate-500">({{ $part->deleted_at->diffForHumans() }})</span>
                        </td>
                        <td class="px-6 py-4">
                            @if($totalOrphans > 0)
                                <div class="flex flex-wrap gap-1">
                                    @foreach($orphans as $label => $count)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20">
                                            {{ $count }} {{ $label }}
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-slate-500 text-xs italic">No linked records</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                {{-- Restore --}}
                                <form action="{{ route('admin.parts.restore', $part->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit"
                                        class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600/20 text-emerald-600 dark:text-emerald-400 border border-emerald-600/30 hover:bg-emerald-600/30 transition-colors"
                                        onclick="return confirm('Restore {{ addslashes($part->part_number) }} to its previous state?')">
                                        <svg class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                                        </svg>
                                        Restore
                                    </button>
                                </form>
                                {{-- Purge --}}
                                <button type="button"
                                    onclick="openPurgeModal({{ $part->id }}, '{{ addslashes($part->part_number) }}', {{ $totalOrphans }}, {{ json_encode($orphans) }})"
                                    class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 text-rose-600 dark:text-rose-400 border border-rose-600/30 hover:bg-rose-600/30 transition-colors">
                                    <svg class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                    Purge
                                </button>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4 px-6">{{ $trashedParts->links() }}</div>
    @endif
</x-card>

{{-- ============================================================
     Purge Confirmation Modal
     ============================================================ --}}
<div id="purge-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 backdrop-blur-sm p-4"
     role="dialog" aria-modal="true" aria-labelledby="purge-modal-title">

    <div class="w-full max-w-lg bg-white dark:bg-slate-900 border border-rose-500/40 rounded-2xl shadow-2xl p-6 space-y-5">

        <div class="flex items-center gap-3">
            <div class="flex-shrink-0 w-10 h-10 rounded-full bg-rose-500/20 flex items-center justify-center">
                <svg class="w-5 h-5 text-rose-600 dark:text-rose-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
            </div>
            <div>
                <h2 id="purge-modal-title" class="text-base font-semibold text-rose-300">Permanent Purge — Irreversible Action</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">This action cannot be undone.</p>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/50 rounded-xl p-4 space-y-2 text-sm">
            <p class="text-slate-700 dark:text-slate-300">You are about to permanently delete:</p>
            <p class="font-mono font-bold text-slate-900 dark:text-slate-100 text-base" id="purge-part-number-display"></p>
            <div id="purge-orphan-list" class="mt-2 flex flex-wrap gap-1.5"></div>
            <p id="purge-no-orphans" class="text-slate-500 dark:text-slate-400 text-xs italic hidden">No linked records will be deleted.</p>
        </div>

        <div class="text-xs text-rose-300/80 bg-rose-500/5 border border-rose-500/20 rounded-lg p-3 space-y-1">
            <p>• The part number will be <strong class="text-rose-300">permanently freed</strong> and can be reused.</p>
            <p>• All linked Drawings, DFMEAs, PFMEAs, Process Flows, Control Plans, Work Instructions, PPAP Packages, Characteristics, and ECRs will be <strong class="text-rose-300">hard-deleted</strong>.</p>
            <p>• This action is <strong class="text-rose-300">recorded in the audit log</strong> and cannot be reversed.</p>
        </div>

        <div>
            <label for="purge-confirm-input" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">
                Type <span id="purge-confirm-label" class="font-mono text-rose-300 font-bold px-1 py-0.5 bg-rose-500/10 rounded"></span> to confirm:
            </label>
            <input
                id="purge-confirm-input"
                type="text"
                autocomplete="off"
                spellcheck="false"
                placeholder="Type exact part number…"
                class="w-full bg-white dark:bg-slate-800 border border-slate-600 focus:ring-2 rounded-lg px-3 py-2.5 text-sm text-slate-900 dark:text-slate-100 font-mono placeholder-slate-500 transition-colors outline-none"
                oninput="onPurgeInputChange(this)"
            />
        </div>

        <form id="purge-form" method="POST" action="">
            @csrf
            @method('DELETE')
            <input type="hidden" name="confirm_part_number" id="purge-hidden-confirm" />
        </form>

        <div class="flex gap-3 pt-1">
            <button type="button" onclick="closePurgeModal()"
                class="flex-1 px-4 py-2 rounded-lg bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-300 text-sm font-medium hover:bg-slate-600 transition-colors">
                Cancel
            </button>
            <button type="button" id="purge-submit-btn" disabled onclick="submitPurge()"
                class="flex-1 px-4 py-2 rounded-lg text-sm font-semibold bg-rose-600 text-white transition-all disabled:opacity-30 disabled:cursor-not-allowed hover:enabled:bg-rose-500">
                🗑 Permanently Purge
            </button>
        </div>
    </div>
</div>

<script>
let _purgePartNumber = '';

function openPurgeModal(id, partNumber, totalOrphans, orphans) {
    _purgePartNumber = partNumber;

    document.getElementById('purge-part-number-display').textContent = partNumber;
    document.getElementById('purge-confirm-label').textContent = partNumber;
    document.getElementById('purge-confirm-input').value = '';
    document.getElementById('purge-hidden-confirm').value = '';
    document.getElementById('purge-submit-btn').disabled = true;
    document.getElementById('purge-form').action = '/admin/parts/' + id + '/purge';

    const list = document.getElementById('purge-orphan-list');
    const noOrphans = document.getElementById('purge-no-orphans');
    list.innerHTML = '';

    if (totalOrphans > 0) {
        noOrphans.classList.add('hidden');
        Object.entries(orphans).forEach(([label, count]) => {
            const span = document.createElement('span');
            span.className = 'inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-rose-500/15 text-rose-300 border border-rose-500/25';
            span.textContent = count + ' ' + label;
            list.appendChild(span);
        });
    } else {
        noOrphans.classList.remove('hidden');
    }

    const modal = document.getElementById('purge-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    setTimeout(() => document.getElementById('purge-confirm-input').focus(), 80);
}

function closePurgeModal() {
    const modal = document.getElementById('purge-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function onPurgeInputChange(input) {
    const matches = input.value === _purgePartNumber;
    const btn = document.getElementById('purge-submit-btn');
    btn.disabled = !matches;
    document.getElementById('purge-hidden-confirm').value = input.value;

    input.className = input.className
        .replace(/border-(emerald|rose|slate)-\d+/g, '')
        .trim();

    if (matches) {
        input.classList.add('border-emerald-500', 'ring-2', 'ring-emerald-500/20');
    } else if (input.value.length > 0) {
        input.classList.add('border-rose-500', 'ring-2', 'ring-rose-500/20');
    } else {
        input.classList.add('border-slate-600');
    }
}

function submitPurge() {
    if (document.getElementById('purge-confirm-input').value !== _purgePartNumber) return;
    document.getElementById('purge-form').submit();
}

document.getElementById('purge-modal').addEventListener('click', function(e) {
    if (e.target === this) closePurgeModal();
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closePurgeModal();
});
</script>
@endsection

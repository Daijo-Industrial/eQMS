@props(['approvable'])

@php
    $statusVal = is_object($approvable->status) ? $approvable->status->value : (string)$approvable->status;
    $isRejected = ($statusVal === 'rejected');
    $latestApproval = method_exists($approvable, 'latestApproval') ? $approvable->latestApproval() : $approvable?->approvals?->last();
    $rejectionHistory = ($isRejected && $latestApproval) ? $latestApproval->histories()->where('action', 'rejected')->latest()->first() : null;

    $type = strtolower(class_basename($approvable));
    $reopenRoute = match($type) {
        'part' => route('parts.reopen', $approvable),
        'drawing' => route('drawings.reopen', $approvable),
        default => null,
    };
    $destroyRoute = match($type) {
        'part' => route('parts.destroy', $approvable),
        'drawing' => route('drawings.destroy', $approvable),
        default => null,
    };
@endphp

@if($isRejected)
<div class="p-5 bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 rounded-2xl mb-6 text-slate-800 dark:text-slate-200 shadow-sm">
    <div class="flex items-start gap-4">
        <div class="p-2.5 bg-rose-100 dark:bg-rose-500/20 text-rose-600 dark:text-rose-400 rounded-xl shrink-0 mt-0.5">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>
        <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <h3 class="text-base font-semibold text-rose-800 dark:text-rose-300">Approval Request Rejected (Document Locked)</h3>
                    <span class="px-2 py-0.5 text-[10px] uppercase font-bold tracking-wider rounded bg-rose-100 dark:bg-rose-500/20 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/30">Locked</span>
                </div>
                <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">{{ $rejectionHistory?->created_at ? $rejectionHistory->created_at->diffForHumans() : '' }}</span>
            </div>

            <p class="text-xs text-slate-600 dark:text-slate-300 mt-1">
                Rejected by <strong class="text-slate-900 dark:text-slate-100">{{ $rejectionHistory?->user?->name ?? 'Quality Reviewer' }}</strong>
            </p>

            <div class="mt-3 text-xs bg-white dark:bg-slate-900/90 p-3 rounded-xl border border-rose-200 dark:border-slate-700/60 text-slate-800 dark:text-slate-200 italic font-sans leading-relaxed">
                "{{ $rejectionHistory?->reason ?: ($rejectionHistory?->comments ?: 'No rejection comments provided.') }}"
            </div>

            <p class="text-xs text-slate-600 dark:text-slate-400 mt-3">
                This document is locked in <strong class="text-rose-600 dark:text-rose-400">Rejected</strong> status. You can return it to Draft to revise it, move it to trash, or contact an administrator to purge it.
            </p>

            <!-- Action Buttons for Rejected State -->
            <div class="flex flex-wrap items-center gap-3 pt-4 mt-2 border-t border-rose-500/20">
                @if($reopenRoute)
                    <form action="{{ $reopenRoute }}" method="POST" class="inline">
                        @csrf
                        <x-button type="submit" variant="primary" class="text-xs">
                            <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
                            Re-Open as Draft (Unlock for Editing)
                        </x-button>
                    </form>
                @endif

                @if($destroyRoute)
                    <form action="{{ $destroyRoute }}" method="POST" onsubmit="return confirm('Move this rejected document to trash?');" class="inline">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="danger" class="text-xs">
                            <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                            Move to Trash
                        </x-button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endif

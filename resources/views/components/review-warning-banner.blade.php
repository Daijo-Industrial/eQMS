@props([
    'entity',
    'entityType',
    'label' => 'Document',
])

@if($entity && $entity->needs_review)
    <div class="mb-6 p-4 rounded-xl border border-amber-500/40 bg-amber-500/10 flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="text-sm font-semibold text-amber-800 dark:text-amber-300">
                {{ $label }} Requires Review
            </div>
            @if($entity->review_reason)
                <p class="text-xs text-amber-700 dark:text-amber-200/90">
                    {{ $entity->review_reason }}
                </p>
            @endif
        </div>

        @if(auth()->user()?->isAdmin() || auth()->user()?->hasRole('quality_engineer'))
            <form action="{{ route('review-flags.acknowledge') }}" method="POST">
                @csrf
                <input type="hidden" name="entity_type" value="{{ $entityType }}">
                <input type="hidden" name="entity_id" value="{{ $entity->id }}">
                <x-button variant="secondary" type="submit" size="sm">Mark Reviewed</x-button>
            </form>
        @endif
    </div>
@endif

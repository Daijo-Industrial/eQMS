@props(['part'])

@php
    $gates = [
        [
            'name' => 'Engineering Drawing',
            'complete' => $part->drawings?->count() > 0,
            'detail' => $part->drawings?->count() . ' created',
            'route' => route('drawings.index', ['part_id' => $part->id]),
            'create_route' => route('drawings.create', ['part_id' => $part->id])
        ],
        [
            'name' => 'DFMEA (Design Risk)',
            'complete' => $part->dfmeas?->count() > 0,
            'detail' => $part->dfmeas?->count() . ' created',
            'route' => route('dfmea.index', ['part_id' => $part->id]),
            'create_route' => route('dfmea.create', ['part_id' => $part->id])
        ],
        [
            'name' => 'PFMEA (Process Risk)',
            'complete' => $part->pfmeas?->count() > 0,
            'detail' => $part->pfmeas?->count() . ' created',
            'route' => route('pfmea.index', ['part_id' => $part->id]),
            'create_route' => route('pfmea.create', ['part_id' => $part->id])
        ],
        [
            'name' => 'Control Plan',
            'complete' => $part->controlPlans?->count() > 0,
            'detail' => $part->controlPlans?->count() . ' created',
            'route' => route('control-plans.index', ['part_id' => $part->id]),
            'create_route' => route('control-plans.create', ['part_id' => $part->id])
        ],
        [
            'name' => 'Work Instructions',
            'complete' => $part->workInstructions?->count() > 0,
            'detail' => $part->workInstructions?->count() . ' created',
            'route' => route('work-instructions.index', ['part_id' => $part->id]),
            'create_route' => route('work-instructions.create', ['part_id' => $part->id])
        ],
        [
            'name' => 'PPAP Package',
            'complete' => $part->ppapPackages?->count() > 0,
            'detail' => $part->ppapPackages?->count() . ' created',
            'route' => route('ppap.index', ['part_id' => $part->id]),
            'create_route' => route('ppap.create', ['part_id' => $part->id])
        ],
    ];

    $completedCount = collect($gates)->where('complete', true)->count();
    $totalGates = count($gates);
    $percentage = round(($completedCount / $totalGates) * 100);

    $barColor = $percentage >= 100 ? 'bg-emerald-500' : ($percentage >= 50 ? 'bg-blue-500' : 'bg-amber-500');
    $badgeType = $percentage >= 100 ? 'success' : ($percentage >= 50 ? 'info' : 'warning');
@endphp

<x-card header="APQP Release Readiness">
    <div class="space-y-4">
        <!-- Progress Header -->
        <div class="flex items-center justify-between">
            <div>
                <span class="text-2xl font-bold text-slate-100 font-mono">{{ $percentage }}%</span>
                <span class="text-xs text-slate-400 ml-1">Complete</span>
            </div>
            <x-badge :type="$badgeType">
                {{ $completedCount }} of {{ $totalGates }} Gates
            </x-badge>
        </div>

        <!-- Progress Bar -->
        <div class="w-full bg-slate-700/60 rounded-full h-2.5 overflow-hidden">
            <div class="{{ $barColor }} h-2.5 rounded-full transition-all duration-500" style="width: {{ $percentage }}%"></div>
        </div>

        <!-- Checklist Items -->
        <ul class="space-y-2 pt-2 border-t border-slate-700/40">
            @foreach($gates as $gate)
                <li class="flex items-center justify-between text-xs py-1">
                    <div class="flex items-center space-x-2">
                        @if($gate['complete'])
                            <div class="w-4 h-4 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                            </div>
                            <span class="text-slate-200 font-medium">{{ $gate['name'] }}</span>
                        @else
                            <div class="w-4 h-4 rounded-full bg-slate-700 text-slate-500 flex items-center justify-center shrink-0">
                                <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="6" />
                                </svg>
                            </div>
                            <span class="text-slate-400">{{ $gate['name'] }}</span>
                        @endif
                    </div>

                    <div class="flex items-center space-x-2">
                        <span class="font-mono text-[11px] {{ $gate['complete'] ? 'text-emerald-400 font-semibold' : 'text-slate-500' }}">
                            {{ $gate['detail'] }}
                        </span>
                        @if(! $gate['complete'])
                            <a href="{{ $gate['create_route'] }}" class="text-[11px] font-semibold text-blue-400 hover:text-blue-300 hover:underline transition-colors">
                                + Add
                            </a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</x-card>

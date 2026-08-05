@props(['part' => null, 'currentStage' => 'part'])

@php
    $stages = [
        'part' => ['label' => 'Part', 'color' => 'blue', 'route' => $part ? route('parts.show', $part) : null, 'count' => $part ? 1 : 0],
        'drawing' => ['label' => 'Drawing', 'color' => 'cyan', 'route' => $part?->drawings?->first() ? route('drawings.show', $part->drawings->first()) : null, 'count' => $part?->drawings?->count() ?? 0],
        'dfmea' => ['label' => 'DFMEA', 'color' => 'indigo', 'route' => $part?->dfmeas?->first() ? route('dfmea.show', $part->dfmeas->first()) : null, 'count' => $part?->dfmeas?->count() ?? 0],
        'pfmea' => ['label' => 'PFMEA', 'color' => 'purple', 'route' => $part?->pfmeas?->first() ? route('pfmea.show', $part->pfmeas->first()) : null, 'count' => $part?->pfmeas?->count() ?? 0],
        'process_flow' => ['label' => 'Process Flow', 'color' => 'sky', 'route' => $part?->processFlows?->first() ? route('process-flows.show', $part->processFlows->first()) : null, 'count' => $part?->processFlows?->count() ?? 0],
        'control_plan' => ['label' => 'Control Plan', 'color' => 'emerald', 'route' => $part?->controlPlans?->first() ? route('control-plans.show', $part->controlPlans->first()) : null, 'count' => $part?->controlPlans?->count() ?? 0],
        'work_instruction' => ['label' => 'Work Instruction', 'color' => 'rose', 'route' => $part?->workInstructions?->first() ? route('work-instructions.show', $part->workInstructions->first()) : null, 'count' => $part?->workInstructions?->count() ?? 0],
        'ppap' => ['label' => 'PPAP', 'color' => 'amber', 'route' => $part?->ppapPackages?->first() ? route('ppap.show', $part->ppapPackages->first()) : null, 'count' => $part?->ppapPackages?->count() ?? 0],
    ];
@endphp

<div class="bg-slate-800/80 border border-slate-700/60 rounded-xl p-4 mb-6 shadow-sm overflow-x-auto">
    <div class="flex items-center justify-between min-w-[760px] gap-2">
        @foreach($stages as $key => $stage)
            @php
                $isCurrent = $currentStage === $key;
                $hasRecord = $stage['count'] > 0;
            @endphp
            <div class="flex items-center flex-1">
                @if($stage['route'])
                    <a href="{{ $stage['route'] }}" class="flex-1 group">
                @else
                    <div class="flex-1 opacity-60">
                @endif
                    <div class="flex flex-col items-center p-2 rounded-lg transition-all {{ $isCurrent ? 'bg-slate-700 border border-blue-500/50 shadow-inner' : 'hover:bg-slate-700/50' }}">
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 group-hover:text-slate-200">
                            {{ $stage['label'] }}
                        </span>
                        <div class="flex items-center gap-1 mt-1">
                            @if($hasRecord)
                                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                                <span class="text-xs font-mono font-bold {{ $isCurrent ? 'text-blue-400' : 'text-slate-200' }}">
                                    {{ $stage['count'] }}
                                </span>
                            @else
                                <span class="w-2 h-2 rounded-full bg-slate-600"></span>
                                <span class="text-xs font-mono text-slate-500">—</span>
                            @endif
                        </div>
                    </div>
                @if($stage['route'])
                    </a>
                @else
                    </div>
                @endif

                @if(!$loop->last)
                    <div class="px-1 text-slate-600">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>

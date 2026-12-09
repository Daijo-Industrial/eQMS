@props(['part' => null, 'currentStage' => 'part'])

@php
    $partStatusVal = $part?->status instanceof \App\Enums\PartStatus ? $part->status->value : (string)$part?->status;
    $isPartLocked = in_array($partStatusVal, ['rejected', 'pending_approval']);

    $createRoutes = [
        'part' => null,
        'drawing' => ($part && !$isPartLocked) ? route('drawings.create', ['part_id' => $part->id]) : null,
        'dfmea' => ($part && !$isPartLocked) ? route('dfmea.create', ['part_id' => $part->id]) : null,
        'pfmea' => ($part && !$isPartLocked) ? route('pfmea.create', ['part_id' => $part->id]) : null,
        'process_flow' => ($part && !$isPartLocked) ? route('process-flows.create', ['part_id' => $part->id]) : null,
        'control_plan' => ($part && !$isPartLocked) ? route('control-plans.create', ['part_id' => $part->id]) : null,
        'work_instruction' => ($part && !$isPartLocked) ? route('work-instructions.create', ['part_id' => $part->id]) : null,
        'ppap' => ($part && !$isPartLocked) ? route('ppap.create', ['part_id' => $part->id]) : null,
    ];

    $stages = [
        'part' => ['label' => 'Part', 'color' => 'blue', 'route' => $part ? route('parts.show', $part) : null, 'count' => $part ? 1 : 0],
        'drawing' => ['label' => 'Drawing', 'color' => 'cyan', 'route' => $part?->drawings?->first() ? route('drawings.show', $part->drawings->first()) : $createRoutes['drawing'], 'count' => $part?->drawings?->count() ?? 0],
        'dfmea' => ['label' => 'DFMEA', 'color' => 'indigo', 'route' => $part?->dfmeas?->first() ? route('dfmea.show', $part->dfmeas->first()) : $createRoutes['dfmea'], 'count' => $part?->dfmeas?->count() ?? 0],
        'pfmea' => ['label' => 'PFMEA', 'color' => 'purple', 'route' => $part?->pfmeas?->first() ? route('pfmea.show', $part->pfmeas->first()) : $createRoutes['pfmea'], 'count' => $part?->pfmeas?->count() ?? 0],
        'process_flow' => ['label' => 'Process Flow', 'color' => 'sky', 'route' => $part?->processFlows?->first() ? route('process-flows.show', $part->processFlows->first()) : $createRoutes['process_flow'], 'count' => $part?->processFlows?->count() ?? 0],
        'control_plan' => ['label' => 'Control Plan', 'color' => 'emerald', 'route' => $part?->controlPlans?->first() ? route('control-plans.show', $part->controlPlans->first()) : $createRoutes['control_plan'], 'count' => $part?->controlPlans?->count() ?? 0],
        'work_instruction' => ['label' => 'Work Instruction', 'color' => 'rose', 'route' => $part?->workInstructions?->first() ? route('work-instructions.show', $part->workInstructions->first()) : $createRoutes['work_instruction'], 'count' => $part?->workInstructions?->count() ?? 0],
        'ppap' => ['label' => 'PPAP', 'color' => 'amber', 'route' => $part?->ppapPackages?->first() ? route('ppap.show', $part->ppapPackages->first()) : $createRoutes['ppap'], 'count' => $part?->ppapPackages?->count() ?? 0],
    ];
@endphp

<div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 mb-6 shadow-sm overflow-x-auto">
    <div class="flex items-center justify-between min-w-[760px] gap-2">
        @foreach($stages as $key => $stage)
            @php
                $isCurrent = $currentStage === $key;
                $hasRecord = $stage['count'] > 0;
                $targetRoute = $stage['route'];
            @endphp
            <div class="flex items-center flex-1">
                @if($targetRoute)
                    <a href="{{ $targetRoute }}" class="flex-1 group" title="{{ $hasRecord ? 'View ' . $stage['label'] : 'Create ' . $stage['label'] . ' for this Part' }}">
                @else
                    <div class="flex-1 opacity-60">
                @endif
                    <div class="flex flex-col items-center p-2.5 rounded-lg transition-all {{ $isCurrent ? 'bg-blue-50 dark:bg-slate-800 border border-blue-300 dark:border-blue-500/50 shadow-sm' : 'hover:bg-slate-100 dark:hover:bg-slate-800/60' }}">
                        <span class="text-[10px] font-semibold uppercase tracking-wider {{ $hasRecord ? 'text-slate-700 dark:text-slate-300' : 'text-slate-400 dark:text-slate-500 group-hover:text-blue-600 dark:group-hover:text-blue-400' }}">
                            {{ $stage['label'] }}
                        </span>
                        <div class="flex items-center gap-1.5 mt-1">
                            @if($hasRecord)
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span class="text-xs font-mono font-bold {{ $isCurrent ? 'text-blue-600 dark:text-blue-400' : 'text-slate-800 dark:text-slate-200' }}">
                                    {{ $stage['count'] }}
                                </span>
                            @else
                                <span class="w-2 h-2 rounded-full bg-slate-300 dark:bg-slate-600 group-hover:bg-blue-500 transition-colors"></span>
                                <span class="text-xs font-mono text-slate-400 dark:text-slate-500 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">+</span>
                            @endif
                        </div>
                    </div>
                @if($targetRoute)
                    </a>
                @else
                    </div>
                @endif

                @if(!$loop->last)
                    <div class="px-1 text-slate-300 dark:text-slate-600">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>

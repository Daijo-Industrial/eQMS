@extends('layouts.app')

@section('title', 'Add PFMEA Risk Revision')

@section('content')
<x-page-header title="Add Process Risk Revision: {{ $pfmea->title }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['PFMEA' => route('pfmea.index'), $pfmea->title => route('pfmea.show', $pfmea), 'New Risk Revision' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-4xl" x-data="{ 
    severity: {{ old('severity', 5) }}, 
    occurrence: {{ old('occurrence', 3) }}, 
    detection: {{ old('detection', 3) }},
    get rpn() { return this.severity * this.occurrence * this.detection; }
}">
    <x-card header="AIAG Process Risk Evaluation & RPN Calculator">
        <form action="{{ route('pfmea.revisions.store', $pfmea) }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="revision" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Revision Code *</label>
                    <x-input id="revision" name="revision" value="{{ old('revision', 'A.2') }}" required placeholder="e.g. A.2" class="w-full" />
                </div>
                <div>
                    <label for="failure_mode" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Potential Process Failure Mode *</label>
                    <x-input id="failure_mode" name="failure_mode" value="{{ old('failure_mode') }}" required placeholder="e.g. Excessive burr on CNC machined edge" class="w-full" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="cause" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Potential Process Cause / Mechanism</label>
                    <textarea id="cause" name="cause" rows="2" placeholder="e.g. Worn end-mill cutting tool insert after 500 cycles" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500">{{ old('cause') }}</textarea>
                </div>
                <div>
                    <label for="effect" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Potential Effect on Next Assembly / Customer</label>
                    <textarea id="effect" name="effect" rows="2" placeholder="e.g. Seal damage during final assembly leading to fluid leak" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500">{{ old('effect') }}</textarea>
                </div>
            </div>

            <!-- FMEA Rating Controls & Dynamic RPN Calculation Scoreboard -->
            <div class="p-5 bg-slate-50 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800 rounded-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h4 class="text-xs font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider">AIAG Process RPN Evaluation</h4>
                    <div class="flex items-center space-x-2">
                        <span class="text-xs text-slate-500 dark:text-slate-400">Calculated RPN:</span>
                        <span class="px-3 py-1 rounded-lg font-mono text-base font-bold shadow-inner"
                              :class="rpn > 100 ? 'bg-rose-500/20 border border-rose-500/40 text-rose-600 dark:text-rose-400' : (rpn > 50 ? 'bg-amber-500/20 border border-amber-500/40 text-amber-600 dark:text-amber-400' : 'bg-emerald-500/20 border border-emerald-500/40 text-emerald-600 dark:text-emerald-400')"
                              x-text="rpn"></span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label for="severity" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Severity (S: 1-10)</label>
                        <select id="severity" name="severity" x-model.number="severity" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-2 text-xs text-slate-800 dark:text-slate-200 font-mono">
                            @for($i=1; $i<=10; $i++)
                                <option value="{{ $i }}">{{ $i }} - {{ $i >= 9 ? 'Safety / Operator Risk' : ($i >= 7 ? 'Line Stop / Scrap Entire Batch' : ($i >= 4 ? 'Rework Required' : 'Minor Cosmetic Defect')) }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label for="occurrence" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Occurrence (O: 1-10)</label>
                        <select id="occurrence" name="occurrence" x-model.number="occurrence" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-2 text-xs text-slate-800 dark:text-slate-200 font-mono">
                            @for($i=1; $i<=10; $i++)
                                <option value="{{ $i }}">{{ $i }} - {{ $i >= 8 ? 'Frequent Tool Wear' : ($i >= 5 ? 'Occasional Machine Drift' : ($i >= 3 ? 'Low Frequency' : 'Prevented by Poka-Yoke')) }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label for="detection" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Detection (D: 1-10)</label>
                        <select id="detection" name="detection" x-model.number="detection" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-2 text-xs text-slate-800 dark:text-slate-200 font-mono">
                            @for($i=1; $i<=10; $i++)
                                <option value="{{ $i }}">{{ $i }} - {{ $i >= 8 ? 'Manual Visual Check Only' : ($i >= 5 ? 'Periodic Gage Check' : ($i >= 3 ? '100% CMM Check' : 'Automated Vision Sensor')) }}</option>
                            @endfor
                        </select>
                    </div>
                </div>
            </div>

            <div>
                <label for="recommended_actions" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Recommended Corrective Actions</label>
                <textarea id="recommended_actions" name="recommended_actions" rows="3" placeholder="e.g. Implement automated tool-life counter to force insert replacement every 300 cycles." class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-3 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500">{{ old('recommended_actions') }}</textarea>
            </div>

            <div class="pt-4 flex justify-end space-x-3 border-t border-slate-200 dark:border-slate-800">
                <a href="{{ route('pfmea.show', $pfmea) }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Save Process Risk Revision</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Add DFMEA Risk Revision')

@section('content')
<x-page-header title="Add Risk Analysis Revision: {{ $dfmea->title }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['DFMEA' => route('dfmea.index'), $dfmea->title => route('dfmea.show', $dfmea), 'New Risk Revision' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-4xl" x-data="{ 
    severity: {{ old('severity', 5) }}, 
    occurrence: {{ old('occurrence', 3) }}, 
    detection: {{ old('detection', 3) }},
    get rpn() { return this.severity * this.occurrence * this.detection; }
}">
    <x-card header="AIAG Design Risk Analysis & RPN Calculator">
        <form action="{{ route('dfmea.revisions.store', $dfmea) }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="revision" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Revision Code *</label>
                    <x-input id="revision" name="revision" value="{{ old('revision', 'A.2') }}" required placeholder="e.g. A.2" class="w-full" />
                </div>
                <div>
                    <label for="failure_mode" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Potential Failure Mode *</label>
                    <x-input id="failure_mode" name="failure_mode" value="{{ old('failure_mode') }}" required placeholder="e.g. Crack under cyclic fatigue load" class="w-full" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="cause" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Potential Cause / Mechanism</label>
                    <textarea id="cause" name="cause" rows="2" placeholder="e.g. Insufficient radius fillet at corner stress concentration" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500">{{ old('cause') }}</textarea>
                </div>
                <div>
                    <label for="effect" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Potential Effect on Vehicle / System</label>
                    <textarea id="effect" name="effect" rows="2" placeholder="e.g. Complete loss of drive torque, vehicle stalled" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500">{{ old('effect') }}</textarea>
                </div>
            </div>

            <!-- FMEA Rating Controls & Dynamic RPN Calculation Scoreboard -->
            <div class="p-5 bg-slate-50 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800 rounded-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h4 class="text-xs font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider">AIAG Risk Priority Number (RPN) Evaluation</h4>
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
                                <option value="{{ $i }}">{{ $i }} - {{ $i >= 9 ? 'Safety / Regulatory Hazard' : ($i >= 7 ? 'Major System Loss' : ($i >= 4 ? 'Moderate Disruption' : 'Minor Feature Defect')) }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label for="occurrence" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Occurrence (O: 1-10)</label>
                        <select id="occurrence" name="occurrence" x-model.number="occurrence" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-2 text-xs text-slate-800 dark:text-slate-200 font-mono">
                            @for($i=1; $i<=10; $i++)
                                <option value="{{ $i }}">{{ $i }} - {{ $i >= 8 ? 'Very High (Frequent Failures)' : ($i >= 5 ? 'Moderate (Occasional)' : ($i >= 3 ? 'Low (Isolated)' : 'Remote / Unlikely')) }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label for="detection" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Detection (D: 1-10)</label>
                        <select id="detection" name="detection" x-model.number="detection" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-2 text-xs text-slate-800 dark:text-slate-200 font-mono">
                            @for($i=1; $i<=10; $i++)
                                <option value="{{ $i }}">{{ $i }} - {{ $i >= 8 ? 'Absolute Uncertainty / Cannot Detect' : ($i >= 5 ? 'Low Detection Probability' : ($i >= 3 ? 'High Detection' : 'Certain Automated Poka-Yoke')) }}</option>
                            @endfor
                        </select>
                    </div>
                </div>
            </div>

            <div>
                <label for="recommended_actions" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Recommended Actions & Controls</label>
                <textarea id="recommended_actions" name="recommended_actions" rows="3" placeholder="e.g. Increase fillet radius from 1.5mm to 3.0mm; re-run FEA fatigue simulation." class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-3 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-blue-500">{{ old('recommended_actions') }}</textarea>
            </div>

            <div class="pt-4 flex justify-end space-x-3 border-t border-slate-200 dark:border-slate-800">
                <a href="{{ route('dfmea.show', $dfmea) }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Save Risk Revision</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

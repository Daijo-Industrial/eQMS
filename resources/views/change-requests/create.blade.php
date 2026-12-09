@extends('layouts.app')

@section('title', 'Create Change Request')

@section('content')
<x-page-header title="Create Engineering Change Request">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Change Requests' => route('change-requests.index'), 'Create ECR' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<div class="max-w-4xl" x-data="{ 
    entityType: '{{ old('entity_type', request('entity_type', 'Part')) }}',
    changeNature: '{{ old('change_nature', 'permanent') }}',
    category4m: '{{ old('category_4m', 'material') }}',
    selectedPartNumber: '',
    selectedPartName: '',
    selectedCustomerName: '',
    selectedCustomerId: '',
    title: '{{ old('title', '') }}',
    showNotes: {{ old('description') ? 'true' : 'false' }},
    
    presets: {
        material: ['Change Material', 'Add Felt / Tape', 'Change Adhesive', 'Change Primer', 'Modify Material Spec'],
        machine: ['Modif Mould', 'Close Ejector Pins', 'Tooling Modification', 'Change Welding Horn / Fixture'],
        method: ['Reduce Weld Points', 'Change Process Location', 'Touch Up Spray', 'Modify Packaging Standard'],
        man: ['Operator Retraining', 'Inspection Standard Revision', 'Work Instruction Update']
    },

    updateTargetPart(event) {
        const option = event.target.options[event.target.selectedIndex];
        if (option && option.value) {
            this.selectedPartNumber = option.getAttribute('data-part-number') || '';
            this.selectedPartName = option.getAttribute('data-part-name') || '';
            this.selectedCustomerName = option.getAttribute('data-customer-name') || '';
            this.selectedCustomerId = option.getAttribute('data-customer-id') || '';
        } else {
            this.selectedPartNumber = '';
            this.selectedPartName = '';
            this.selectedCustomerName = '';
            this.selectedCustomerId = '';
        }
    },

    applyPreset(action) {
        let partInfo = '';
        if (this.selectedPartNumber) {
            partInfo = ` - ${this.selectedPartNumber}`;
            if (this.selectedPartName) {
                partInfo += ` (${this.selectedPartName})`;
            }
        }
        this.title = `${action}${partInfo}`;
    }
}">
    <x-card>
        <form action="{{ route('change-requests.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- ZONE 1: TARGET & CLASSIFICATION -->
            <div class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                    <div>
                        <label for="cr_number" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">CR Number *</label>
                        <input type="text" id="cr_number" name="cr_number" value="{{ old('cr_number', $nextCrNumber) }}" required class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-cyan-400 font-mono font-bold rounded-lg p-2 text-xs focus:ring-blue-500 focus:border-blue-500" />
                    </div>

                    <div class="md:col-span-2">
                        <div class="flex items-center justify-between mb-1">
                            <div class="flex items-center gap-3">
                                <label class="text-xs font-medium text-slate-700 dark:text-slate-300">Target *</label>
                                <div class="inline-flex items-center gap-2 text-xs">
                                    <label class="inline-flex items-center gap-1 cursor-pointer">
                                        <input type="radio" name="entity_type" value="App\Models\Part" x-model="entityType" class="text-blue-600 bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700">
                                        <span class="text-slate-700 dark:text-slate-300 text-[11px]">Part</span>
                                    </label>
                                    <label class="inline-flex items-center gap-1 cursor-pointer">
                                        <input type="radio" name="entity_type" value="App\Models\Drawing" x-model="entityType" class="text-blue-600 bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700">
                                        <span class="text-slate-700 dark:text-slate-300 text-[11px]">Drawing</span>
                                    </label>
                                </div>
                            </div>
                            <template x-if="selectedCustomerName">
                                <span class="inline-flex items-center gap-1 text-[11px] font-medium text-blue-600 dark:text-blue-400 bg-blue-500/10 border border-blue-500/20 px-2 py-0.2 rounded">
                                    OEM Customer: <strong x-text="selectedCustomerName"></strong>
                                </span>
                            </template>
                        </div>
                        <input type="hidden" name="customer_id" :value="selectedCustomerId" />

                        <!-- Target Part Selector -->
                        <div x-show="entityType.includes('Part')">
                            <select name="entity_id" :disabled="!entityType.includes('Part')" required x-on:change="updateTargetPart($event)" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2 text-xs focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Select Target Part</option>
                                @foreach($parts as $part)
                                    <option value="{{ $part->id }}" 
                                        data-part-number="{{ $part->part_number }}" 
                                        data-part-name="{{ $part->name }}" 
                                        data-customer-name="{{ $part->customer?->name ?? '' }}" 
                                        data-customer-id="{{ $part->customer_id }}"
                                        {{ old('entity_id', request('entity_id')) == $part->id ? 'selected' : '' }}>
                                        {{ $part->part_number }} — {{ $part->name }} @if($part->customer) [{{ $part->customer->name }}] @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Target Drawing Selector -->
                        <div x-show="entityType.includes('Drawing')" style="display: none;">
                            <select name="entity_id" :disabled="!entityType.includes('Drawing')" required class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2 text-xs focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Select Target Drawing</option>
                                @foreach($drawings as $drawing)
                                    <option value="{{ $drawing->id }}" {{ old('entity_id', request('entity_id')) == $drawing->id ? 'selected' : '' }}>
                                        {{ $drawing->drawing_number }} — {{ $drawing->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- 4M Category Pills & Inline Presets -->
                <div class="space-y-2 pt-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-1 bg-white dark:bg-slate-900 p-1 rounded-lg border border-slate-200 dark:border-slate-800">
                            <button type="button" x-on:click="category4m = 'material'" :class="category4m === 'material' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-200'" class="px-3 py-1 rounded text-xs font-semibold transition-all">Material</button>
                            <button type="button" x-on:click="category4m = 'machine'" :class="category4m === 'machine' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-200'" class="px-3 py-1 rounded text-xs font-semibold transition-all">Machine</button>
                            <button type="button" x-on:click="category4m = 'method'" :class="category4m === 'method' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-200'" class="px-3 py-1 rounded text-xs font-semibold transition-all">Method</button>
                            <button type="button" x-on:click="category4m = 'man'" :class="category4m === 'man' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-200'" class="px-3 py-1 rounded text-xs font-semibold transition-all">Man</button>
                            <input type="hidden" name="category_4m" :value="category4m" />
                        </div>

                        <!-- Presets as lightweight tags -->
                        <div class="flex flex-wrap items-center gap-1.5">
                            <template x-for="preset in presets[category4m] || []" :key="preset">
                                <button type="button" x-on:click="applyPreset(preset)" class="px-2 py-0.5 rounded text-[11px] font-medium bg-white dark:bg-slate-800/80 hover:bg-slate-700 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700/60 transition-colors">
                                    + <span x-text="preset"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- ECR Title -->
                    <div>
                        <input type="text" id="title" name="title" x-model="title" placeholder="ECR Title (e.g. Change Material - 76952B011P)" required class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2.5 text-xs font-semibold focus:ring-blue-500 focus:border-blue-500" />
                    </div>
                </div>
            </div>

            <!-- ZONE 2: SPECIFICATION DELTA -->
            <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-2">
                <h4 class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Specification Delta</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="before_condition" class="block text-[11px] font-semibold text-rose-600 dark:text-rose-400 mb-1">Before (Old Condition / Specification)</label>
                        <textarea id="before_condition" name="before_condition" rows="3" placeholder="e.g. 9 weld points, PP-ECOM material, assembly in Gudang 5..." class="w-full bg-slate-50 dark:bg-slate-950 border border-rose-500/30 rounded-lg p-2 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-rose-500">{{ old('before_condition') }}</textarea>
                    </div>
                    <div>
                        <label for="after_condition" class="block text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 mb-1">After (New Condition / Specification)</label>
                        <textarea id="after_condition" name="after_condition" rows="3" placeholder="e.g. 7 weld points, PP-840JFS2 material, assembly in Gudang 6..." class="w-full bg-slate-50 dark:bg-slate-950 border border-emerald-500/30 rounded-lg p-2 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-emerald-500">{{ old('after_condition') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- ZONE 3: CUTOVER & GOVERNANCE -->
            <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-4">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Change Nature</label>
                        <select name="change_nature" x-model="changeNature" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2 text-xs">
                            <option value="permanent">Permanent ECN</option>
                            <option value="temporary">Temporary Deviation</option>
                        </select>
                    </div>

                    <div>
                        <label for="customer_eo_number" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Customer EO #</label>
                        <input type="text" id="customer_eo_number" name="customer_eo_number" value="{{ old('customer_eo_number') }}" placeholder="e.g. EO AM031" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2 text-xs font-mono" />
                    </div>

                    <div>
                        <label for="effective_date" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Cutover Date</label>
                        <input type="date" id="effective_date" name="effective_date" value="{{ old('effective_date') }}" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2 text-xs" />
                    </div>

                    <div>
                        <label for="customer_approval_required" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Customer Sign-Off</label>
                        <select id="customer_approval_required" name="customer_approval_required" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg p-2 text-xs">
                            <option value="0" {{ old('customer_approval_required') == '0' ? 'selected' : '' }}>Not Required (Internal)</option>
                            <option value="1" {{ old('customer_approval_required') == '1' ? 'selected' : '' }}>Required (Sign-Off Needed)</option>
                        </select>
                    </div>
                </div>

                <!-- Inline Temporary Deviation Parameters (Revealed only if Temporary) -->
                <div x-show="changeNature === 'temporary'" style="display: none;" class="grid grid-cols-1 md:grid-cols-3 gap-3 p-3 rounded-lg bg-amber-500/5 border border-amber-500/20" x-transition>
                    <div>
                        <label for="temp_lot_quantity" class="block text-[11px] font-medium text-amber-600 dark:text-amber-400 mb-1">Trial Lot Limit</label>
                        <input type="text" id="temp_lot_quantity" name="temp_lot_quantity" value="{{ old('temp_lot_quantity') }}" placeholder="e.g. FOR QTY 1300PCS" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-1.5 text-xs text-slate-800 dark:text-slate-200" />
                    </div>
                    <div>
                        <label for="temp_start_date" class="block text-[11px] font-medium text-slate-700 dark:text-slate-300 mb-1">Temp Start Date</label>
                        <input type="date" id="temp_start_date" name="temp_start_date" value="{{ old('temp_start_date') }}" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-1.5 text-xs text-slate-800 dark:text-slate-200" />
                    </div>
                    <div>
                        <label for="temp_end_date" class="block text-[11px] font-medium text-slate-700 dark:text-slate-300 mb-1">Temp End Date</label>
                        <input type="date" id="temp_end_date" name="temp_end_date" value="{{ old('temp_end_date') }}" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-1.5 text-xs text-slate-800 dark:text-slate-200" />
                    </div>
                </div>

                <!-- Collapsible Optional Notes -->
                <div>
                    <button type="button" x-on:click="showNotes = !showNotes" class="text-xs text-slate-500 dark:text-slate-400 hover:text-blue-400 flex items-center gap-1 font-medium transition-colors">
                        <span x-text="showNotes ? '▾ Hide Additional Notes' : '▸ + Add Technical Notes / Training Date (Optional)'"></span>
                    </button>

                    <div x-show="showNotes" style="display: none;" class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-3" x-transition>
                        <div class="md:col-span-2">
                            <label for="description" class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Technical Justification</label>
                            <textarea id="description" name="description" rows="2" placeholder="Optional notes..." class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-2 text-xs text-slate-800 dark:text-slate-200">{{ old('description') }}</textarea>
                        </div>
                        <div class="space-y-3">
                            <div>
                                <label for="training_date" class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Shopfloor Training Date</label>
                                <input type="date" id="training_date" name="training_date" value="{{ old('training_date') }}" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-1.5 text-xs text-slate-800 dark:text-slate-200" />
                            </div>
                            <div>
                                <label for="priority" class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Priority</label>
                                <select id="priority" name="priority" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-1.5 text-xs text-slate-800 dark:text-slate-200">
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                    <option value="critical">Critical</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ACTION BUTTONS -->
            <div class="pt-4 flex justify-end space-x-3 border-t border-slate-200 dark:border-slate-800">
                <a href="{{ route('change-requests.index') }}">
                    <x-button variant="secondary" type="button">Cancel</x-button>
                </a>
                <x-button variant="primary" type="submit">Submit Change Request</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

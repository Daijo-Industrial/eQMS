@extends('layouts.app')

@section('title', 'ECN Logbook Matrix')

@section('content')
<div x-data="{ importModalOpen: false }">
    <x-page-header title="ECN Logbook Matrix">
        <x-slot:breadcrumbs>
            <x-breadcrumbs :links="['Change Requests' => route('change-requests.index'), 'ECN Logbook' => null]" />
        </x-slot:breadcrumbs>
        <x-slot:actions>
            <div class="flex items-center gap-2">
                <x-button variant="secondary" class="text-xs" x-on:click="importModalOpen = true">
                    Import Excel (.xlsx)
                </x-button>
                <a href="{{ route('change-requests.export-logbook', request()->query()) }}">
                    <x-button variant="secondary" class="text-xs">
                        Export CSV / Audit Report
                    </x-button>
                </a>
                <a href="{{ route('change-requests.create') }}">
                    <x-button variant="primary" class="text-xs">
                        + New ECR
                    </x-button>
                </a>
            </div>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        <!-- Summary Stats Card -->
        <x-card header="4M Engineering Change Logbook Summary">
            <dl class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Recorded Changes</dt>
                    <dd class="mt-1 text-2xl font-bold font-mono text-slate-900 dark:text-slate-100">{{ $stats['total'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Permanent Changes</dt>
                    <dd class="mt-1 text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ $stats['permanent'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Temporary Deviations</dt>
                    <dd class="mt-1 text-2xl font-bold font-mono text-amber-600 dark:text-amber-400">{{ $stats['temporary'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Customer Approval Needed</dt>
                    <dd class="mt-1 text-2xl font-bold font-mono text-blue-600 dark:text-blue-400">{{ $stats['customer_app_needed'] }}</dd>
                </div>
            </dl>
        </x-card>

        <!-- Filter & Search Controls -->
        <x-card class="p-4">
            <form method="GET" action="{{ route('change-requests.logbook') }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Search Keyword (Part #, Title, EO #, Delta)</label>
                    <x-input type="search" name="search" value="{{ request('search') }}" placeholder="Search by part #, EO AM031, material..." class="w-full" />
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">OEM Customer</label>
                    <select name="customer_id" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-xs text-slate-800 dark:text-slate-200">
                        <option value="">All Customers</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>
                                {{ $c->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Change Nature</label>
                    <select name="change_nature" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-xs text-slate-800 dark:text-slate-200">
                        <option value="">All Types (Perm & Temp)</option>
                        <option value="permanent" {{ request('change_nature') === 'permanent' ? 'selected' : '' }}>Permanent Only</option>
                        <option value="temporary" {{ request('change_nature') === 'temporary' ? 'selected' : '' }}>Temporary Only</option>
                    </select>
                </div>

                <div class="flex gap-2">
                    <x-button variant="primary" type="submit" class="text-xs py-2 w-full">Filter</x-button>
                    @if(request()->hasAny(['search', 'customer_id', 'change_nature', 'status']))
                        <a href="{{ route('change-requests.logbook') }}" class="w-full">
                            <x-button variant="secondary" type="button" class="text-xs py-2 w-full">Reset</x-button>
                        </a>
                    @endif
                </div>
            </form>
        </x-card>

        <!-- ECN Logbook Table -->
        <x-card header="Engineering Change Ledger">
            <x-data-table :headers="['#', 'Part # & Name', 'Customer / EO #', 'Change Contents', 'Before vs. After Delta', 'Nature & Dates', 'Cust. Approval', 'Status', 'Action']">
                @forelse($changeRequests as $index => $cr)
                    @php
                        $part = $cr->affected instanceof \App\Models\Part ? $cr->affected : null;
                        $partNo = $part ? $part->part_number : ($cr->affected instanceof \App\Models\Drawing ? $cr->affected->drawing_number : 'N/A');
                        $partName = $part ? $part->name : ($cr->affected instanceof \App\Models\Drawing ? $cr->affected->title : 'System');
                        $statusStr = is_object($cr->status) ? $cr->status->value : (string)$cr->status;
                    @endphp
                    <tr class="hover:bg-slate-700/20 transition-colors">
                        <td class="px-6 py-4 text-sm font-mono text-slate-500 dark:text-slate-400 whitespace-nowrap align-top">
                            {{ $changeRequests->firstItem() + $index }}
                        </td>

                        <td class="px-6 py-4 text-sm align-top min-w-[180px]">
                            @if($part)
                                <a href="{{ route('parts.show', $part) }}" class="font-bold text-blue-600 dark:text-blue-400 hover:underline block font-mono">
                                    {{ $partNo }}
                                </a>
                            @else
                                <span class="font-bold text-slate-800 dark:text-slate-200 block font-mono">{{ $partNo }}</span>
                            @endif
                            <span class="text-xs text-slate-500 dark:text-slate-400 block truncate max-w-xs mt-0.5" title="{{ $partName }}">{{ $partName }}</span>
                            @if($part?->model)
                                <span class="inline-block text-[10px] font-mono bg-white dark:bg-slate-800 text-slate-500 dark:text-slate-400 px-1.5 py-0.2 rounded mt-1 border border-slate-200 dark:border-slate-700">
                                    {{ $part->model }}
                                </span>
                            @endif
                        </td>

                        <td class="px-6 py-4 text-sm align-top whitespace-nowrap">
                            <span class="font-semibold text-slate-800 dark:text-slate-200 block">{{ $cr->customer->name ?? 'General' }}</span>
                            @if($cr->customer_eo_number)
                                <span class="inline-flex items-center text-[10px] font-mono px-1.5 py-0.5 rounded bg-cyan-500/10 border border-cyan-500/30 text-cyan-400 font-semibold mt-1">
                                    {{ $cr->customer_eo_number }}
                                </span>
                            @endif
                        </td>

                        <td class="px-6 py-4 text-sm align-top min-w-[200px]">
                            <div class="font-medium text-slate-900 dark:text-slate-100 text-xs">{{ $cr->title }}</div>
                            @if($cr->training_date)
                                <div class="text-[10px] text-slate-500 dark:text-slate-400 mt-1">
                                    Training: <span class="text-slate-700 dark:text-slate-300 font-mono">{{ $cr->training_date->format('M d, Y') }}</span>
                                </div>
                            @endif
                        </td>

                        <td class="px-6 py-4 text-xs align-top min-w-[280px]">
                            @if($cr->before_condition || $cr->after_condition)
                                <div class="space-y-1.5">
                                    @if($cr->before_condition)
                                        <div class="p-1.5 rounded bg-rose-500/10 border border-rose-500/20 text-rose-300 text-[11px]">
                                            <strong class="text-rose-600 dark:text-rose-400 font-semibold">Before:</strong> {{ $cr->before_condition }}
                                        </div>
                                    @endif
                                    @if($cr->after_condition)
                                        <div class="p-1.5 rounded bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-[11px]">
                                            <strong class="text-emerald-600 dark:text-emerald-400 font-semibold">After:</strong> {{ $cr->after_condition }}
                                        </div>
                                    @endif
                                </div>
                            @else
                                <span class="text-slate-500 italic text-[11px]">No specific 4M delta recorded</span>
                            @endif
                        </td>

                        <td class="px-6 py-4 text-xs align-top whitespace-nowrap">
                            @if($cr->change_nature === 'temporary')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-500/10 border border-amber-500/30 text-amber-600 dark:text-amber-400">
                                    Temporary Deviation
                                </span>
                                @if($cr->temp_lot_quantity)
                                    <div class="text-[10px] font-mono text-amber-300 mt-1">
                                        Limit: {{ $cr->temp_lot_quantity }}
                                    </div>
                                @endif
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-500/10 border border-emerald-500/30 text-emerald-600 dark:text-emerald-400">
                                    Permanent ECN
                                </span>
                            @endif

                            @if($cr->effective_date)
                                <div class="text-[10px] text-slate-500 dark:text-slate-400 mt-1">
                                    Cutover: <span class="font-mono text-slate-700 dark:text-slate-300">{{ $cr->effective_date->format('M d, Y') }}</span>
                                </div>
                            @endif
                        </td>

                        <td class="px-6 py-4 text-xs align-top whitespace-nowrap">
                            @if($cr->customer_approval_required)
                                @if($cr->customer_approved)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-500/10 border border-emerald-500/30 text-emerald-600 dark:text-emerald-400">
                                        Customer Approved
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-500/10 border border-amber-500/30 text-amber-600 dark:text-amber-400">
                                        Approval Needed
                                    </span>
                                @endif
                            @else
                                <span class="text-slate-500 text-[10px]">Internal Only (No Need)</span>
                            @endif
                        </td>

                        <td class="px-6 py-4 text-sm align-top whitespace-nowrap">
                            <x-badge :type="is_object($cr->status) ? $cr->status->badgeType() : 'info'">
                                {{ is_object($cr->status) ? $cr->status->label() : ucfirst($statusStr) }}
                            </x-badge>
                        </td>

                        <td class="px-6 py-4 text-sm align-top whitespace-nowrap space-x-2">
                            <a href="{{ route('change-requests.show', $cr) }}" class="text-blue-600 dark:text-blue-400 hover:underline text-xs">
                                View
                            </a>
                            <a href="{{ route('change-requests.edit', $cr) }}" class="text-slate-500 dark:text-slate-400 hover:underline text-xs">
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                            No change request records found in the logbook matching your criteria.
                        </td>
                    </tr>
                @endforelse
            </x-data-table>

            <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                {{ $changeRequests->links() }}
            </div>
        </x-card>
    </div>

    <!-- Import Excel Modal -->
    <div x-show="importModalOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-slate-50 dark:bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" x-transition>
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl w-full max-w-lg p-6 shadow-2xl space-y-4">
            <div class="flex justify-between items-center border-b border-slate-200 dark:border-slate-800 pb-3">
                <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Import ECN Logbook (.xlsx)</h3>
                <button type="button" x-on:click="importModalOpen = false" class="text-slate-500 dark:text-slate-400 hover:text-slate-200 text-xs font-semibold uppercase tracking-wider">Close</button>
            </div>

            <form action="{{ route('change-requests.import-logbook') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Upload an Excel workbook (.xlsx). The system will automatically map parts, customers, before/after conditions, and trigger APQP impact analysis.
                </p>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Select Excel File (.xlsx)</label>
                    <input type="file" name="file" accept=".xlsx" required class="block w-full text-xs text-slate-500 dark:text-slate-400 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:bg-slate-700 file:text-slate-200 hover:file:bg-slate-600" />
                </div>

                <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end space-x-3">
                    <x-button variant="secondary" type="button" x-on:click="importModalOpen = false" class="text-xs">Cancel</x-button>
                    <x-button variant="primary" type="submit" class="text-xs">Start Import</x-button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

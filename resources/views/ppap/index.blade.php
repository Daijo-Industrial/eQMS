@extends('layouts.app')

@section('title', 'PPAP Packages')

@section('content')
<x-page-header title="Production Part Approval Process (PPAP)">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['PPAP' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('ppap.create') }}">
            <x-button variant="primary">New PPAP Package</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<x-card>
    <x-data-table :headers="['Package Name / Code', 'Part Number', 'Supplier', 'Submission Level', 'Status', 'Actions']">
        @forelse($packages as $package)
            <tr class="hover:bg-slate-700/30 transition-colors">
                <td class="px-6 py-4 text-sm font-semibold text-slate-100">
                    <a href="{{ route('ppap.show', $package) }}" class="text-blue-400 hover:underline block">
                        PPAP Package #{{ $package->id }} (Level {{ $package->level }})
                    </a>
                </td>
                <td class="px-6 py-4 text-sm text-slate-300">
                    @if($package->part)
                        <a href="{{ route('parts.show', $package->part) }}" class="text-slate-200 hover:text-blue-400 font-medium">
                            {{ $package->part->part_number }}
                        </a>
                        <span class="text-xs text-slate-500 block truncate max-w-xs">{{ $package->part->name }}</span>
                    @else
                        <span class="text-slate-500 italic">No Part</span>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm text-slate-300">
                    {{ $package->supplier?->name ?? 'Internal Manufacturing' }}
                </td>
                <td class="px-6 py-4 text-sm text-slate-300 font-medium">
                    Level {{ $package->level ?? 3 }}
                </td>
                <td class="px-6 py-4 text-sm">
                    @php $packageStatus = is_object($package->status) ? $package->status->value : ($package->status ?? ''); @endphp
                    @if($packageStatus === 'approved')
                        <x-badge type="success">Approved</x-badge>
                    @elseif($packageStatus === 'rejected')
                        <x-badge type="danger">Rejected</x-badge>
                    @elseif($packageStatus === 'submitted')
                        <x-badge type="warning">In Review</x-badge>
                    @else
                        <x-badge type="info">{{ is_object($package->status) ? $package->status->label() : ucfirst($package->status ?? 'Draft') }}</x-badge>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm font-medium space-x-2">
                    <a href="{{ route('ppap.show', $package) }}" class="text-blue-400 hover:text-blue-300 font-semibold">
                        View Package
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-6 py-8 text-center text-slate-400">
                    <x-empty-state 
                        title="No PPAP Packages" 
                        message="Create a PPAP package to initiate supplier production part approvals."
                    />
                </td>
            </tr>
        @endforelse
    </x-data-table>

    @if(isset($packages) && method_exists($packages, 'hasPages') && $packages->hasPages())
        <div class="px-6 py-4 border-t border-slate-700/50">
            {{ $packages->links() }}
        </div>
    @endif
</x-card>
@endsection

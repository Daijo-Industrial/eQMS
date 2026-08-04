@extends('layouts.app')

@section('title', 'Change Requests')

@section('content')
<x-page-header title="Engineering Change Requests (ECR)">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Change Requests' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('change-requests.create') }}">
            <x-button variant="primary">New Change Request</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<x-card>
    <x-data-table :headers="['CR Number / Title', 'Target Entity', 'Priority', 'Status', 'Requested By', 'Actions']">
        @forelse($changeRequests as $cr)
            <tr class="hover:bg-slate-700/30 transition-colors">
                <td class="px-6 py-4 text-sm font-semibold text-slate-100">
                    <a href="{{ route('change-requests.show', $cr) }}" class="text-blue-400 hover:underline block">
                        {{ $cr->cr_number ?? 'CR-' . $cr->id }}
                    </a>
                    <span class="text-xs text-slate-400 font-normal truncate block max-w-xs" title="{{ $cr->title }}">
                        {{ $cr->title }}
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-slate-300">
                    {{ class_basename($cr->entity_type ?? 'Entity') }} #{{ $cr->entity_id }}
                </td>
                <td class="px-6 py-4 text-sm">
                    @if(($cr->priority ?? 'medium') === 'high' || ($cr->priority ?? '') === 'urgent')
                        <x-badge type="danger">{{ ucfirst($cr->priority ?? 'High') }}</x-badge>
                    @else
                        <x-badge type="info">{{ ucfirst($cr->priority ?? 'Medium') }}</x-badge>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm">
                    @if(($cr->status ?? 'open') === 'resolved' || ($cr->status ?? '') === 'closed')
                        <x-badge type="success">{{ ucfirst($cr->status) }}</x-badge>
                    @else
                        <x-badge type="warning">{{ ucfirst($cr->status ?? 'Open') }}</x-badge>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm text-slate-400">
                    {{ $cr->requester?->name ?? 'System' }}
                </td>
                <td class="px-6 py-4 text-sm font-medium">
                    <a href="{{ route('change-requests.show', $cr) }}" class="text-blue-400 hover:text-blue-300 font-semibold">
                        View Details
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-6 py-8 text-center text-slate-400">
                    <x-empty-state 
                        title="No Change Requests" 
                        message="No engineering change requests recorded yet."
                    />
                </td>
            </tr>
        @endforelse
    </x-data-table>

    @if(isset($changeRequests) && method_exists($changeRequests, 'hasPages') && $changeRequests->hasPages())
        <div class="px-6 py-4 border-t border-slate-700/50">
            {{ $changeRequests->links() }}
        </div>
    @endif
</x-card>
@endsection

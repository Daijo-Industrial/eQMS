@extends('layouts.app')

@section('title', 'Audit Trail Log')

@section('content')
<x-page-header title="System Audit Trail Log">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Audit Log' => null]" />
    </x-slot:breadcrumbs>
</x-page-header>

<x-card>
    <x-data-table :headers="['Timestamp', 'User', 'Action', 'Entity Type', 'Revision', 'Reason / Context', 'Actions']">
        @forelse($audits as $audit)
            <tr class="hover:bg-slate-700/30 transition-colors">
                <td class="px-6 py-4 text-xs font-mono text-slate-300 whitespace-nowrap">
                    {{ $audit->created_at ? $audit->created_at->format('Y-m-d H:i:s') : 'N/A' }}
                </td>
                <td class="px-6 py-4 text-sm font-medium text-slate-100 whitespace-nowrap">
                    {{ $audit->user_name ?? ($audit->user?->name ?? 'System') }}
                </td>
                <td class="px-6 py-4 text-xs font-bold uppercase whitespace-nowrap">
                    @if($audit->action === 'created')
                        <x-badge type="success">Created</x-badge>
                    @elseif($audit->action === 'updated' || $audit->action === 'revision_added')
                        <x-badge type="info">{{ $audit->action }}</x-badge>
                    @elseif($audit->action === 'deleted')
                        <x-badge type="danger">Deleted</x-badge>
                    @else
                        <x-badge type="warning">{{ $audit->action }}</x-badge>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm text-blue-400 font-medium whitespace-nowrap">
                    {{ class_basename($audit->entity_type) }} #{{ $audit->entity_id }}
                </td>
                <td class="px-6 py-4 text-xs font-mono text-slate-300 whitespace-nowrap">
                    {{ $audit->revision ?? 'N/A' }}
                </td>
                <td class="px-6 py-4 text-sm text-slate-300 truncate max-w-xs" title="{{ $audit->reason ?? '' }}">
                    {{ $audit->reason ?? 'Quality System Action' }}
                </td>
                <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                    <a href="{{ route('audit.show', $audit) }}" class="text-blue-400 hover:text-blue-300 font-semibold">
                        View Audit Details
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-6 py-8 text-center text-slate-400">
                    <x-empty-state 
                        title="No Audit Log Events" 
                        message="System actions and data revisions will be captured here automatically."
                    />
                </td>
            </tr>
        @endforelse
    </x-data-table>

    @if(isset($audits) && method_exists($audits, 'hasPages') && $audits->hasPages())
        <div class="px-6 py-4 border-t border-slate-700/50">
            {{ $audits->links() }}
        </div>
    @endif
</x-card>
@endsection

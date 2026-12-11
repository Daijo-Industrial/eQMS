@props([
    'entityType',
    'entityId',
])

@php
    $charLinks = \App\Models\CharacteristicLink::query()
        ->with('characteristic')
        ->whereIn('linkable_type', [$entityType, 'App\\Models\\' . $entityType])
        ->where('linkable_id', $entityId)
        ->get();
@endphp

<x-card header="Linked Characteristics (Golden Thread)">
    <x-data-table :headers="['Characteristic', 'Type', 'Specification', 'Role', 'Risk Rating']">
        @forelse($charLinks as $link)
            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                <td class="px-5 py-3 font-semibold text-sm text-slate-900 dark:text-slate-100">
                    {{ $link->characteristic?->name ?? '#' . $link->characteristic_id }}
                </td>
                <td class="px-5 py-3 text-xs capitalize">{{ $link->characteristic?->type ?? '—' }}</td>
                <td class="px-5 py-3 font-mono text-xs">{{ $link->characteristic?->specification ?? '—' }}</td>
                <td class="px-5 py-3 text-xs"><x-badge type="info">{{ ucfirst($link->role) }}</x-badge></td>
                <td class="px-5 py-3 font-mono text-xs">{{ $link->risk_rating ?? '—' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-5 py-6 text-center text-sm text-slate-500 dark:text-slate-400">
                    No characteristics linked to this record yet.
                </td>
            </tr>
        @endforelse
    </x-data-table>
</x-card>

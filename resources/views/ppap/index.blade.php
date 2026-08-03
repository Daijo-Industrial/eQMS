@extends('layouts.app')

@section('title', 'PPAP Packages')

@section('content')
<x-page-header title="PPAP Packages">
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
    <x-data-table :headers="['Package ID', 'Part', 'Supplier', 'Level', 'Status', 'Date', 'Actions']">
        <tr>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-100">PKG-001</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-300">P-10029 - Widget Assembly</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-300">Supplier ABC</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-300">Level 3</td>
            <td class="px-6 py-4 whitespace-nowrap">
                <x-badge type="pending">In Review</x-badge>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-400">2023-10-25</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                <a href="{{ route('ppap.show', 1) }}" class="text-blue-500 hover:text-blue-400">View</a>
            </td>
        </tr>
    </x-data-table>
</x-card>
@endsection

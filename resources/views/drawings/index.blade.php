@extends('layouts.app')

@section('title', 'Drawings')

@section('content')
<x-page-header title="Engineering Drawings">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Drawings' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('drawings.create') }}">
            <x-button variant="primary">New Drawing</x-button>
        </a>
    </x-slot:actions>
</x-page-header>

<x-card>
    <x-data-table :headers="['Drawing Number', 'Part', 'Latest Rev', 'Status', 'Actions']">
        <tr>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-100">DRW-2005</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-300">P-10029</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-300">C.2</td>
            <td class="px-6 py-4 whitespace-nowrap"><x-badge type="success">Released</x-badge></td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                <a href="{{ route('drawings.show', 1) }}" class="text-blue-500 hover:text-blue-400">View</a>
            </td>
        </tr>
    </x-data-table>
</x-card>
@endsection

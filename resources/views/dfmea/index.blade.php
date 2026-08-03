@extends('layouts.app')
@section('title', 'DFMEA')
@section('content')
<x-page-header title="Design FMEA">
    <x-slot:breadcrumbs><x-breadcrumbs :links="['DFMEA' => null]" /></x-slot:breadcrumbs>
    <x-slot:actions><a href="{{ route('dfmea.create') }}"><x-button variant="primary">New DFMEA</x-button></a></x-slot:actions>
</x-page-header>
<x-card>
    <x-data-table :headers="['ID', 'Part', 'Rev', 'RPN Max', 'Status', 'Actions']">
        <tr>
            <td class="px-6 py-4">DFMEA-001</td>
            <td class="px-6 py-4">P-10029</td>
            <td class="px-6 py-4">1.0</td>
            <td class="px-6 py-4 text-amber-500 font-bold">120</td>
            <td class="px-6 py-4"><x-badge type="success">Approved</x-badge></td>
            <td class="px-6 py-4"><a href="{{ route('dfmea.show', 1) }}" class="text-blue-500">View</a></td>
        </tr>
    </x-data-table>
</x-card>
@endsection

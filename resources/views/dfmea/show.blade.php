@extends('layouts.app')
@section('title', 'DFMEA Details')
@section('content')
<x-page-header title="DFMEA: DFMEA-001">
    <x-slot:breadcrumbs><x-breadcrumbs :links="['DFMEA' => route('dfmea.index'), 'DFMEA-001' => null]" /></x-slot:breadcrumbs>
</x-page-header>
<x-card header="Revision History">
    <x-data-table :headers="['Rev', 'Changes', 'Max RPN', 'Date', 'Status']">
        <tr>
            <td class="px-6 py-4">1.0</td>
            <td class="px-6 py-4">Initial Release</td>
            <td class="px-6 py-4 text-amber-500">120</td>
            <td class="px-6 py-4">2023-01-15</td>
            <td class="px-6 py-4"><x-badge type="success">Approved</x-badge></td>
        </tr>
    </x-data-table>
</x-card>
@endsection

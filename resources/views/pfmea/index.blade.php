@extends('layouts.app')
@section('title', 'PFMEA')
@section('content')
<x-page-header title="Process FMEA">
    <x-slot:breadcrumbs><x-breadcrumbs :links="['PFMEA' => null]" /></x-slot:breadcrumbs>
    <x-slot:actions><a href="{{ route('pfmea.create') }}"><x-button variant="primary">New PFMEA</x-button></a></x-slot:actions>
</x-page-header>
<x-card>
    <x-data-table :headers="['ID', 'Process', 'Rev', 'Status', 'Actions']">
        <tr>
            <td class="px-6 py-4" colspan="5"><x-empty-state title="No PFMEAs" message="Create a PFMEA to get started." /></td>
        </tr>
    </x-data-table>
</x-card>
@endsection

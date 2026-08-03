@extends('layouts.app')
@section('title', 'Suppliers')
@section('content')
<x-page-header title="Suppliers">
    <x-slot:breadcrumbs><x-breadcrumbs :links="['Suppliers' => null]" /></x-slot:breadcrumbs>
    <x-slot:actions><a href="#"><x-button variant="primary">New Supplier</x-button></a></x-slot:actions>
</x-page-header>
<x-card>
    <x-data-table :headers="['ID', 'Name', 'Contact', 'Status', 'Actions']">
        <tr>
            <td class="px-6 py-4" colspan="5"><x-empty-state title="No Suppliers" message="Add a supplier to the database." /></td>
        </tr>
    </x-data-table>
</x-card>
@endsection

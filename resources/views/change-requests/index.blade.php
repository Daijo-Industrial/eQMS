@extends('layouts.app')
@section('title', 'Change Requests')
@section('content')
<x-page-header title="Change Requests">
    <x-slot:breadcrumbs><x-breadcrumbs :links="['Change Requests' => null]" /></x-slot:breadcrumbs>
    <x-slot:actions><a href="#"><x-button variant="primary">New Request</x-button></a></x-slot:actions>
</x-page-header>
<x-card>
    <x-data-table :headers="['ID', 'Title', 'Priority', 'Status', 'Actions']">
        <tr>
            <td class="px-6 py-4" colspan="5"><x-empty-state title="No Change Requests" message="Create a change request to get started." /></td>
        </tr>
    </x-data-table>
</x-card>
@endsection

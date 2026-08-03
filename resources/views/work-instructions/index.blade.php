@extends('layouts.app')
@section('title', 'Work Instructions')
@section('content')
<x-page-header title="Work Instructions">
    <x-slot:breadcrumbs><x-breadcrumbs :links="['Work Instructions' => null]" /></x-slot:breadcrumbs>
    <x-slot:actions><a href="#"><x-button variant="primary">New Instruction</x-button></a></x-slot:actions>
</x-page-header>
<x-card>
    <x-data-table :headers="['ID', 'Title', 'Station', 'Status', 'Actions']">
        <tr>
            <td class="px-6 py-4" colspan="5"><x-empty-state title="No Instructions" message="Create one to start." /></td>
        </tr>
    </x-data-table>
</x-card>
@endsection

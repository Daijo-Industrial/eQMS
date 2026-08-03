@extends('layouts.app')
@section('title', 'Control Plans')
@section('content')
<x-page-header title="Control Plans">
    <x-slot:breadcrumbs><x-breadcrumbs :links="['Control Plans' => null]" /></x-slot:breadcrumbs>
    <x-slot:actions><a href="#"><x-button variant="primary">New Control Plan</x-button></a></x-slot:actions>
</x-page-header>
<x-card>
    <x-data-table :headers="['ID', 'Part', 'Status', 'Actions']">
        <tr>
            <td class="px-6 py-4" colspan="4"><x-empty-state title="No Control Plans" message="Create a control plan to get started." /></td>
        </tr>
    </x-data-table>
</x-card>
@endsection

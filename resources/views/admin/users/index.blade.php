@extends('layouts.app')
@section('title', 'Users Management')
@section('content')
<x-page-header title="Users">
    <x-slot:breadcrumbs><x-breadcrumbs :links="['Admin' => null, 'Users' => null]" /></x-slot:breadcrumbs>
    <x-slot:actions><a href="#"><x-button variant="primary">Add User</x-button></a></x-slot:actions>
</x-page-header>
<x-card>
    <x-data-table :headers="['Name', 'Email', 'Role', 'Status', 'Actions']">
        <tr>
            <td class="px-6 py-4">Admin User</td>
            <td class="px-6 py-4">admin@eqms.local</td>
            <td class="px-6 py-4"><x-badge type="info">Administrator</x-badge></td>
            <td class="px-6 py-4"><x-badge type="success">Active</x-badge></td>
            <td class="px-6 py-4"><a href="#" class="text-blue-500">Edit Role</a></td>
        </tr>
    </x-data-table>
</x-card>
@endsection

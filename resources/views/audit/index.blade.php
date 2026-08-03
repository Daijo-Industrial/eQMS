@extends('layouts.app')
@section('title', 'Audit Log')
@section('content')
<x-page-header title="Audit Log">
    <x-slot:breadcrumbs><x-breadcrumbs :links="['Audit Log' => null]" /></x-slot:breadcrumbs>
</x-page-header>
<x-card>
    <div class="flex gap-4 mb-4">
        <x-select id="type" label=""><option>All Entities</option></x-select>
        <x-select id="action" label=""><option>All Actions</option></x-select>
        <x-input id="date" type="date" label="" />
    </div>
    <x-data-table :headers="['Date', 'User', 'Action', 'Entity', 'Details']">
        <tr>
            <td class="px-6 py-4 text-sm text-slate-300">2023-11-01 10:00:00</td>
            <td class="px-6 py-4 text-sm text-slate-300">Admin</td>
            <td class="px-6 py-4 text-sm text-blue-400">UPDATED</td>
            <td class="px-6 py-4 text-sm text-slate-300">Part P-10029</td>
            <td class="px-6 py-4 text-sm"><a href="{{ route('audit.show', 1) }}" class="text-blue-500">View JSON</a></td>
        </tr>
    </x-data-table>
    <div class="mt-4">{{-- Pagination --}}</div>
</x-card>
@endsection

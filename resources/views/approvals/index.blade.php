@extends('layouts.app')
@section('title', 'Approvals')
@section('content')
<x-page-header title="My Approvals">
    <x-slot:breadcrumbs><x-breadcrumbs :links="['Approvals' => null]" /></x-slot:breadcrumbs>
</x-page-header>
<x-card>
    <div class="border-b border-slate-700/50 mb-4">
        <nav class="-mb-px flex space-x-8">
            <a href="#" class="border-blue-500 text-blue-500 py-4 px-1 border-b-2 font-medium text-sm">Pending</a>
            <a href="#" class="border-transparent text-slate-400 py-4 px-1 border-b-2 font-medium text-sm">Approved</a>
            <a href="#" class="border-transparent text-slate-400 py-4 px-1 border-b-2 font-medium text-sm">Rejected</a>
        </nav>
    </div>
    <x-data-table :headers="['Entity', 'Type', 'Requested By', 'Date', 'Actions']">
        <tr>
            <td class="px-6 py-4">PKG-001</td>
            <td class="px-6 py-4">PPAP Package</td>
            <td class="px-6 py-4">John Doe</td>
            <td class="px-6 py-4">2023-11-01</td>
            <td class="px-6 py-4"><a href="{{ route('approvals.show', 1) }}" class="text-blue-500">Review</a></td>
        </tr>
    </x-data-table>
</x-card>
@endsection

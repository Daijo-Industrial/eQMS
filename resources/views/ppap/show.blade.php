@extends('layouts.app')

@section('title', 'PPAP Management')

@section('content')
<x-page-header title="PPAP Package: PKG-001">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['PPAP Packages' => route('ppap.index'), 'PKG-001' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <x-button variant="success">Submit Package</x-button>
    </x-slot:actions>
</x-page-header>

<div class="mb-6">
    <x-card>
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-medium text-slate-100">Submission Progress</h3>
            <span class="text-sm font-medium text-slate-300">12/18 Elements Approved</span>
        </div>
        <div class="w-full bg-slate-700 rounded-full h-2.5">
            <div class="bg-blue-600 h-2.5 rounded-full" style="width: 66%"></div>
        </div>
    </x-card>
</div>

<x-card header="PPAP Elements">
    <x-data-table :headers="['Element', 'Requirement', 'Status', 'Reviewer', 'File', 'Actions']">
        @for($i = 1; $i <= 18; $i++)
        <tr>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-100">{{ $i }}. Element Name</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-300">Required</td>
            <td class="px-6 py-4 whitespace-nowrap">
                <x-badge type="pending">Pending Review</x-badge>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-400">Jane Smith</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-blue-500 hover:underline">
                <a href="#">document_{{ $i }}.pdf</a>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                <button class="text-emerald-500 hover:text-emerald-400">Approve</button>
                <button class="text-rose-500 hover:text-rose-400">Reject</button>
            </td>
        </tr>
        @endfor
    </x-data-table>
</x-card>
@endsection

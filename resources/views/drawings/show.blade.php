@extends('layouts.app')

@section('title', 'Drawing Details')

@section('content')
<x-page-header title="Drawing: DRW-2005">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Drawings' => route('drawings.index'), 'DRW-2005' => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <x-button variant="primary" x-data x-on:click="$dispatch('open-modal', 'add-revision')">Add Revision</x-button>
    </x-slot:actions>
</x-page-header>

<div class="space-y-6">
    <x-card header="Revision History">
        <x-data-table :headers="['Rev', 'Description', 'File', 'Date', 'Author', 'Status']">
            <tr>
                <td class="px-6 py-4 text-sm font-medium text-slate-100">C.2</td>
                <td class="px-6 py-4 text-sm text-slate-300">Updated tolerance on main bore</td>
                <td class="px-6 py-4 text-sm text-blue-500 hover:underline"><a href="#">drw_2005_c2.pdf</a></td>
                <td class="px-6 py-4 text-sm text-slate-400">2023-11-01</td>
                <td class="px-6 py-4 text-sm text-slate-400">Mike Johnson</td>
                <td class="px-6 py-4"><x-badge type="success">Released</x-badge></td>
            </tr>
        </x-data-table>
    </x-card>
</div>

<x-modal name="add-revision" title="Add Revision">
    <div class="p-6">
        <h2 class="text-lg font-medium text-slate-100 mb-4">Add Drawing Revision</h2>
        @include('drawings._revision-form')
    </div>
</x-modal>
@endsection

@extends('layouts.app')
@section('title', 'Create DFMEA')
@section('content')
<x-page-header title="Create DFMEA">
    <x-slot:breadcrumbs><x-breadcrumbs :links="['DFMEA' => route('dfmea.index'), 'Create' => null]" /></x-slot:breadcrumbs>
</x-page-header>
<x-card>
    <form class="space-y-4">
        <x-select id="part_id" label="Part"><option>P-10029</option></x-select>
        <x-input id="rev" label="Revision" value="1.0" />
        <x-button variant="primary">Create</x-button>
    </form>
</x-card>
@endsection

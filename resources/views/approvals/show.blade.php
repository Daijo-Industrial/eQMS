@extends('layouts.app')
@section('title', 'Review Approval')
@section('content')
<x-page-header title="Review: PKG-001">
    <x-slot:breadcrumbs><x-breadcrumbs :links="['Approvals' => route('approvals.index'), 'Review' => null]" /></x-slot:breadcrumbs>
</x-page-header>
<div class="grid grid-cols-2 gap-6">
    <x-card header="Entity Details">
        <p class="text-slate-300">Type: PPAP Package</p>
        <p class="text-slate-300">Requested By: John Doe</p>
    </x-card>
    <x-card header="My Decision">
        <form class="space-y-4">
            <x-textarea id="comment" label="Comments" rows="3"></x-textarea>
            <div class="flex space-x-2">
                <x-button variant="success">Approve</x-button>
                <x-button variant="danger">Reject</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection

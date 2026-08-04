@extends('layouts.app')

@section('title', 'Work Instruction Details')

@section('content')
<x-page-header title="Work Instruction: {{ $workInstruction->title }}">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :links="['Work Instructions' => route('work-instructions.index'), $workInstruction->title => null]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <div class="flex space-x-2">
            @if($workInstruction->is_locked)
                <form action="{{ route('work-instructions.unlock', $workInstruction) }}" method="POST">
                    @csrf
                    <x-button variant="secondary" type="submit">Unlock</x-button>
                </form>
            @else
                <form action="{{ route('work-instructions.lock', $workInstruction) }}" method="POST">
                    @csrf
                    <x-button variant="secondary" type="submit">Lock</x-button>
                </form>
                <a href="{{ route('work-instructions.edit', $workInstruction) }}">
                    <x-button variant="primary">Edit Instruction</x-button>
                </a>
            @endif
        </div>
    </x-slot:actions>
</x-page-header>

<div class="space-y-6">
    <x-card header="General Information">
        <dl class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <dt class="text-sm font-medium text-slate-400">Part</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-200">{{ $workInstruction->part->part_number ?? 'N/A' }} - {{ $workInstruction->part->name ?? '' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Revision</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-200">{{ $workInstruction->revision }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Status</dt>
                <dd class="mt-1 text-sm">
                    @if($workInstruction->is_locked)
                        <x-badge type="danger">Locked</x-badge>
                    @else
                        <x-badge type="success">Active</x-badge>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-400">Created At</dt>
                <dd class="mt-1 text-sm text-slate-300">{{ $workInstruction->created_at ? $workInstruction->created_at->format('Y-m-d H:i') : 'N/A' }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card header="Instruction Content">
        <div class="prose prose-invert max-w-none text-slate-200 whitespace-pre-line">
            {{ $workInstruction->content }}
        </div>
    </x-card>
</div>
@endsection

@extends('layouts.app')

@section('title', 'User Profile')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <x-page-header title="User Profile" description="Manage your account profile information, security password, and preferences.">
        <x-slot:breadcrumbs>
            <x-breadcrumbs :links="['Profile' => null]" />
        </x-slot:breadcrumbs>
    </x-page-header>

    <x-card header="Profile Information">
        <div class="max-w-xl">
            @include('profile.partials.update-profile-information-form')
        </div>
    </x-card>

    <x-card header="Update Password">
        <div class="max-w-xl">
            @include('profile.partials.update-password-form')
        </div>
    </x-card>

    <x-card header="Delete Account">
        <div class="max-w-xl">
            @include('profile.partials.delete-user-form')
        </div>
    </x-card>
</div>
@endsection

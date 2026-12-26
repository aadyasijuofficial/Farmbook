<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="card">
        <div class="card-header" style="background-color: #e8f5e9;">
            <h3 class="card-title mb-0"><i class="fas fa-user-circle mr-2"></i>Profile Information</h3>
        </div>
        <div class="card-body">
            @include('profile.partials.update-profile-information-form')
        </div>
    </div>

    <div class="card">
        <div class="card-header" style="background-color: #e8f5e9;">
            <h3 class="card-title mb-0">Update Password</h3>
        </div>
        <div class="card-body">
            @include('profile.partials.update-password-form')
        </div>
    </div>

    <div class="card">
        <div class="card-header" style="background-color: #fdecea;">
            <h3 class="card-title mb-0">Delete Account</h3>
        </div>
        <div class="card-body">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
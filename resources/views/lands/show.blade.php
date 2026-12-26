<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Land Details') }}
        </h2>
    </x-slot>

    <div class="card">
        <div class="card-body">
            <p><strong>Name:</strong> {{ $land->name }}</p>
            <p><strong>Plantation Year:</strong> {{ $land->plantation_year ?? '-' }}</p>
            <a href="{{ route('lands.index') }}" class="btn btn-secondary">Back to Lands</a>
        </div>
    </div>
</x-app-layout>
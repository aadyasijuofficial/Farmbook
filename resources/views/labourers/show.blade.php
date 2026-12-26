<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Labourer Details') }}
        </h2>
    </x-slot>

    <div class="card">
        <div class="card-body">
            <p><strong>Name:</strong> {{ $labourer->name }}</p>
            <p><strong>Default Day Rate:</strong> ₹{{ number_format($labourer->default_rate, 2) }}</p>
            <a href="{{ route('labourers.index') }}" class="btn btn-secondary">Back to Labourers</a>
        </div>
    </div>
</x-app-layout>
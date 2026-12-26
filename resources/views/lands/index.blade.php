<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('My Lands') }}
        </h2>
    </x-slot>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">All Lands</h3>
            <a href="{{ route('lands.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Add New Land
            </a>
        </div>
        <div class="card-body p-0">
            @if ($lands->isEmpty())
                <p class="text-muted p-3 mb-0">No lands added yet. Click "Add New Land" to get started.</p>
            @else
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Location</th>
                            <th>Plantation Year</th>
                            <th>Age</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lands as $land)
                            <tr>
                                <td>{{ $land->name }}</td>
                                <td>{{ $land->location ?? '-' }}</td>
                                <td>{{ $land->plantation_year ?? '-' }}</td>
                                <td>{{ $land->age ?? '-' }}</td>
                                <td>
                                    <a href="{{ route('lands.edit', $land) }}" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <form action="{{ route('lands.destroy', $land) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this land?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</x-app-layout>
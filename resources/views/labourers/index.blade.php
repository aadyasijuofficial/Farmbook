<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Labourers') }}
        </h2>
    </x-slot>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">All Labourers</h3>
            <a href="{{ route('labourers.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Add New Labourer
            </a>
        </div>
        <div class="card-body p-0">
            @if ($labourers->isEmpty())
                <p class="text-muted p-3 mb-0">No labourers added yet. Click "Add New Labourer" to get started.</p>
            @else
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Land(s) Assigned</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($labourers as $labourer)
                            <tr>
                                <td>{{ $labourer->name }}</td>
                                <td>
                                    @if ($labourer->lands->isEmpty())
                                        <span class="text-muted">No land assigned</span>
                                    @else
                                        {{ $labourer->lands->pluck('name')->join(', ') }}
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('labourers.edit', $labourer) }}" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <form action="{{ route('labourers.destroy', $labourer) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to remove this labourer?');">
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
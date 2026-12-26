<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Fertilizer / Pesticide Records') }}
        </h2>
    </x-slot>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">All Records</h3>
            <a href="{{ route('fertilizers.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Add New Record
            </a>
        </div>
        <div class="card-body p-0">
            @if ($fertilizers->isEmpty())
                <p class="text-muted p-3 mb-0">No fertilizer/pesticide records yet. Click "Add New Record" to get started.</p>
            @else
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Land</th>
                            <th>Brand</th>
                            <th>Chemical Content</th>
                            <th>Cost</th>
                            <th>Climate</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($fertilizers as $record)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($record->date_applied)->format('d M Y') }}</td>
                                <td>{{ $record->land->name ?? 'All Lands' }}</td>
                                <td>{{ $record->brand_name }}</td>
                                <td>{{ $record->chemical_content ?: '-' }}</td>
                                <td>₹{{ number_format($record->cost, 2) }}</td>
                                <td>{{ $record->climate ? ucfirst(str_replace('_', ' ', $record->climate)) : '-' }}</td>
                                <td>
                                    <a href="{{ route('fertilizers.edit', $record) }}" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <form action="{{ route('fertilizers.destroy', $record) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this record?');">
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
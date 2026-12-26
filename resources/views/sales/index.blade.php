<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Sell Crop / Income') }}
        </h2>
    </x-slot>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">All Sales</h3>
            <a href="{{ route('sales.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Record New Sale
            </a>
        </div>
        <div class="card-body p-0">
            @if ($sales->isEmpty())
                <p class="text-muted p-3 mb-0">No sales recorded yet. Click "Record New Sale" to get started.</p>
            @else
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Crop</th>
                            <th>Buyer</th>
                            <th>Weight (kg)</th>
                            <th>Price/kg</th>
                            <th>Total Income</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sales as $sale)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($sale->date)->format('d M Y') }}</td>
                                <td>{{ ucfirst($sale->crop_type) }}</td>
                                <td>{{ $sale->buyer_name }}</td>
                                <td>{{ number_format($sale->weight_kg, 2) }}</td>
                                <td>₹{{ number_format($sale->price_per_kg, 2) }}</td>
                                <td><strong>₹{{ number_format($sale->total_income, 2) }}</strong></td>
                                <td>
                                    <a href="{{ route('sales.edit', $sale) }}" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <form action="{{ route('sales.destroy', $sale) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this sale record?');">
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
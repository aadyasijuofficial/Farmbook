<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Labour Expenses') }}
        </h2>
    </x-slot>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">All Labour Expenses</h3>
            <a href="{{ route('labour.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> New Labour Entry
            </a>
        </div>
        <div class="card-body p-0">
            @if ($labourExpenses->isEmpty())
                <p class="text-muted p-3 mb-0">No labour expenses recorded yet. Click "New Labour Entry" to get started.</p>
            @else
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Land</th>
                            <th>Type</th>
                            <th>Total Amount</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($labourExpenses as $expense)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($expense->date)->format('d M Y') }}</td>
                                <td>{{ $expense->lands->isNotEmpty() ? $expense->lands->pluck('name')->join(', ') : 'All Lands' }}</td>
                                <td>
                                    @if ($expense->type === 'daily_total')
                                        <span class="badge badge-info">Daily Total</span>
                                    @elseif ($expense->type === 'weekly_total')
                                        <span class="badge badge-primary">Weekly Total</span>
                                    @else
                                        <span class="badge badge-secondary">Per Labourer</span>
                                    @endif
                                </td>
                                <td>₹{{ number_format($expense->total_amount, 2) }}</td>
                                <td>
                                    <a href="{{ route('labour.show', $expense) }}" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <a href="{{ route('labour.edit', $expense) }}" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <form action="{{ route('labour.destroy', $expense) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this record?');">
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
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Labour Expense Details') }}
        </h2>
    </x-slot>

    <div class="card">
        <div class="card-body">
            <p><strong>Date:</strong> {{ \Carbon\Carbon::parse($labourExpense->date)->format('d M Y') }}</p>
            <p><strong>Land(s):</strong> {{ $labourExpense->lands->isNotEmpty() ? $labourExpense->lands->pluck('name')->join(', ') : 'All Lands' }}</p>
            <p><strong>Type:</strong>
                @if ($labourExpense->type === 'daily_total')
                    Daily Total
                @elseif ($labourExpense->type === 'weekly_total')
                    Weekly Total
                @else
                    Per Labourer
                @endif
            </p>
            <p><strong>Total Amount:</strong> ₹{{ number_format($labourExpense->total_amount, 2) }}</p>

            @if ($labourExpense->type === 'per_labourer' && $labourExpense->items->isNotEmpty())
                <hr>
                <h5>Labourer Breakdown</h5>
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Labourer</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($labourExpense->items as $item)
                            <tr>
                                <td>{{ $item->labourer->name ?? 'Unknown' }}</td>
                                <td>₹{{ number_format($item->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if ($labourExpense->notes)
                <hr>
                <p><strong>Notes:</strong> {{ $labourExpense->notes }}</p>
            @endif

            <a href="{{ route('labour.index') }}" class="btn btn-secondary mt-2">Back to List</a>
        </div>
    </div>
</x-app-layout>
<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight mb-0">
                {{ __('Dashboard') }}
            </h2>
            <span class="badge badge-secondary">Season: {{ $seasonLabel }}</span>
        </div>
    </x-slot>

   <style>
        .weather-tile {
            width: 140px;
            height: 172px;
            background: #fff;
            border: 1px solid #e2e2e2;
            border-radius: 10px;
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 1px;
        }
        .weather-tile-warning {
            height: 172px;
            border-color: #f0dca0;
        }
    </style>

    {{-- Net Profit Hero Card --}}
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body text-center">
                    <h6 class="text-muted">Net Profit</h6>
                    <h1 class="{{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">
                        ₹{{ number_format($netProfit, 2) }}
                    </h1>
                    <div class="row mt-3">
                        <div class="col-6 text-end pe-4" style="border-right: 1px solid #ddd;">
                            <small class="text-muted">Total Income</small><br>
                            <strong class="text-success"><i class="fas fa-arrow-up"></i> ₹{{ number_format($totalIncome, 2) }}</strong>
                        </div>
                        <div class="col-6 text-start ps-4">
                            <small class="text-muted">Total Expense</small><br>
                            <strong class="text-danger"><i class="fas fa-arrow-down"></i> ₹{{ number_format($totalExpense, 2) }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Fertilizer/Pesticide Reminder (same date last year) --}}
    @if ($fertilizerReminders->isNotEmpty())
        <div class="row mb-3">
            <div class="col-md-12">
                @foreach ($fertilizerReminders as $reminder)
                    <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center" role="alert">
                        <i class="fas fa-bell me-2"></i>
                        <div>
                            <strong>Reminder:</strong> On this date last year ({{ \Carbon\Carbon::parse($reminder->date_applied)->format('d M Y') }}),
                            you applied <strong>{{ $reminder->brand_name }}</strong>
                            @if ($reminder->land) on <strong>{{ $reminder->land->name }}</strong> @endif.
                            It may be due again — consider checking whether a fresh application is needed.
                        </div>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="margin-left: auto;">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Current Weather (one square card per land) --}}
    @if ($landsWeather->isNotEmpty())
        <div class="row mb-3">
            <div class="col-12">
                <div class="d-flex flex-wrap gap-3">
                    @foreach ($landsWeather as $entry)
                        @if ($entry['weather'])
                            <div class="weather-tile text-center">
                                <i class="fas {{ $entry['weather']['icon'] }} text-primary mb-1" style="font-size: 1.75rem;"></i>
                                <div class="fw-bold" style="font-size: 1.1rem;">{{ $entry['weather']['temperature_c'] }}&deg;C</div>
                                <div class="text-muted small">{{ $entry['weather']['description'] }}</div>
                                <div class="text-muted small">{{ $entry['weather']['windspeed_kmh'] }} km/h</div>
                                <div class="text-muted small mt-1 fw-semibold text-truncate" style="max-width: 116px;">
                                    {{ $entry['land']->name }}
                                </div>
                                <div class="text-muted text-truncate" style="font-size: 0.7rem; max-width: 116px;">
                                    {{ $entry['weather']['location_name'] }}
                                </div>
                            </div>
                        @else
                            <div class="weather-tile weather-tile-warning text-center d-flex flex-column justify-content-center">
                                <i class="fas fa-map-marker-alt text-warning mb-1" style="font-size: 1.5rem;"></i>
                                <div class="small text-muted">No location</div>
                                <a href="{{ route('lands.edit', $entry['land']) }}" class="small">{{ $entry['land']->name }}</a>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Quick Actions --}}
    <div class="row mb-3">
        <div class="col-md-3 col-6 mb-2">
            <a href="{{ route('labourers.index') }}" class="btn btn-outline-primary w-100 py-3">
                <i class="fas fa-users d-block mb-1" style="font-size: 1.5rem;"></i>
                Add Labour
            </a>
        </div>
        <div class="col-md-3 col-6 mb-2">
            <a href="{{ route('fertilizers.index') }}" class="btn btn-outline-primary w-100 py-3">
                <i class="fas fa-flask d-block mb-1" style="font-size: 1.5rem;"></i>
                Add Fertilizer
            </a>
        </div>
        <div class="col-md-3 col-6 mb-2">
            <a href="{{ route('sales.index') }}" class="btn btn-outline-primary w-100 py-3">
                <i class="fas fa-hand-holding-usd d-block mb-1" style="font-size: 1.5rem;"></i>
                Sell Crop
            </a>
        </div>
        <div class="col-md-3 col-6 mb-2">
            <a href="{{ route('stocks.index') }}" class="btn btn-outline-primary w-100 py-3">
                <i class="fas fa-warehouse d-block mb-1" style="font-size: 1.5rem;"></i>
                Add Stock
            </a>
        </div>
    </div>

    {{-- Recent Activities --}}
    <div class="card">
        <div class="card-header bg-success text-white">
            <h3 class="card-title mb-0">Recent Activities</h3>
        </div>
        <div class="card-body p-0">
            @if ($recentActivities->isEmpty())
                <p class="text-muted p-3 mb-0">No activity yet. Start by adding a labour expense, fertilizer record, or sale.</p>
            @else
                <ul class="list-group list-group-flush">
                    @foreach ($recentActivities as $activity)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>
                                <i class="fas {{ $activity['icon'] }} text-{{ $activity['color'] }} me-2"></i>
                                {{ $activity['description'] }}
                            </span>
                            <small class="text-muted">{{ \Carbon\Carbon::parse($activity['date'])->format('d M Y') }}</small>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</x-app-layout>
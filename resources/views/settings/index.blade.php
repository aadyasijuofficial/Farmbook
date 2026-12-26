<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Settings') }}
        </h2>
    </x-slot>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h3 class="card-title mb-0">Season Configuration</h3>
        </div>
        <div class="card-body">
            <form action="{{ route('settings.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group mb-3">
                    <label for="season_start_month">Fiscal Year Start Month</label>
                    <select name="season_start_month" id="season_start_month" class="form-control @error('season_start_month') is-invalid @enderror" required>
                        @php
                            $months = [
                                1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                                5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                                9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
                            ];
                        @endphp
                        @foreach ($months as $num => $name)
                            <option value="{{ $num }}" {{ old('season_start_month', $settings->season_start_month) == $num ? 'selected' : '' }}>
                                {{ $name }}
                            </option>
                        @endforeach
                    </select>
                    @error('season_start_month')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                    <small class="form-text text-muted">
                        Reports will be calculated from this month to the same month next year (e.g. June to May).
                    </small>
                </div>

                <hr>

                <h5>Master Data Defaults</h5>

                <div class="form-group mb-3">
                    <label for="default_labour_day_rate">Default Labour Day Rate (₹)</label>
                    <input type="number" step="0.01" name="default_labour_day_rate" id="default_labour_day_rate" class="form-control @error('default_labour_day_rate') is-invalid @enderror" value="{{ old('default_labour_day_rate', $settings->default_labour_day_rate) }}">
                    @error('default_labour_day_rate')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                    <small class="form-text text-muted">
                        This is a general default. Individual labourer rates (set on the Labourers page) take priority.
                    </small>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Settings
                </button>
            </form>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header">
            <h3 class="card-title mb-0">Data Backup</h3>
        </div>
        <div class="card-body">
            <p class="text-muted">Download your records as a CSV file (opens in Excel or Google Sheets).</p>
            <a href="{{ route('export', 'lands') }}" class="btn btn-outline-secondary btn-sm mb-1">
                <i class="fas fa-download"></i> Export Lands
            </a>
            <a href="{{ route('export', 'labour') }}" class="btn btn-outline-secondary btn-sm mb-1">
                <i class="fas fa-download"></i> Export Labour Expenses
            </a>
            <a href="{{ route('export', 'fertilizers') }}" class="btn btn-outline-secondary btn-sm mb-1">
                <i class="fas fa-download"></i> Export Fertilizer Records
            </a>
            <a href="{{ route('export', 'expenses') }}" class="btn btn-outline-secondary btn-sm mb-1">
                <i class="fas fa-download"></i> Export Other Expenses
            </a>
            <a href="{{ route('export', 'stocks') }}" class="btn btn-outline-secondary btn-sm mb-1">
                <i class="fas fa-download"></i> Export Crop Stock
            </a>
            <a href="{{ route('export', 'sales') }}" class="btn btn-outline-secondary btn-sm mb-1">
                <i class="fas fa-download"></i> Export Sales
            </a>
        </div>
    </div>
</x-app-layout>
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Reports') }}
        </h2>
    </x-slot>

    @php
        // Which tab to show after a filter form submits — each form below
        // sets this so the page reopens on the same section instead of
        // always resetting to Overview.
        $activeReportTab = request('active_tab', 'overview');
    @endphp

    <ul class="nav nav-tabs mb-3" id="reportTabs" role="tablist">
        <li class="nav-item">
            <a class="nav-link {{ $activeReportTab === 'overview' ? 'active' : '' }}" data-toggle="tab" href="#tab-overview" role="tab">Overview</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeReportTab === 'profit' ? 'active' : '' }}" data-toggle="tab" href="#tab-profit" role="tab">Profit</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeReportTab === 'expense' ? 'active' : '' }}" data-toggle="tab" href="#tab-expense" role="tab">Expense</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeReportTab === 'income' ? 'active' : '' }}" data-toggle="tab" href="#tab-income" role="tab">Income</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeReportTab === 'fertilizer' ? 'active' : '' }}" data-toggle="tab" href="#tab-fertilizer" role="tab">Fertilizer/Pesticide</a>
        </li>
    </ul>

    <div class="tab-content" id="reportTabsContent">

        {{-- ===================== OVERVIEW TAB ===================== --}}
        <div class="tab-pane fade {{ $activeReportTab === 'overview' ? 'show active' : '' }}" id="tab-overview" role="tabpanel">

            {{-- Date Filter --}}
            <div class="card mb-3">
                <div class="card-body">
                    <form action="{{ route('reports.index') }}" method="GET" class="row align-items-end">
                        <input type="hidden" name="active_tab" value="overview">
                        @include('reports.partials._hidden-profit')
                        @include('reports.partials._hidden-expense')
                        @include('reports.partials._hidden-income')
                        @include('reports.partials._hidden-fertilizer')
                        <div class="col-md-4">
                            <label for="start_date">Start Date</label>
                            <input type="date" name="start_date" id="start_date" class="form-control" value="{{ $startDate }}" min="{{ $reportMinDate }}" max="{{ $reportMaxDate }}">
                        </div>
                        <div class="col-md-4">
                            <label for="end_date">End Date</label>
                            <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $endDate }}" min="{{ $reportMinDate }}" max="{{ $reportMaxDate }}">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Apply Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Summary Cards --}}
            <div class="row mb-3">
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <small class="text-muted">Total Income</small>
                            <h3 class="text-success">₹{{ number_format($totalIncome, 2) }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <small class="text-muted">Total Expense</small>
                            <h3 class="text-danger">₹{{ number_format($totalExpense, 2) }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <small class="text-muted">Net Profit</small>
                            <h3 class="{{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">₹{{ number_format($netProfit, 2) }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Income by Crop --}}
            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title mb-0">Income by Crop Type</h3>
                </div>
                <div class="card-body">
                    @if (empty($incomeByCrop))
                        <p class="text-muted mb-0">No sales recorded in this date range.</p>
                    @else
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Crop</th>
                                    <th>Income</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($incomeByCrop as $crop => $income)
                                    <tr>
                                        <td>{{ ucfirst($crop) }}</td>
                                        <td>₹{{ number_format($income, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>

            {{-- Charts --}}
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title mb-0">Income vs Expense (Monthly)</h3>
                        </div>
                        <div class="card-body">
                            <div style="height: 300px;">
                                <canvas id="incomeExpenseChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title mb-0">Expense Breakdown</h3>
                        </div>
                        <div class="card-body">
                            <div style="height: 300px;">
                                <canvas id="expenseBreakdownChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===================== PROFIT TAB ===================== --}}
        <div class="tab-pane fade {{ $activeReportTab === 'profit' ? 'show active' : '' }}" id="tab-profit" role="tabpanel">
            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title mb-0">Profit Overview</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('reports.index') }}" method="GET" class="row align-items-end mb-3">
                        <input type="hidden" name="active_tab" value="profit">
                        {{-- Preserve the main date-range filter and every other tab's state when this form submits --}}
                        @include('reports.partials._hidden-overview')
                        @include('reports.partials._hidden-expense')
                        @include('reports.partials._hidden-income')
                        @include('reports.partials._hidden-fertilizer')

                        <div class="col-md-3">
                            <label for="profit_period_type">View By</label>
                            <select name="profit_period_type" id="profit_period_type" class="form-control" onchange="this.form.submit()">
                                <option value="season" {{ $profitPeriodType === 'season' ? 'selected' : '' }}>Season</option>
                                <option value="year" {{ $profitPeriodType === 'year' ? 'selected' : '' }}>Calendar Year</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="profit_year">{{ $profitPeriodType === 'season' ? 'Season' : 'Year' }}</label>
                            <select name="profit_year" id="profit_year" class="form-control">
                                @foreach ($profitYearOptions as $year => $label)
                                    <option value="{{ $year }}" {{ $profitSelectedYear == $year ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> View
                            </button>
                        </div>
                    </form>

                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <small class="text-muted">Income</small>
                                    <h4 class="text-success mb-0">₹{{ number_format($profitOverview['income'], 2) }}</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <small class="text-muted">Expense</small>
                                    <h4 class="text-danger mb-0">₹{{ number_format($profitOverview['expense'], 2) }}</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <small class="text-muted">Net Profit</small>
                                    <h4 class="{{ $profitOverview['profit'] >= 0 ? 'text-success' : 'text-danger' }} mb-0">₹{{ number_format($profitOverview['profit'], 2) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">Year-on-Year Comparison</h5>
                        <div>
                            <a href="{{ route('reports.index', array_merge(request()->except('profit_compare_end'), ['profit_compare_end' => $profitComparePrevEnd, 'active_tab' => 'profit'])) }}" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-chevron-left"></i> Older
                            </a>
                            <a href="{{ $profitCompareHasNext ? route('reports.index', array_merge(request()->except('profit_compare_end'), ['profit_compare_end' => $profitCompareNextEnd, 'active_tab' => 'profit'])) : '#' }}"
                               class="btn btn-sm btn-outline-secondary {{ $profitCompareHasNext ? '' : 'disabled' }}">
                                Newer <i class="fas fa-chevron-right"></i>
                            </a>
                        </div>
                    </div>
                    <div style="height: 320px;">
                        <canvas id="profitComparisonChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===================== EXPENSE TAB ===================== --}}
        <div class="tab-pane fade {{ $activeReportTab === 'expense' ? 'show active' : '' }}" id="tab-expense" role="tabpanel">
            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title mb-0">Expense Overview</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('reports.index') }}" method="GET" class="row align-items-end mb-3">
                        <input type="hidden" name="active_tab" value="expense">
                        @include('reports.partials._hidden-overview')
                        @include('reports.partials._hidden-profit')
                        @include('reports.partials._hidden-income')
                        @include('reports.partials._hidden-fertilizer')

                        <div class="col-md-2">
                            <label for="expense_period_type">View By</label>
                            <select name="expense_period_type" id="expense_period_type" class="form-control" onchange="this.form.submit()">
                                <option value="weekly" {{ $expensePeriodType === 'weekly' ? 'selected' : '' }}>Weekly</option>
                                <option value="monthly" {{ $expensePeriodType === 'monthly' ? 'selected' : '' }}>Monthly</option>
                                <option value="season" {{ $expensePeriodType === 'season' ? 'selected' : '' }}>Season</option>
                                <option value="yearly" {{ $expensePeriodType === 'yearly' ? 'selected' : '' }}>Calendar Year</option>
                                <option value="range" {{ $expensePeriodType === 'range' ? 'selected' : '' }}>Date Range</option>
                            </select>
                        </div>

                        @if ($expensePeriodType === 'weekly')
                            <div class="col-md-2">
                                <label for="expense_date">Any date in week</label>
                                <input type="date" name="expense_date" id="expense_date" class="form-control" value="{{ $expenseAnchorDate }}" min="{{ $reportMinDate }}" max="{{ $reportMaxDate }}">
                            </div>
                        @elseif ($expensePeriodType === 'monthly')
                            <div class="col-md-2">
                                <label for="expense_month">Month</label>
                                <input type="month" name="expense_month" id="expense_month" class="form-control" value="{{ $expenseMonthInput }}">
                            </div>
                        @elseif ($expensePeriodType === 'season')
                            <div class="col-md-2">
                                <label for="expense_season_year">Season</label>
                                <select name="expense_season_year" id="expense_season_year" class="form-control">
                                    @foreach ($expenseSeasonYearOptions as $year => $label)
                                        <option value="{{ $year }}" {{ $expenseSeasonYear == $year ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif ($expensePeriodType === 'yearly')
                            <div class="col-md-2">
                                <label for="expense_calendar_year">Year</label>
                                <select name="expense_calendar_year" id="expense_calendar_year" class="form-control">
                                    @foreach ($expenseCalendarYearOptions as $year => $label)
                                        <option value="{{ $year }}" {{ $expenseCalendarYear == $year ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif ($expensePeriodType === 'range')
                            <div class="col-md-2">
                                <label for="expense_range_start">From</label>
                                <input type="date" name="expense_range_start" id="expense_range_start" class="form-control" value="{{ $expenseRangeStartInput }}" min="{{ $reportMinDate }}" max="{{ $reportMaxDate }}">
                            </div>
                            <div class="col-md-2">
                                <label for="expense_range_end">To</label>
                                <input type="date" name="expense_range_end" id="expense_range_end" class="form-control" value="{{ $expenseRangeEndInput }}" min="{{ $reportMinDate }}" max="{{ $reportMaxDate }}">
                            </div>
                        @endif

                        <div class="col-md-2">
                            <label for="expense_type_filter">Expense Type</label>
                            <select name="expense_type_filter" id="expense_type_filter" class="form-control">
                                <option value="all" {{ $expenseTypeFilter === 'all' ? 'selected' : '' }}>All Types</option>
                                <option value="labour" {{ $expenseTypeFilter === 'labour' ? 'selected' : '' }}>Labour</option>
                                <option value="fertilizer" {{ $expenseTypeFilter === 'fertilizer' ? 'selected' : '' }}>Fertilizer/Pesticide</option>
                                <option value="other" {{ $expenseTypeFilter === 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> View
                            </button>
                        </div>
                    </form>

                    <p class="text-muted mb-3">Showing: <strong>{{ $expPeriodLabel }}</strong> — {{ $expenseTypeFilter === 'all' ? 'All Expense Types' : ucfirst($expenseTypeFilter) }}</p>

                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <small class="text-muted">Total ({{ $expenseTypeFilter === 'all' ? 'All Types' : ucfirst($expenseTypeFilter) }})</small>
                                    <h4 class="text-danger mb-0">₹{{ number_format($expenseFilteredTotal, 2) }}</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <small class="text-muted">Labour</small>
                                    <h5 class="mb-0">₹{{ number_format($expenseRangeBreakdown['Labour'], 2) }}</h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <small class="text-muted">Fertilizer/Pesticide</small>
                                    <h5 class="mb-0">₹{{ number_format($expenseRangeBreakdown['Fertilizer/Pesticide'], 2) }}</h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <small class="text-muted">Other</small>
                                    <h5 class="mb-0">₹{{ number_format($expenseRangeBreakdown['Other'], 2) }}</h5>
                                </div>
                            </div>
                        </div>
                    </div>

                    <h5 class="mb-3">Breakdown</h5>
                    <div style="height: 300px;">
                        <canvas id="expenseOverviewChart"></canvas>
                    </div>

                    <h5 class="mb-3 mt-4">Year-on-Year Comparison</h5>
                    <div style="height: 300px;">
                        <canvas id="expenseComparisonChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===================== INCOME TAB ===================== --}}
        <div class="tab-pane fade {{ $activeReportTab === 'income' ? 'show active' : '' }}" id="tab-income" role="tabpanel">
            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title mb-0">Income Overview</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('reports.index') }}" method="GET" class="row align-items-end mb-3">
                        <input type="hidden" name="active_tab" value="income">
                        @include('reports.partials._hidden-overview')
                        @include('reports.partials._hidden-profit')
                        @include('reports.partials._hidden-expense')
                        @include('reports.partials._hidden-fertilizer')

                        <div class="col-md-2">
                            <label for="income_period_type">View By</label>
                            <select name="income_period_type" id="income_period_type" class="form-control" onchange="this.form.submit()">
                                <option value="monthly" {{ $incomePeriodType === 'monthly' ? 'selected' : '' }}>Monthly</option>
                                <option value="season" {{ $incomePeriodType === 'season' ? 'selected' : '' }}>Season</option>
                                <option value="yearly" {{ $incomePeriodType === 'yearly' ? 'selected' : '' }}>Calendar Year</option>
                                <option value="range" {{ $incomePeriodType === 'range' ? 'selected' : '' }}>Date Range</option>
                            </select>
                        </div>

                        @if ($incomePeriodType === 'monthly')
                            <div class="col-md-2">
                                <label for="income_month">Month</label>
                                <input type="month" name="income_month" id="income_month" class="form-control" value="{{ $incomeMonthInput }}">
                            </div>
                        @elseif ($incomePeriodType === 'season')
                            <div class="col-md-2">
                                <label for="income_season_year">Season</label>
                                <select name="income_season_year" id="income_season_year" class="form-control">
                                    @foreach ($incomeSeasonYearOptions as $year => $label)
                                        <option value="{{ $year }}" {{ $incomeSeasonYear == $year ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif ($incomePeriodType === 'yearly')
                            <div class="col-md-2">
                                <label for="income_calendar_year">Year</label>
                                <select name="income_calendar_year" id="income_calendar_year" class="form-control">
                                    @foreach ($incomeCalendarYearOptions as $year => $label)
                                        <option value="{{ $year }}" {{ $incomeCalendarYear == $year ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif ($incomePeriodType === 'range')
                            <div class="col-md-2">
                                <label for="income_range_start">From</label>
                                <input type="date" name="income_range_start" id="income_range_start" class="form-control" value="{{ $incomeRangeStartInput }}" min="{{ $reportMinDate }}" max="{{ $reportMaxDate }}">
                            </div>
                            <div class="col-md-2">
                                <label for="income_range_end">To</label>
                                <input type="date" name="income_range_end" id="income_range_end" class="form-control" value="{{ $incomeRangeEndInput }}" min="{{ $reportMinDate }}" max="{{ $reportMaxDate }}">
                            </div>
                        @endif

                        <div class="col-md-2">
                            <label for="income_crop_filter">Crop</label>
                            <select name="income_crop_filter" id="income_crop_filter" class="form-control">
                                <option value="all" {{ $incomeCropFilter === 'all' ? 'selected' : '' }}>All Crops</option>
                                @foreach ($allCropTypes as $crop)
                                    <option value="{{ $crop }}" {{ $incomeCropFilter === $crop ? 'selected' : '' }}>{{ ucfirst($crop) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label for="income_land_filter">Land</label>
                            <select name="income_land_filter" id="income_land_filter" class="form-control">
                                <option value="all" {{ $incomeLandFilter === 'all' ? 'selected' : '' }}>All Lands</option>
                                @foreach ($allLands as $land)
                                    <option value="{{ $land->id }}" {{ $incomeLandFilter === $land->id ? 'selected' : '' }}>{{ $land->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> View
                            </button>
                        </div>
                    </form>

                    <p class="text-muted mb-3">
                        Showing: <strong>{{ $incPeriodLabel }}</strong>
                        — Crop: {{ $incomeCropFilter === 'all' ? 'All' : ucfirst($incomeCropFilter) }}
                        — Land: {{ $incomeLandFilter === 'all' ? 'All' : $allLands->firstWhere('id', $incomeLandFilter)?->name }}
                    </p>

                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <small class="text-muted">Filtered Total Income</small>
                                    <h4 class="text-success mb-0">₹{{ number_format($incomeFilteredTotal, 2) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>

                    <h5 class="mb-3">Income Trend</h5>
                    <div style="height: 300px;">
                        <canvas id="incomeOverviewChart"></canvas>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-6">
                            <h5 class="mb-3">By Crop</h5>
                            @if (empty($incomeByCropBreakdown))
                                <p class="text-muted">No sales in this period.</p>
                            @else
                                <table class="table table-sm">
                                    <thead><tr><th>Crop</th><th>Income</th></tr></thead>
                                    <tbody>
                                        @foreach ($incomeByCropBreakdown as $crop => $amount)
                                            <tr>
                                                <td>{{ ucfirst($crop) }}</td>
                                                <td>₹{{ number_format($amount, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <h5 class="mb-3">By Land</h5>
                            @if (empty($incomeByLandBreakdown))
                                <p class="text-muted">No sales in this period.</p>
                            @else
                                <table class="table table-sm">
                                    <thead><tr><th>Land</th><th>Income</th></tr></thead>
                                    <tbody>
                                        @foreach ($incomeByLandBreakdown as $land => $amount)
                                            <tr>
                                                <td>{{ $land }}</td>
                                                <td>₹{{ number_format($amount, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    </div>

                    <h5 class="mb-3 mt-4">Year-on-Year Comparison</h5>
                    <div style="height: 300px;">
                        <canvas id="incomeComparisonChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===================== FERTILIZER / PESTICIDE TAB ===================== --}}
        <div class="tab-pane fade {{ $activeReportTab === 'fertilizer' ? 'show active' : '' }}" id="tab-fertilizer" role="tabpanel">
            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title mb-0">Fertilizer / Pesticide Usage &amp; Result</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('reports.index') }}" method="GET" class="row align-items-end mb-3">
                        <input type="hidden" name="active_tab" value="fertilizer">
                        @include('reports.partials._hidden-overview')
                        @include('reports.partials._hidden-profit')
                        @include('reports.partials._hidden-expense')
                        @include('reports.partials._hidden-income')

                        <div class="col-md-2">
                            <label for="fertilizer_period_type">View By</label>
                            <select name="fertilizer_period_type" id="fertilizer_period_type" class="form-control" onchange="this.form.submit()">
                                <option value="monthly" {{ $fertilizerPeriodType === 'monthly' ? 'selected' : '' }}>Monthly</option>
                                <option value="season" {{ $fertilizerPeriodType === 'season' ? 'selected' : '' }}>Season</option>
                                <option value="yearly" {{ $fertilizerPeriodType === 'yearly' ? 'selected' : '' }}>Calendar Year</option>
                                <option value="range" {{ $fertilizerPeriodType === 'range' ? 'selected' : '' }}>Date Range</option>
                            </select>
                        </div>

                        @if ($fertilizerPeriodType === 'monthly')
                            <div class="col-md-2">
                                <label for="fertilizer_month">Month</label>
                                <input type="month" name="fertilizer_month" id="fertilizer_month" class="form-control" value="{{ $fertilizerMonthInput }}">
                            </div>
                        @elseif ($fertilizerPeriodType === 'season')
                            <div class="col-md-2">
                                <label for="fertilizer_season_year">Season</label>
                                <select name="fertilizer_season_year" id="fertilizer_season_year" class="form-control">
                                    @foreach ($fertilizerSeasonYearOptions as $year => $label)
                                        <option value="{{ $year }}" {{ $fertilizerSeasonYear == $year ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif ($fertilizerPeriodType === 'yearly')
                            <div class="col-md-2">
                                <label for="fertilizer_calendar_year">Year</label>
                                <select name="fertilizer_calendar_year" id="fertilizer_calendar_year" class="form-control">
                                    @foreach ($fertilizerCalendarYearOptions as $year => $label)
                                        <option value="{{ $year }}" {{ $fertilizerCalendarYear == $year ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif ($fertilizerPeriodType === 'range')
                            <div class="col-md-2">
                                <label for="fertilizer_range_start">From</label>
                                <input type="date" name="fertilizer_range_start" id="fertilizer_range_start" class="form-control" value="{{ $fertilizerRangeStartInput }}" min="{{ $reportMinDate }}" max="{{ $reportMaxDate }}">
                            </div>
                            <div class="col-md-2">
                                <label for="fertilizer_range_end">To</label>
                                <input type="date" name="fertilizer_range_end" id="fertilizer_range_end" class="form-control" value="{{ $fertilizerRangeEndInput }}" min="{{ $reportMinDate }}" max="{{ $reportMaxDate }}">
                            </div>
                        @endif

                        <div class="col-md-2">
                            <label for="fertilizer_name_filter">Fertilizer</label>
                            <select name="fertilizer_name_filter" id="fertilizer_name_filter" class="form-control">
                                <option value="all" {{ $fertilizerNameFilter === 'all' ? 'selected' : '' }}>All Fertilizers</option>
                                @foreach ($allFertilizerNames as $name)
                                    <option value="{{ $name }}" {{ $fertilizerNameFilter === $name ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> View
                            </button>
                        </div>
                    </form>

                    <p class="text-muted mb-3">
                        Showing: <strong>{{ $fertPeriodLabel }}</strong>
                        — Fertilizer: {{ $fertilizerNameFilter === 'all' ? 'All' : $fertilizerNameFilter }}
                    </p>

                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <small class="text-muted">Total Cost</small>
                                    <h4 class="text-danger mb-0">₹{{ number_format($fertilizerTotalCost, 2) }}</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <small class="text-muted">Applications</small>
                                    <h4 class="mb-0">{{ $fertilizerApplicationCount }}</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <small class="text-muted">Avg Cost / Application</small>
                                    <h4 class="mb-0">₹{{ number_format($fertilizerApplicationCount ? $fertilizerTotalCost / $fertilizerApplicationCount : 0, 2) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>

                    <h5 class="mb-3">Cost Trend</h5>
                    <div style="height: 300px;">
                        <canvas id="fertilizerCostChart"></canvas>
                    </div>

                    <h5 class="mb-3 mt-4">By Land</h5>
                    @if ($fertilizerByLand->isEmpty())
                        <p class="text-muted">No fertilizer/pesticide records with a land assigned in this period.</p>
                    @else
                        <table class="table table-sm mb-4">
                            <thead><tr><th>Land</th><th>Applications</th><th>Total Cost</th></tr></thead>
                            <tbody>
                                @foreach ($fertilizerByLand as $row)
                                    <tr>
                                        <td>{{ $row->land_name }}</td>
                                        <td>{{ $row->applications }}</td>
                                        <td>₹{{ number_format($row->total_cost, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                    <h5 class="mb-3 mt-4">Usage &amp; Result Log</h5>
                    @if ($fertilizerRecords->isEmpty())
                        <p class="text-muted mb-0">No fertilizer/pesticide records in this period.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Land</th>
                                        <th>Brand</th>
                                        <th>Chemical Content</th>
                                        <th>Dosage</th>
                                        <th>Cost</th>
                                        <th>Climate</th>
                                        <th>Observation / Result</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($fertilizerRecords as $record)
                                        <tr>
                                            <td>{{ \Carbon\Carbon::parse($record->date_applied)->format('d M Y') }}</td>
                                            <td>{{ $record->land->name ?? '—' }}</td>
                                            <td>{{ $record->brand_name }}</td>
                                            <td>{{ $record->chemical_content }}</td>
                                            <td>{{ $record->dosage_amount }} {{ $record->dosage_unit === 'gms_per_cent' ? 'gms/cent' : ($record->dosage_unit === 'ml_per_litre' ? 'ml/litre' : '') }}</td>
                                            <td>₹{{ number_format($record->cost, 2) }}</td>
                                            <td>{{ $record->climate ? ucfirst(str_replace('_', ' ', $record->climate)) : '—' }}</td>
                                            <td>{{ $record->observation ?: '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

    </div> {{-- /.tab-content --}}

    @push('js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const months = @json($months);
            const monthlyIncome = @json($monthlyIncome);
            const monthlyExpense = @json($monthlyExpense);
            const expenseBreakdown = @json($expenseBreakdown);

            // Bar Chart: Income vs Expense by month
            const ctx1 = document.getElementById('incomeExpenseChart').getContext('2d');
            new Chart(ctx1, {
                type: 'bar',
                data: {
                    labels: months,
                    datasets: [
                        {
                            label: 'Income',
                            data: monthlyIncome,
                            backgroundColor: '#28a745',
                        },
                        {
                            label: 'Expense',
                            data: monthlyExpense,
                            backgroundColor: '#dc3545',
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });

            // Pie Chart: Expense breakdown by type
            const ctx2 = document.getElementById('expenseBreakdownChart').getContext('2d');
            new Chart(ctx2, {
                type: 'pie',
                data: {
                    labels: Object.keys(expenseBreakdown),
                    datasets: [{
                        data: Object.values(expenseBreakdown),
                        backgroundColor: ['#ffc107', '#17a2b8', '#6c757d'],
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                }
            });

            // Bar Chart: Profit year-on-year comparison
            const profitLabels = @json($profitComparisonLabels);
            const profitIncome = @json($profitComparisonIncome);
            const profitExpense = @json($profitComparisonExpense);
            const profitProfit = @json($profitComparisonProfit);

            const ctx3 = document.getElementById('profitComparisonChart').getContext('2d');
            new Chart(ctx3, {
                type: 'bar',
                data: {
                    labels: profitLabels,
                    datasets: [
                        {
                            label: 'Income',
                            data: profitIncome,
                            backgroundColor: '#28a745',
                            borderRadius: 4,
                        },
                        {
                            label: 'Expense',
                            data: profitExpense,
                            backgroundColor: '#dc3545',
                            borderRadius: 4,
                        },
                        {
                            label: 'Net Profit',
                            data: profitProfit,
                            backgroundColor: '#007bff',
                            borderRadius: 4,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    barPercentage: 0.7,
                    categoryPercentage: 0.6,
                    plugins: {
                        legend: { position: 'top' }
                    },
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.06)' } },
                        x: { grid: { display: false } }
                    }
                }
            });

            // Bar Chart: Expense Overview breakdown (day/week/month buckets)
            const expenseChartLabels = @json($expenseChartLabels);
            const expenseChartValues = @json($expenseChartValues);

            const ctx4 = document.getElementById('expenseOverviewChart').getContext('2d');
            new Chart(ctx4, {
                type: 'bar',
                data: {
                    labels: expenseChartLabels,
                    datasets: [{
                        label: 'Expense',
                        data: expenseChartValues,
                        backgroundColor: '#dc3545',
                        borderRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    barPercentage: 0.7,
                    categoryPercentage: 0.6,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.06)' } },
                        x: { grid: { display: false } }
                    }
                }
            });

            // Bar Chart: Expense year-on-year comparison
            const expenseComparisonLabels = @json($expenseComparisonLabels);
            const expenseComparisonValues = @json($expenseComparisonValues);

            const ctx5 = document.getElementById('expenseComparisonChart').getContext('2d');
            new Chart(ctx5, {
                type: 'bar',
                data: {
                    labels: expenseComparisonLabels,
                    datasets: [{
                        label: 'Expense',
                        data: expenseComparisonValues,
                        backgroundColor: '#dc3545',
                        borderRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    barPercentage: 0.7,
                    categoryPercentage: 0.6,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.06)' } },
                        x: { grid: { display: false } }
                    }
                }
            });

            // Bar Chart: Income Overview trend (week/month buckets)
            const incomeChartLabels = @json($incomeChartLabels);
            const incomeChartValues = @json($incomeChartValues);

            const ctx6 = document.getElementById('incomeOverviewChart').getContext('2d');
            new Chart(ctx6, {
                type: 'bar',
                data: {
                    labels: incomeChartLabels,
                    datasets: [{
                        label: 'Income',
                        data: incomeChartValues,
                        backgroundColor: '#28a745',
                        borderRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    barPercentage: 0.7,
                    categoryPercentage: 0.6,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.06)' } },
                        x: { grid: { display: false } }
                    }
                }
            });

            // Bar Chart: Income year-on-year comparison
            const incomeComparisonLabels = @json($incomeComparisonLabels);
            const incomeComparisonValues = @json($incomeComparisonValues);

            const ctx7 = document.getElementById('incomeComparisonChart').getContext('2d');
            new Chart(ctx7, {
                type: 'bar',
                data: {
                    labels: incomeComparisonLabels,
                    datasets: [{
                        label: 'Income',
                        data: incomeComparisonValues,
                        backgroundColor: '#28a745',
                        borderRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    barPercentage: 0.7,
                    categoryPercentage: 0.6,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.06)' } },
                        x: { grid: { display: false } }
                    }
                }
            });

            // Bar Chart: Fertilizer/Pesticide cost trend (week/month buckets)
            const fertilizerChartLabels = @json($fertilizerChartLabels);
            const fertilizerChartValues = @json($fertilizerChartValues);

            const ctx8 = document.getElementById('fertilizerCostChart').getContext('2d');
            new Chart(ctx8, {
                type: 'bar',
                data: {
                    labels: fertilizerChartLabels,
                    datasets: [{
                        label: 'Cost',
                        data: fertilizerChartValues,
                        backgroundColor: '#fd7e14',
                        borderRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    barPercentage: 0.7,
                    categoryPercentage: 0.6,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.06)' } },
                        x: { grid: { display: false } }
                    }
                }
            });
        });
    </script>
    @endpush
</x-app-layout>
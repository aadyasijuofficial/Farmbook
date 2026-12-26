<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\LabourExpense;
use App\Models\FertilizerRecord;
use App\Models\OtherExpense;
use App\Models\FarmSetting;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $userId = auth()->id();

        $settings = FarmSetting::firstOrCreate(
            ['user_id' => $userId],
            ['season_start_month' => 1, 'default_labour_day_rate' => 0]
        );

        // Earliest/latest dates across all record types, used to constrain
        // every date-picker input on this page so users can't pick a date
        // outside the range they actually have data for.
        $reportMinDate = collect([
            Sale::where('user_id', $userId)->min('date'),
            LabourExpense::where('user_id', $userId)->min('date'),
            FertilizerRecord::where('user_id', $userId)->min('date_applied'),
            OtherExpense::where('user_id', $userId)->min('date'),
        ])->filter()->min() ?? Carbon::now()->subYears(5)->format('Y-m-d');

        $reportMaxDate = Carbon::now()->format('Y-m-d');

        // Default date range: the current season, unless overridden by the filter form
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');
        } else {
            [$startDate, $endDate] = $this->getCurrentSeasonRange($settings->season_start_month);
        }

        // Overall totals for the selected range
        $totalIncome = Sale::where('user_id', $userId)
            ->whereBetween('date', [$startDate, $endDate])
            ->sum('total_income');

        $labourTotal = LabourExpense::where('user_id', $userId)
            ->whereBetween('date', [$startDate, $endDate])
            ->sum('total_amount');

        $fertilizerTotal = FertilizerRecord::where('user_id', $userId)
            ->whereBetween('date_applied', [$startDate, $endDate])
            ->sum('cost');

        $otherTotal = OtherExpense::where('user_id', $userId)
            ->whereBetween('date', [$startDate, $endDate])
            ->sum('amount');

        $totalExpense = $labourTotal + $fertilizerTotal + $otherTotal;
        $netProfit = $totalIncome - $totalExpense;

        // Monthly breakdown for the chart (Income vs Expense per month)
        $months = [];
        $monthlyIncome = [];
        $monthlyExpense = [];

        $period = Carbon::parse($startDate)->startOfMonth();
        $end = Carbon::parse($endDate)->startOfMonth();
        $filterStart = Carbon::parse($startDate);
        $filterEnd = Carbon::parse($endDate);

        while ($period <= $end) {
            // Clip the first/last month in the loop to the actual filter
            // range, so a boundary month doesn't pull in entries that fall
            // outside the selected start/end dates.
            $rawMonthStart = $period->copy()->startOfMonth();
            $rawMonthEnd = $period->copy()->endOfMonth();
            $monthStart = $rawMonthStart->lt($filterStart) ? $filterStart->format('Y-m-d') : $rawMonthStart->format('Y-m-d');
            $monthEnd = $rawMonthEnd->gt($filterEnd) ? $filterEnd->format('Y-m-d') : $rawMonthEnd->format('Y-m-d');

            $months[] = $period->format('M Y');

            $monthIncome = Sale::where('user_id', $userId)
                ->whereBetween('date', [$monthStart, $monthEnd])
                ->sum('total_income');

            $monthLabour = LabourExpense::where('user_id', $userId)
                ->whereBetween('date', [$monthStart, $monthEnd])
                ->sum('total_amount');

            $monthFertilizer = FertilizerRecord::where('user_id', $userId)
                ->whereBetween('date_applied', [$monthStart, $monthEnd])
                ->sum('cost');

            $monthOther = OtherExpense::where('user_id', $userId)
                ->whereBetween('date', [$monthStart, $monthEnd])
                ->sum('amount');

            $monthlyIncome[] = (float) $monthIncome;
            $monthlyExpense[] = (float) ($monthLabour + $monthFertilizer + $monthOther);

            $period->addMonth();
        }

        // Expense breakdown by type (for pie chart)
        $expenseBreakdown = [
            'Labour' => (float) $labourTotal,
            'Fertilizer/Pesticide' => (float) $fertilizerTotal,
            'Other' => (float) $otherTotal,
        ];

        // Income breakdown by crop type (for crop-wise filter, spec requirement)
        $incomeByCrop = Sale::where('user_id', $userId)
            ->whereBetween('date', [$startDate, $endDate])
            ->selectRaw('crop_type, SUM(total_income) as total')
            ->groupBy('crop_type')
            ->pluck('total', 'crop_type')
            ->toArray();

        // ----- Profit Overview (season / calendar year) + Year-on-Year comparison -----
        // This section has its own period controls, independent of the
        // date-range filter above, since the mentor's spec asks for a
        // season/yearly toggle specifically for the profit report.
        $profitPeriodType = in_array($request->input('profit_period_type'), ['season', 'year'])
            ? $request->input('profit_period_type')
            : 'season';

        // The "anchor" year the user picked from the dropdown: for a season,
        // this is the season's start year (e.g. 2025 means the 2025-26
        // season); for a calendar year, it's just that year.
        $currentAnchorYear = $profitPeriodType === 'season'
            ? (int) $this->getCurrentSeasonRange($settings->season_start_month, true)
            : (int) Carbon::now()->year;

        $profitSelectedYear = $request->filled('profit_year')
            ? (int) $request->input('profit_year')
            : $currentAnchorYear;

        // Offer the current period plus the previous 4 for the dropdown.
        $profitYearOptions = [];
        for ($i = 0; $i < 5; $i++) {
            $y = $currentAnchorYear - $i;
            $profitYearOptions[$y] = $profitPeriodType === 'season'
                ? $y . '-' . substr((string) ($y + 1), -2)
                : (string) $y;
        }

        [$profitStart, $profitEnd] = $profitPeriodType === 'season'
            ? $this->getSeasonRangeForYear($profitSelectedYear, $settings->season_start_month)
            : $this->getCalendarYearRange($profitSelectedYear);

        $profitOverview = $this->computeProfitForRange($userId, $profitStart, $profitEnd);

        // Year-on-year comparison: its own 5-period "window" that can be
        // paged backward/forward independently of the single period shown
        // above, so users can browse further back as more seasons of data
        // accumulate over time instead of always seeing just the last 5.
        $profitCompareEndYear = $request->filled('profit_compare_end')
            ? (int) $request->input('profit_compare_end')
            : $profitSelectedYear;

        // Don't allow paging into the future beyond the current period.
        if ($profitCompareEndYear > $currentAnchorYear) {
            $profitCompareEndYear = $currentAnchorYear;
        }

        $profitComparePrevEnd = $profitCompareEndYear - 5;
        $profitCompareNextEnd = min($profitCompareEndYear + 5, $currentAnchorYear);
        $profitCompareHasNext = $profitCompareEndYear < $currentAnchorYear;

        $profitComparisonLabels = [];
        $profitComparisonIncome = [];
        $profitComparisonExpense = [];
        $profitComparisonProfit = [];

        for ($i = 4; $i >= 0; $i--) {
            $y = $profitCompareEndYear - $i;
            [$rangeStart, $rangeEnd] = $profitPeriodType === 'season'
                ? $this->getSeasonRangeForYear($y, $settings->season_start_month)
                : $this->getCalendarYearRange($y);

            $figures = $this->computeProfitForRange($userId, $rangeStart, $rangeEnd);

            $profitComparisonLabels[] = $profitPeriodType === 'season'
                ? $y . '-' . substr((string) ($y + 1), -2)
                : (string) $y;
            $profitComparisonIncome[] = $figures['income'];
            $profitComparisonExpense[] = $figures['expense'];
            $profitComparisonProfit[] = $figures['profit'];
        }

        // ----- Expense Overview (weekly / monthly / season / yearly / date range) -----
        // with an expense-type filter, and its own year-on-year comparison.
        // Independent period controls from the main filter and the Profit
        // section above, per the mentor's spec.
        $expensePeriodType = in_array($request->input('expense_period_type'), ['weekly', 'monthly', 'season', 'yearly', 'range'])
            ? $request->input('expense_period_type')
            : 'season';

        $expenseTypeFilter = in_array($request->input('expense_type_filter'), ['labour', 'fertilizer', 'other'])
            ? $request->input('expense_type_filter')
            : 'all';

        $expenseAnchorDate = $request->filled('expense_date') ? $request->input('expense_date') : Carbon::now()->format('Y-m-d');
        $expenseMonthInput = $request->filled('expense_month') ? $request->input('expense_month') : Carbon::now()->format('Y-m');

        $expenseCurrentSeasonYear = (int) $this->getCurrentSeasonRange($settings->season_start_month, true);
        $expenseSeasonYear = $request->filled('expense_season_year') ? (int) $request->input('expense_season_year') : $expenseCurrentSeasonYear;

        $expenseCurrentCalendarYear = (int) Carbon::now()->year;
        $expenseCalendarYear = $request->filled('expense_calendar_year') ? (int) $request->input('expense_calendar_year') : $expenseCurrentCalendarYear;

        $expenseRangeStartInput = $request->filled('expense_range_start') ? $request->input('expense_range_start') : $startDate;
        $expenseRangeEndInput = $request->filled('expense_range_end') ? $request->input('expense_range_end') : $endDate;

        // Dropdown options for the season/year pickers (current + previous 4).
        $expenseSeasonYearOptions = [];
        for ($i = 0; $i < 5; $i++) {
            $y = $expenseCurrentSeasonYear - $i;
            $expenseSeasonYearOptions[$y] = $y . '-' . substr((string) ($y + 1), -2);
        }
        $expenseCalendarYearOptions = [];
        for ($i = 0; $i < 5; $i++) {
            $y = $expenseCurrentCalendarYear - $i;
            $expenseCalendarYearOptions[$y] = (string) $y;
        }

        switch ($expensePeriodType) {
            case 'weekly':
                $expRangeStart = Carbon::parse($expenseAnchorDate)->startOfWeek()->format('Y-m-d');
                $expRangeEnd = Carbon::parse($expenseAnchorDate)->endOfWeek()->format('Y-m-d');
                $expBucketUnit = 'day';
                $expPeriodLabel = 'Week of ' . Carbon::parse($expRangeStart)->format('d M Y') . ' – ' . Carbon::parse($expRangeEnd)->format('d M Y');
                break;

            case 'monthly':
                $monthCarbon = Carbon::createFromFormat('Y-m', $expenseMonthInput)->startOfMonth();
                $expRangeStart = $monthCarbon->copy()->startOfMonth()->format('Y-m-d');
                $expRangeEnd = $monthCarbon->copy()->endOfMonth()->format('Y-m-d');
                $expBucketUnit = 'week';
                $expPeriodLabel = $monthCarbon->format('F Y');
                break;

            case 'yearly':
                [$expRangeStart, $expRangeEnd] = $this->getCalendarYearRange($expenseCalendarYear);
                $expBucketUnit = 'month';
                $expPeriodLabel = (string) $expenseCalendarYear;
                break;

            case 'range':
                $expRangeStart = $expenseRangeStartInput;
                $expRangeEnd = $expenseRangeEndInput;
                $expBucketUnit = 'month';
                $expPeriodLabel = Carbon::parse($expRangeStart)->format('d M Y') . ' – ' . Carbon::parse($expRangeEnd)->format('d M Y');
                break;

            case 'season':
            default:
                [$expRangeStart, $expRangeEnd] = $this->getSeasonRangeForYear($expenseSeasonYear, $settings->season_start_month);
                $expBucketUnit = 'month';
                $expPeriodLabel = $expenseSeasonYear . '-' . substr((string) ($expenseSeasonYear + 1), -2);
                break;
        }

        $expenseFilteredTotal = $this->sumExpenseForType($userId, $expRangeStart, $expRangeEnd, $expenseTypeFilter);

        [$expenseChartLabels, $expenseChartValues] = $this->bucketedExpenseSeries($userId, $expRangeStart, $expRangeEnd, $expBucketUnit, $expenseTypeFilter);

        // Type breakdown for the selected range — always all three types,
        // regardless of the filter, for context alongside the filtered total.
        $expenseRangeBreakdown = [
            'Labour' => $this->sumExpenseForType($userId, $expRangeStart, $expRangeEnd, 'labour'),
            'Fertilizer/Pesticide' => $this->sumExpenseForType($userId, $expRangeStart, $expRangeEnd, 'fertilizer'),
            'Other' => $this->sumExpenseForType($userId, $expRangeStart, $expRangeEnd, 'other'),
        ];

        // Year-on-year comparison: the same period shifted back 1-4 years.
        $expenseComparisonLabels = [];
        $expenseComparisonValues = [];
        for ($i = 4; $i >= 0; $i--) {
            $cmpStart = Carbon::parse($expRangeStart)->subYears($i)->format('Y-m-d');
            $cmpEnd = Carbon::parse($expRangeEnd)->subYears($i)->format('Y-m-d');
            $cmpYear = Carbon::parse($expRangeStart)->subYears($i)->year;

            $expenseComparisonLabels[] = $expensePeriodType === 'season'
                ? $cmpYear . '-' . substr((string) ($cmpYear + 1), -2)
                : (string) $cmpYear;
            $expenseComparisonValues[] = $this->sumExpenseForType($userId, $cmpStart, $cmpEnd, $expenseTypeFilter);
        }

        // ----- Income Overview (monthly / season / yearly / date range) -----
        // with crop-wise and land-wise filters, and its own YoY comparison.
        $incomePeriodType = in_array($request->input('income_period_type'), ['monthly', 'season', 'yearly', 'range'])
            ? $request->input('income_period_type')
            : 'season';

        $allCropTypes = Sale::where('user_id', $userId)->distinct()->pluck('crop_type')->filter()->values();
        $allLands = \App\Models\Land::where('user_id', $userId)->orderBy('name')->get(['id', 'name']);

        $incomeCropFilter = $request->filled('income_crop_filter') && $allCropTypes->contains($request->input('income_crop_filter'))
            ? $request->input('income_crop_filter')
            : 'all';

        $incomeLandFilter = $request->filled('income_land_filter') && $allLands->pluck('id')->contains((int) $request->input('income_land_filter'))
            ? (int) $request->input('income_land_filter')
            : 'all';

        $incomeMonthInput = $request->filled('income_month') ? $request->input('income_month') : Carbon::now()->format('Y-m');

        $incomeCurrentSeasonYear = (int) $this->getCurrentSeasonRange($settings->season_start_month, true);
        $incomeSeasonYear = $request->filled('income_season_year') ? (int) $request->input('income_season_year') : $incomeCurrentSeasonYear;

        $incomeCurrentCalendarYear = (int) Carbon::now()->year;
        $incomeCalendarYear = $request->filled('income_calendar_year') ? (int) $request->input('income_calendar_year') : $incomeCurrentCalendarYear;

        $incomeRangeStartInput = $request->filled('income_range_start') ? $request->input('income_range_start') : $startDate;
        $incomeRangeEndInput = $request->filled('income_range_end') ? $request->input('income_range_end') : $endDate;

        $incomeSeasonYearOptions = [];
        for ($i = 0; $i < 5; $i++) {
            $y = $incomeCurrentSeasonYear - $i;
            $incomeSeasonYearOptions[$y] = $y . '-' . substr((string) ($y + 1), -2);
        }
        $incomeCalendarYearOptions = [];
        for ($i = 0; $i < 5; $i++) {
            $y = $incomeCurrentCalendarYear - $i;
            $incomeCalendarYearOptions[$y] = (string) $y;
        }

        switch ($incomePeriodType) {
            case 'monthly':
                $incMonthCarbon = Carbon::createFromFormat('Y-m', $incomeMonthInput)->startOfMonth();
                $incRangeStart = $incMonthCarbon->copy()->startOfMonth()->format('Y-m-d');
                $incRangeEnd = $incMonthCarbon->copy()->endOfMonth()->format('Y-m-d');
                $incBucketUnit = 'week';
                $incPeriodLabel = $incMonthCarbon->format('F Y');
                break;

            case 'yearly':
                [$incRangeStart, $incRangeEnd] = $this->getCalendarYearRange($incomeCalendarYear);
                $incBucketUnit = 'month';
                $incPeriodLabel = (string) $incomeCalendarYear;
                break;

            case 'range':
                $incRangeStart = $incomeRangeStartInput;
                $incRangeEnd = $incomeRangeEndInput;
                $incBucketUnit = 'month';
                $incPeriodLabel = Carbon::parse($incRangeStart)->format('d M Y') . ' – ' . Carbon::parse($incRangeEnd)->format('d M Y');
                break;

            case 'season':
            default:
                [$incRangeStart, $incRangeEnd] = $this->getSeasonRangeForYear($incomeSeasonYear, $settings->season_start_month);
                $incBucketUnit = 'month';
                $incPeriodLabel = $incomeSeasonYear . '-' . substr((string) ($incomeSeasonYear + 1), -2);
                break;
        }

        $incomeFilteredTotal = $this->sumIncomeForFilter($userId, $incRangeStart, $incRangeEnd, $incomeCropFilter, $incomeLandFilter);

        [$incomeChartLabels, $incomeChartValues] = $this->bucketedIncomeSeries($userId, $incRangeStart, $incRangeEnd, $incBucketUnit, $incomeCropFilter, $incomeLandFilter);

        // Breakdown tables for context — always show all crops / all lands
        // for the selected period, regardless of which single filter is applied.
        $incomeByCropBreakdown = Sale::where('user_id', $userId)
            ->whereBetween('date', [$incRangeStart, $incRangeEnd])
            ->when($incomeLandFilter !== 'all', fn ($q) => $q->where('land_id', $incomeLandFilter))
            ->selectRaw('crop_type, SUM(total_income) as total')
            ->groupBy('crop_type')
            ->pluck('total', 'crop_type')
            ->toArray();

        $incomeByLandBreakdown = Sale::where('sales.user_id', $userId)
            ->whereBetween('sales.date', [$incRangeStart, $incRangeEnd])
            ->when($incomeCropFilter !== 'all', fn ($q) => $q->where('sales.crop_type', $incomeCropFilter))
            ->join('lands', 'lands.id', '=', 'sales.land_id')
            ->selectRaw('lands.name as land_name, SUM(sales.total_income) as total')
            ->groupBy('lands.name')
            ->pluck('total', 'land_name')
            ->toArray();

        // Year-on-year comparison: the same period shifted back 1-4 years.
        $incomeComparisonLabels = [];
        $incomeComparisonValues = [];
        for ($i = 4; $i >= 0; $i--) {
            $cmpStart = Carbon::parse($incRangeStart)->subYears($i)->format('Y-m-d');
            $cmpEnd = Carbon::parse($incRangeEnd)->subYears($i)->format('Y-m-d');
            $cmpYear = Carbon::parse($incRangeStart)->subYears($i)->year;

            $incomeComparisonLabels[] = $incomePeriodType === 'season'
                ? $cmpYear . '-' . substr((string) ($cmpYear + 1), -2)
                : (string) $cmpYear;
            $incomeComparisonValues[] = $this->sumIncomeForFilter($userId, $cmpStart, $cmpEnd, $incomeCropFilter, $incomeLandFilter);
        }

        // ----- Fertilizer / Pesticide Usage & Result -----
        // Its own period controls (month / season / calendar year / date
        // range) plus a filter by fertilizer (brand) name, independent of
        // the other tabs above.
        $fertilizerPeriodType = in_array($request->input('fertilizer_period_type'), ['monthly', 'season', 'yearly', 'range'])
            ? $request->input('fertilizer_period_type')
            : 'season';

        $allFertilizerNames = FertilizerRecord::where('user_id', $userId)
            ->distinct()
            ->orderBy('brand_name')
            ->pluck('brand_name');

        $fertilizerNameFilter = $request->filled('fertilizer_name_filter') && $allFertilizerNames->contains($request->input('fertilizer_name_filter'))
            ? $request->input('fertilizer_name_filter')
            : 'all';

        $fertilizerMonthInput = $request->filled('fertilizer_month') ? $request->input('fertilizer_month') : Carbon::now()->format('Y-m');

        $fertilizerCurrentSeasonYear = (int) $this->getCurrentSeasonRange($settings->season_start_month, true);
        $fertilizerSeasonYear = $request->filled('fertilizer_season_year') ? (int) $request->input('fertilizer_season_year') : $fertilizerCurrentSeasonYear;

        $fertilizerCurrentCalendarYear = (int) Carbon::now()->year;
        $fertilizerCalendarYear = $request->filled('fertilizer_calendar_year') ? (int) $request->input('fertilizer_calendar_year') : $fertilizerCurrentCalendarYear;

        $fertilizerRangeStartInput = $request->filled('fertilizer_range_start') ? $request->input('fertilizer_range_start') : $startDate;
        $fertilizerRangeEndInput = $request->filled('fertilizer_range_end') ? $request->input('fertilizer_range_end') : $endDate;

        $fertilizerSeasonYearOptions = [];
        for ($i = 0; $i < 5; $i++) {
            $y = $fertilizerCurrentSeasonYear - $i;
            $fertilizerSeasonYearOptions[$y] = $y . '-' . substr((string) ($y + 1), -2);
        }
        $fertilizerCalendarYearOptions = [];
        for ($i = 0; $i < 5; $i++) {
            $y = $fertilizerCurrentCalendarYear - $i;
            $fertilizerCalendarYearOptions[$y] = (string) $y;
        }

        switch ($fertilizerPeriodType) {
            case 'monthly':
                $fertMonthCarbon = Carbon::createFromFormat('Y-m', $fertilizerMonthInput)->startOfMonth();
                $fertRangeStart = $fertMonthCarbon->copy()->startOfMonth()->format('Y-m-d');
                $fertRangeEnd = $fertMonthCarbon->copy()->endOfMonth()->format('Y-m-d');
                $fertBucketUnit = 'week';
                $fertPeriodLabel = $fertMonthCarbon->format('F Y');
                break;

            case 'yearly':
                [$fertRangeStart, $fertRangeEnd] = $this->getCalendarYearRange($fertilizerCalendarYear);
                $fertBucketUnit = 'month';
                $fertPeriodLabel = (string) $fertilizerCalendarYear;
                break;

            case 'range':
                $fertRangeStart = $fertilizerRangeStartInput;
                $fertRangeEnd = $fertilizerRangeEndInput;
                $fertBucketUnit = 'month';
                $fertPeriodLabel = Carbon::parse($fertRangeStart)->format('d M Y') . ' – ' . Carbon::parse($fertRangeEnd)->format('d M Y');
                break;

            case 'season':
            default:
                [$fertRangeStart, $fertRangeEnd] = $this->getSeasonRangeForYear($fertilizerSeasonYear, $settings->season_start_month);
                $fertBucketUnit = 'month';
                $fertPeriodLabel = $fertilizerSeasonYear . '-' . substr((string) ($fertilizerSeasonYear + 1), -2);
                break;
        }

        $fertilizerRecordsQuery = FertilizerRecord::with('land')
            ->where('fertilizer_records.user_id', $userId)
            ->whereBetween('fertilizer_records.date_applied', [$fertRangeStart, $fertRangeEnd])
            ->when($fertilizerNameFilter !== 'all', fn ($q) => $q->where('fertilizer_records.brand_name', $fertilizerNameFilter));

        $fertilizerRecords = (clone $fertilizerRecordsQuery)->orderBy('date_applied', 'desc')->get();

        $fertilizerTotalCost = (float) (clone $fertilizerRecordsQuery)->sum('cost');
        $fertilizerApplicationCount = $fertilizerRecords->count();

        // Breakdown by land — total cost and application count per land,
        // for context alongside the filtered total.
        $fertilizerByLand = (clone $fertilizerRecordsQuery)
            ->join('lands', 'lands.id', '=', 'fertilizer_records.land_id')
            ->selectRaw('lands.name as land_name, SUM(fertilizer_records.cost) as total_cost, COUNT(*) as applications')
            ->groupBy('lands.name')
            ->get();

        [$fertilizerChartLabels, $fertilizerChartValues] = $this->bucketedFertilizerSeries($userId, $fertRangeStart, $fertRangeEnd, $fertBucketUnit, $fertilizerNameFilter);

        return view('reports.index', compact(
            'totalIncome',
            'totalExpense',
            'netProfit',
            'reportMinDate',
            'reportMaxDate',
            'months',
            'monthlyIncome',
            'monthlyExpense',
            'expenseBreakdown',
            'incomeByCrop',
            'startDate',
            'endDate',
            'profitPeriodType',
            'profitSelectedYear',
            'profitYearOptions',
            'profitOverview',
            'profitComparisonLabels',
            'profitComparisonIncome',
            'profitComparisonExpense',
            'profitComparisonProfit',
            'profitCompareEndYear',
            'profitComparePrevEnd',
            'profitCompareNextEnd',
            'profitCompareHasNext',
            'expensePeriodType',
            'expenseTypeFilter',
            'expenseAnchorDate',
            'expenseMonthInput',
            'expenseSeasonYear',
            'expenseSeasonYearOptions',
            'expenseCalendarYear',
            'expenseCalendarYearOptions',
            'expenseRangeStartInput',
            'expenseRangeEndInput',
            'expPeriodLabel',
            'expenseFilteredTotal',
            'expenseChartLabels',
            'expenseChartValues',
            'expenseRangeBreakdown',
            'expenseComparisonLabels',
            'expenseComparisonValues',
            'incomePeriodType',
            'allCropTypes',
            'allLands',
            'incomeCropFilter',
            'incomeLandFilter',
            'incomeMonthInput',
            'incomeSeasonYear',
            'incomeSeasonYearOptions',
            'incomeCalendarYear',
            'incomeCalendarYearOptions',
            'incomeRangeStartInput',
            'incomeRangeEndInput',
            'incPeriodLabel',
            'incomeFilteredTotal',
            'incomeChartLabels',
            'incomeChartValues',
            'incomeByCropBreakdown',
            'incomeByLandBreakdown',
            'incomeComparisonLabels',
            'incomeComparisonValues',
            'fertilizerPeriodType',
            'allFertilizerNames',
            'fertilizerNameFilter',
            'fertilizerMonthInput',
            'fertilizerSeasonYear',
            'fertilizerSeasonYearOptions',
            'fertilizerCalendarYear',
            'fertilizerCalendarYearOptions',
            'fertilizerRangeStartInput',
            'fertilizerRangeEndInput',
            'fertPeriodLabel',
            'fertilizerRecords',
            'fertilizerTotalCost',
            'fertilizerApplicationCount',
            'fertilizerByLand',
            'fertilizerChartLabels',
            'fertilizerChartValues'
        ));
    }

    /**
     * Total income over a date range, optionally filtered to one crop
     * type and/or one land. Pass 'all' to skip a filter.
     */
    private function sumIncomeForFilter(int $userId, string $start, string $end, string $cropFilter, string|int $landFilter): float
    {
        return (float) Sale::where('user_id', $userId)
            ->whereBetween('date', [$start, $end])
            ->when($cropFilter !== 'all', fn ($q) => $q->where('crop_type', $cropFilter))
            ->when($landFilter !== 'all', fn ($q) => $q->where('land_id', $landFilter))
            ->sum('total_income');
    }

    /**
     * Build a labelled chart series of income totals (filtered by crop
     * and/or land) bucketed by week or month across the given date range.
     */
    private function bucketedIncomeSeries(int $userId, string $start, string $end, string $unit, string $cropFilter, string|int $landFilter): array
    {
        $labels = [];
        $values = [];
        $rangeStart = Carbon::parse($start);
        $rangeEnd = Carbon::parse($end);

        if ($unit === 'week') {
            $cursor = $rangeStart->copy()->startOfWeek();
            while ($cursor <= $rangeEnd) {
                $weekStart = $cursor->copy();
                $weekEnd = $cursor->copy()->endOfWeek();
                $clippedStart = $weekStart->lt($rangeStart) ? $rangeStart->copy() : $weekStart;
                $clippedEnd = $weekEnd->gt($rangeEnd) ? $rangeEnd->copy() : $weekEnd;

                $labels[] = $clippedStart->format('d M') . ' - ' . $clippedEnd->format('d M');
                $values[] = $this->sumIncomeForFilter($userId, $clippedStart->format('Y-m-d'), $clippedEnd->format('Y-m-d'), $cropFilter, $landFilter);
                $cursor->addWeek();
            }
        } else { // month
            $cursor = $rangeStart->copy()->startOfMonth();
            $endMonth = $rangeEnd->copy()->startOfMonth();
            while ($cursor <= $endMonth) {
                $monthStart = $cursor->copy()->startOfMonth();
                $monthEnd = $cursor->copy()->endOfMonth();
                $clippedStart = $monthStart->lt($rangeStart) ? $rangeStart->copy() : $monthStart;
                $clippedEnd = $monthEnd->gt($rangeEnd) ? $rangeEnd->copy() : $monthEnd;

                $labels[] = $cursor->format('M Y');
                $values[] = $this->sumIncomeForFilter($userId, $clippedStart->format('Y-m-d'), $clippedEnd->format('Y-m-d'), $cropFilter, $landFilter);
                $cursor->addMonth();
            }
        }

        return [$labels, $values];
    }

    /**
     * Total expense of a given type over a date range. Type is one of
     * 'labour', 'fertilizer', 'other', or 'all' for the combined total.
     */
    private function sumExpenseForType(int $userId, string $start, string $end, string $type): float
    {
        return match ($type) {
            'labour' => (float) LabourExpense::where('user_id', $userId)
                ->whereBetween('date', [$start, $end])
                ->sum('total_amount'),
            'fertilizer' => (float) FertilizerRecord::where('user_id', $userId)
                ->whereBetween('date_applied', [$start, $end])
                ->sum('cost'),
            'other' => (float) OtherExpense::where('user_id', $userId)
                ->whereBetween('date', [$start, $end])
                ->sum('amount'),
            default => (float) (
                LabourExpense::where('user_id', $userId)->whereBetween('date', [$start, $end])->sum('total_amount')
                + FertilizerRecord::where('user_id', $userId)->whereBetween('date_applied', [$start, $end])->sum('cost')
                + OtherExpense::where('user_id', $userId)->whereBetween('date', [$start, $end])->sum('amount')
            ),
        };
    }

    /**
     * Build a labelled chart series of expense totals (filtered by type)
     * bucketed by day, week, or month across the given date range.
     */
    private function bucketedExpenseSeries(int $userId, string $start, string $end, string $unit, string $type): array
    {
        $labels = [];
        $values = [];
        $rangeStart = Carbon::parse($start);
        $rangeEnd = Carbon::parse($end);

        if ($unit === 'day') {
            $cursor = $rangeStart->copy();
            while ($cursor <= $rangeEnd) {
                $dayStr = $cursor->format('Y-m-d');
                $labels[] = $cursor->format('D d M');
                $values[] = $this->sumExpenseForType($userId, $dayStr, $dayStr, $type);
                $cursor->addDay();
            }
        } elseif ($unit === 'week') {
            $cursor = $rangeStart->copy()->startOfWeek();
            while ($cursor <= $rangeEnd) {
                $weekStart = $cursor->copy();
                $weekEnd = $cursor->copy()->endOfWeek();
                $clippedStart = $weekStart->lt($rangeStart) ? $rangeStart->copy() : $weekStart;
                $clippedEnd = $weekEnd->gt($rangeEnd) ? $rangeEnd->copy() : $weekEnd;

                $labels[] = $clippedStart->format('d M') . ' - ' . $clippedEnd->format('d M');
                $values[] = $this->sumExpenseForType($userId, $clippedStart->format('Y-m-d'), $clippedEnd->format('Y-m-d'), $type);
                $cursor->addWeek();
            }
        } else { // month
            $cursor = $rangeStart->copy()->startOfMonth();
            $endMonth = $rangeEnd->copy()->startOfMonth();
            while ($cursor <= $endMonth) {
                $monthStart = $cursor->copy()->startOfMonth();
                $monthEnd = $cursor->copy()->endOfMonth();
                $clippedStart = $monthStart->lt($rangeStart) ? $rangeStart->copy() : $monthStart;
                $clippedEnd = $monthEnd->gt($rangeEnd) ? $rangeEnd->copy() : $monthEnd;

                $labels[] = $cursor->format('M Y');
                $values[] = $this->sumExpenseForType($userId, $clippedStart->format('Y-m-d'), $clippedEnd->format('Y-m-d'), $type);
                $cursor->addMonth();
            }
        }

        return [$labels, $values];
    }

    /**
     * Build a labelled chart series of fertilizer/pesticide cost totals
     * (optionally filtered to one brand name) bucketed by week or month
     * across the given date range.
     */
    private function bucketedFertilizerSeries(int $userId, string $start, string $end, string $unit, string $nameFilter): array
    {
        $labels = [];
        $values = [];
        $rangeStart = Carbon::parse($start);
        $rangeEnd = Carbon::parse($end);

        $sumFor = function (string $bucketStart, string $bucketEnd) use ($userId, $nameFilter) {
            return (float) FertilizerRecord::where('user_id', $userId)
                ->whereBetween('date_applied', [$bucketStart, $bucketEnd])
                ->when($nameFilter !== 'all', fn ($q) => $q->where('brand_name', $nameFilter))
                ->sum('cost');
        };

        if ($unit === 'week') {
            $cursor = $rangeStart->copy()->startOfWeek();
            while ($cursor <= $rangeEnd) {
                $weekStart = $cursor->copy();
                $weekEnd = $cursor->copy()->endOfWeek();
                $clippedStart = $weekStart->lt($rangeStart) ? $rangeStart->copy() : $weekStart;
                $clippedEnd = $weekEnd->gt($rangeEnd) ? $rangeEnd->copy() : $weekEnd;

                $labels[] = $clippedStart->format('d M') . ' - ' . $clippedEnd->format('d M');
                $values[] = $sumFor($clippedStart->format('Y-m-d'), $clippedEnd->format('Y-m-d'));
                $cursor->addWeek();
            }
        } else { // month
            $cursor = $rangeStart->copy()->startOfMonth();
            $endMonth = $rangeEnd->copy()->startOfMonth();
            while ($cursor <= $endMonth) {
                $monthStart = $cursor->copy()->startOfMonth();
                $monthEnd = $cursor->copy()->endOfMonth();
                $clippedStart = $monthStart->lt($rangeStart) ? $rangeStart->copy() : $monthStart;
                $clippedEnd = $monthEnd->gt($rangeEnd) ? $rangeEnd->copy() : $monthEnd;

                $labels[] = $cursor->format('M Y');
                $values[] = $sumFor($clippedStart->format('Y-m-d'), $clippedEnd->format('Y-m-d'));
                $cursor->addMonth();
            }
        }

        return [$labels, $values];
    }

    /**
     * Total income, expense, and profit for an arbitrary date range.
     */
    private function computeProfitForRange(int $userId, string $start, string $end): array
    {
        $income = Sale::where('user_id', $userId)
            ->whereBetween('date', [$start, $end])
            ->sum('total_income');

        $labour = LabourExpense::where('user_id', $userId)
            ->whereBetween('date', [$start, $end])
            ->sum('total_amount');

        $fertilizer = FertilizerRecord::where('user_id', $userId)
            ->whereBetween('date_applied', [$start, $end])
            ->sum('cost');

        $other = OtherExpense::where('user_id', $userId)
            ->whereBetween('date', [$start, $end])
            ->sum('amount');

        $expense = $labour + $fertilizer + $other;

        return [
            'income' => (float) $income,
            'expense' => (float) $expense,
            'profit' => (float) ($income - $expense),
        ];
    }

    /**
     * Season start/end dates for a season that starts in the given year
     * (e.g. year=2025, seasonStartMonth=6 → 2025-06-01 to 2026-05-31).
     */
    private function getSeasonRangeForYear(int $year, int $seasonStartMonth): array
    {
        $seasonStart = Carbon::create($year, $seasonStartMonth, 1)->startOfDay();
        $seasonEnd = $seasonStart->copy()->addYear()->subDay()->endOfDay();

        return [$seasonStart->format('Y-m-d'), $seasonEnd->format('Y-m-d')];
    }

    /**
     * Jan 1 – Dec 31 of the given calendar year.
     */
    private function getCalendarYearRange(int $year): array
    {
        return [
            Carbon::create($year, 1, 1)->startOfDay()->format('Y-m-d'),
            Carbon::create($year, 12, 31)->endOfDay()->format('Y-m-d'),
        ];
    }

    /**
     * Calculate the current season's start/end dates based on the
     * user's configured season start month. When $yearOnly is true,
     * returns just the season's start year instead of the date range.
     */
    private function getCurrentSeasonRange(int $seasonStartMonth, bool $yearOnly = false)
    {
        $today = Carbon::now();

        if ($today->month >= $seasonStartMonth) {
            $startYear = $today->year;
        } else {
            $startYear = $today->year - 1;
        }

        if ($yearOnly) {
            return $startYear;
        }

        $seasonStart = Carbon::create($startYear, $seasonStartMonth, 1)->startOfDay();
        $seasonEnd = $seasonStart->copy()->addYear()->subDay()->endOfDay();

        return [$seasonStart->format('Y-m-d'), $seasonEnd->format('Y-m-d')];
    }
}
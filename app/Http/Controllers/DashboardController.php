<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\LabourExpense;
use App\Models\FertilizerRecord;
use App\Models\OtherExpense;
use App\Models\CropStock;
use App\Models\FarmSetting;
use App\Models\Land;
use App\Services\WeatherService;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $userId = auth()->id();

        // Get the user's season configuration (default to January if not set)
        $settings = FarmSetting::firstOrCreate(
            ['user_id' => $userId],
            ['season_start_month' => 1, 'default_labour_day_rate' => 0]
        );

        [$seasonStart, $seasonEnd, $seasonLabel] = $this->getCurrentSeasonRange($settings->season_start_month);

        // Total Income from Sales (current season only)
        $totalIncome = Sale::where('user_id', $userId)
            ->whereBetween('date', [$seasonStart, $seasonEnd])
            ->sum('total_income');

        // Total Expenses from all sources (current season only)
        $labourTotal = LabourExpense::where('user_id', $userId)
            ->whereBetween('date', [$seasonStart, $seasonEnd])
            ->sum('total_amount');
        $fertilizerTotal = FertilizerRecord::where('user_id', $userId)
            ->whereBetween('date_applied', [$seasonStart, $seasonEnd])
            ->sum('cost');
        $otherTotal = OtherExpense::where('user_id', $userId)
            ->whereBetween('date', [$seasonStart, $seasonEnd])
            ->sum('amount');

        $totalExpense = $labourTotal + $fertilizerTotal + $otherTotal;

        // Net Profit
        $netProfit = $totalIncome - $totalExpense;

        // Recent Activities (last 5 from each source, merged and sorted by date)
        $recentSales = Sale::where('user_id', $userId)
            ->latest('date')
            ->take(5)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'Sale',
                    'description' => 'Sold ' . $item->weight_kg . 'kg ' . ucfirst($item->crop_type),
                    'date' => $item->date,
                    'icon' => 'fa-hand-holding-usd',
                    'color' => 'success',
                ];
            });

        $recentLabour = LabourExpense::where('user_id', $userId)
            ->latest('date')
            ->take(5)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'Labour',
                    'description' => 'Labour expense: ₹' . number_format($item->total_amount, 2),
                    'date' => $item->date,
                    'icon' => 'fa-users',
                    'color' => 'warning',
                ];
            });

        $recentFertilizer = FertilizerRecord::where('user_id', $userId)
            ->latest('date_applied')
            ->take(5)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'Fertilizer',
                    'description' => $item->brand_name . ' applied',
                    'date' => $item->date_applied,
                    'icon' => 'fa-flask',
                    'color' => 'info',
                ];
            });

        $recentOtherExpenses = OtherExpense::where('user_id', $userId)
            ->latest('date')
            ->take(5)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'Other Expense',
                    'description' => ucfirst($item->type) . ': ₹' . number_format($item->amount, 2),
                    'date' => $item->date,
                    'icon' => 'fa-receipt',
                    'color' => 'danger',
                ];
            });

        $recentCropStock = CropStock::where('user_id', $userId)
            ->whereNull('sale_id') // auto-generated rows are already represented by their Sale entry
            ->latest('date')
            ->take(5)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'Crop Stock',
                    'description' => 'Stock added: ' . $item->green_kg . 'kg green / ' . $item->processed_kg . 'kg processed ' . ucfirst($item->crop_type),
                    'date' => $item->date,
                    'icon' => 'fa-warehouse',
                    'color' => 'secondary',
                ];
            });

        $recentLands = Land::where('user_id', $userId)
            ->latest('created_at')
            ->take(5)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'Land',
                    'description' => 'New land added: ' . $item->name,
                    'date' => $item->created_at,
                    'icon' => 'fa-map-marked-alt',
                    'color' => 'primary',
                ];
            });

        $recentActivities = $recentSales
            ->concat($recentLabour)
            ->concat($recentFertilizer)
            ->concat($recentOtherExpenses)
            ->concat($recentCropStock)
            ->concat($recentLands)
            ->sortByDesc('date')
            ->take(5);

        // Fertilizer/Pesticide reminder: any application recorded on this
        // exact calendar date last year, so the user is reminded it may
        // be due again around now.
        $fertilizerReminders = FertilizerRecord::with('land')
            ->where('user_id', $userId)
            ->whereDate('date_applied', Carbon::now()->subYear()->format('Y-m-d'))
            ->get();

        // Lands are shown even without a location set (so the user knows to
        // add one), just without a weather reading.
        $landsWeather = Land::where('user_id', $userId)
            ->oldest('created_at')
            ->get()
            ->map(function ($land) {
                $weather = null;

                if ($land->location) {
                    $weather = app(WeatherService::class)->getCurrentWeatherForLocation($land->location);
                }

                return [
                    'land' => $land,
                    'weather' => $weather,
                ];
            });

        return view('dashboard', compact(
            'totalIncome',
            'totalExpense',
            'netProfit',
            'recentActivities',
            'seasonLabel',
            'landsWeather',
            'fertilizerReminders'
        ));
    }

    /**
     * Calculate the current season's start/end dates and a display label,
     * based on the user's configured season start month.
     * E.g. if season_start_month = 6 (June) and today is in 2026,
     * the season runs June 2025 - May 2026 (if today is before June 2026)
     * or June 2026 - May 2027 (if today is on/after June 2026).
     */
    private function getCurrentSeasonRange(int $seasonStartMonth): array
    {
        $today = Carbon::now();

        if ($today->month >= $seasonStartMonth) {
            $startYear = $today->year;
        } else {
            $startYear = $today->year - 1;
        }

        $seasonStart = Carbon::create($startYear, $seasonStartMonth, 1)->startOfDay();
        $seasonEnd = $seasonStart->copy()->addYear()->subDay()->endOfDay();

        $seasonLabel = $seasonStart->format('M \'y') . ' - ' . $seasonEnd->format('M \'y');

        return [$seasonStart->format('Y-m-d'), $seasonEnd->format('Y-m-d'), $seasonLabel];
    }
}
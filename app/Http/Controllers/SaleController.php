<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\CropStock;
use App\Models\Land;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $sales = Sale::where('user_id', auth()->id())
            ->orderBy('date', 'desc')
            ->get();

        return view('sales.index', compact('sales'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $lands = Land::where('user_id', auth()->id())->orderBy('name')->get();

        $crops = CropStock::where('user_id', auth()->id())
            ->select('crop_type')
            ->distinct()
            ->orderBy('crop_type')
            ->pluck('crop_type');

        // Map each crop to every land it has ever been recorded against in
        // Crop Stock, so the sale form can restrict the Land dropdown to
        // only the lands where that crop actually exists.
        $cropLands = CropStock::where('user_id', auth()->id())
            ->whereNotNull('land_id')
            ->select('crop_type', 'land_id')
            ->distinct()
            ->get()
            ->groupBy('crop_type')
            ->map(fn ($rows) => $rows->pluck('land_id')->unique()->values());

        // Map each crop+land combo to its current available processed
        // stock (kg), so the sale form can warn/block if someone tries to
        // sell more than what's actually on record.
        $cropLandStock = CropStock::where('user_id', auth()->id())
            ->whereNotNull('land_id')
            ->selectRaw('crop_type, land_id, SUM(processed_kg) as available')
            ->groupBy('crop_type', 'land_id')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->crop_type . '|' . $row->land_id => round($row->available, 2)]);

        // Map each crop+land combo to the earliest date it was actually
        // recorded as harvested stock (excluding sale-deduction rows,
        // which are dated to the sale, not the harvest) — so the sale
        // form can't let a crop be sold before it existed on that land.
        $cropLandMinDate = CropStock::where('user_id', auth()->id())
            ->whereNotNull('land_id')
            ->whereNull('sale_id')
            ->selectRaw('crop_type, land_id, MIN(date) as min_date')
            ->groupBy('crop_type', 'land_id')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->crop_type . '|' . $row->land_id => $row->min_date]);

        return view('sales.create', compact('lands', 'crops', 'cropLands', 'cropLandStock', 'cropLandMinDate'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'crop_type' => 'required|string|max:255',
            'land_id' => 'required|exists:lands,id',
            'buyer_name' => 'required|string|max:255',
            'price_per_kg' => 'required|numeric|min:0',
            'weight_kg' => 'required|numeric|min:0',
            'date' => 'required|date',
            'deduct_stock' => 'nullable|boolean',
        ]);

        // Guard against a crop/land pairing that doesn't actually exist in
        // Crop Stock (the UI already filters the Land dropdown to matching
        // lands, but that can be bypassed, so enforce it here too).
        $cropExistsOnLand = CropStock::where('user_id', auth()->id())
            ->where('crop_type', $validated['crop_type'])
            ->where('land_id', $validated['land_id'])
            ->exists();

        if (! $cropExistsOnLand) {
            return back()
                ->withErrors(['land_id' => "{$validated['crop_type']} has no recorded stock on the selected land."])
                ->withInput();
        }

        // The sale date must fall within the selected land's plantation
        // year and today — not before the land existed, not in the future.
        $land = Land::where('user_id', auth()->id())->findOrFail($validated['land_id']);

        if ($land->plantation_year) {
            $minDate = $land->plantation_year . '-01-01';
            if ($validated['date'] < $minDate) {
                return back()
                    ->withErrors(['date' => "The date cannot be before {$land->name}'s plantation year ({$land->plantation_year})."])
                    ->withInput();
            }
        }

        if ($validated['date'] > now()->format('Y-m-d')) {
            return back()->withErrors(['date' => 'The date cannot be in the future.'])->withInput();
        }

        // The sale date also can't be before this crop's earliest actual
        // harvest entry on this land (as opposed to the land's plantation
        // year, which only bounds how old the land itself is).
        $cropMinDate = CropStock::where('user_id', auth()->id())
            ->where('crop_type', $validated['crop_type'])
            ->where('land_id', $validated['land_id'])
            ->whereNull('sale_id')
            ->min('date');

        if ($cropMinDate && $validated['date'] < $cropMinDate) {
            return back()
                ->withErrors(['date' => "{$validated['crop_type']} wasn't recorded on {$land->name} until " . \Carbon\Carbon::parse($cropMinDate)->format('d M Y') . ". Choose a later date."])
                ->withInput();
        }

        $deductStock = $request->boolean('deduct_stock', false);

        if ($deductStock) {
            $availableStock = CropStock::where('user_id', auth()->id())
                ->where('crop_type', $validated['crop_type'])
                ->where('land_id', $validated['land_id'])
                ->sum('processed_kg');

            if ($validated['weight_kg'] > $availableStock) {
                return back()
                    ->withErrors(['weight_kg' => "Only " . round($availableStock, 2) . "kg of {$validated['crop_type']} is available on this land. Reduce the weight or uncheck \"Deduct from Current Stock\"."])
                    ->withInput();
            }
        }

        $validated['user_id'] = auth()->id();
        $validated['total_income'] = $validated['price_per_kg'] * $validated['weight_kg'];

        DB::transaction(function () use ($validated, $deductStock) {
            $sale = Sale::create([
                'user_id' => $validated['user_id'],
                'land_id' => $validated['land_id'],
                'crop_type' => $validated['crop_type'],
                'buyer_name' => $validated['buyer_name'],
                'price_per_kg' => $validated['price_per_kg'],
                'weight_kg' => $validated['weight_kg'],
                'total_income' => $validated['total_income'],
                'date' => $validated['date'],
            ]);

            if ($deductStock) {
                // Tagged with sale_id so this auto-generated entry is
                // recognized as system-generated and can't drift out of
                // sync with the sale that created it (see CropStockController).
                CropStock::create([
                    'user_id' => $validated['user_id'],
                    'land_id' => $validated['land_id'],
                    'sale_id' => $sale->id,
                    'crop_type' => $validated['crop_type'],
                    'green_kg' => 0,
                    'processed_kg' => -$validated['weight_kg'],
                    'date' => $validated['date'],
                ]);
            }
        });

        return redirect()->route('sales.index')->with('success', 'Sale recorded successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Sale $sale)
    {
        $this->authorizeSale($sale);

        $lands = Land::where('user_id', auth()->id())->orderBy('name')->get();

        $crops = CropStock::where('user_id', auth()->id())
            ->select('crop_type')
            ->distinct()
            ->orderBy('crop_type')
            ->pluck('crop_type');

        // Make sure the sale's current crop is selectable even if it no
        // longer has any recorded stock (e.g. stock was later deleted).
        if (! $crops->contains($sale->crop_type)) {
            $crops = $crops->push($sale->crop_type)->unique()->sort()->values();
        }

        $cropLands = CropStock::where('user_id', auth()->id())
            ->whereNotNull('land_id')
            ->select('crop_type', 'land_id')
            ->distinct()
            ->get()
            ->groupBy('crop_type')
            ->map(fn ($rows) => $rows->pluck('land_id')->unique()->values());

        // Available stock per crop+land, excluding this sale's own
        // deduction row so editing the sale doesn't count it against itself.
        $cropLandStock = CropStock::where('user_id', auth()->id())
            ->whereNotNull('land_id')
            ->where(function ($query) use ($sale) {
                $query->whereNull('sale_id')->orWhere('sale_id', '!=', $sale->id);
            })
            ->selectRaw('crop_type, land_id, SUM(processed_kg) as available')
            ->groupBy('crop_type', 'land_id')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->crop_type . '|' . $row->land_id => round($row->available, 2)]);

        $deductsStock = $sale->stockDeduction()->exists();

        // Map each crop+land combo to the earliest date it was actually
        // recorded as harvested stock (excluding sale-deduction rows,
        // which are dated to the sale, not the harvest) — so the sale
        // date can't be set before that crop existed on that land.
        $cropLandMinDate = CropStock::where('user_id', auth()->id())
            ->whereNotNull('land_id')
            ->whereNull('sale_id')
            ->selectRaw('crop_type, land_id, MIN(date) as min_date')
            ->groupBy('crop_type', 'land_id')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->crop_type . '|' . $row->land_id => $row->min_date]);

        return view('sales.edit', compact('sale', 'lands', 'crops', 'cropLands', 'cropLandStock', 'deductsStock', 'cropLandMinDate'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Sale $sale)
    {
        $this->authorizeSale($sale);

        $validated = $request->validate([
            'crop_type' => 'required|string|max:255',
            'land_id' => 'required|exists:lands,id',
            'buyer_name' => 'required|string|max:255',
            'price_per_kg' => 'required|numeric|min:0',
            'weight_kg' => 'required|numeric|min:0',
            'date' => 'required|date',
            'deduct_stock' => 'nullable|boolean',
        ]);

        $cropExistsOnLand = CropStock::where('user_id', auth()->id())
            ->where('crop_type', $validated['crop_type'])
            ->where('land_id', $validated['land_id'])
            ->exists();

        if (! $cropExistsOnLand) {
            return back()
                ->withErrors(['land_id' => "{$validated['crop_type']} has no recorded stock on the selected land."])
                ->withInput();
        }

        $land = Land::where('user_id', auth()->id())->findOrFail($validated['land_id']);

        if ($land->plantation_year) {
            $minDate = $land->plantation_year . '-01-01';
            if ($validated['date'] < $minDate) {
                return back()
                    ->withErrors(['date' => "The date cannot be before {$land->name}'s plantation year ({$land->plantation_year})."])
                    ->withInput();
            }
        }

        if ($validated['date'] > now()->format('Y-m-d')) {
            return back()->withErrors(['date' => 'The date cannot be in the future.'])->withInput();
        }

        // The sale date also can't be before this crop's earliest actual
        // harvest entry on this land (as opposed to the land's plantation
        // year, which only bounds how old the land itself is).
        $cropMinDate = CropStock::where('user_id', auth()->id())
            ->where('crop_type', $validated['crop_type'])
            ->where('land_id', $validated['land_id'])
            ->whereNull('sale_id')
            ->min('date');

        if ($cropMinDate && $validated['date'] < $cropMinDate) {
            return back()
                ->withErrors(['date' => "{$validated['crop_type']} wasn't recorded on {$land->name} until " . \Carbon\Carbon::parse($cropMinDate)->format('d M Y') . ". Choose a later date."])
                ->withInput();
        }

        $deductStock = $request->boolean('deduct_stock', true);

        if ($deductStock) {
            // Exclude this sale's own existing deduction row, since it's
            // about to be replaced with the updated weight, not stacked.
            $availableStock = CropStock::where('user_id', auth()->id())
                ->where('crop_type', $validated['crop_type'])
                ->where('land_id', $validated['land_id'])
                ->where(function ($query) use ($sale) {
                    $query->whereNull('sale_id')->orWhere('sale_id', '!=', $sale->id);
                })
                ->sum('processed_kg');

            if ($validated['weight_kg'] > $availableStock) {
                return back()
                    ->withErrors(['weight_kg' => "Only " . round($availableStock, 2) . "kg of {$validated['crop_type']} is available on this land. Reduce the weight or uncheck \"Deduct from Current Stock\"."])
                    ->withInput();
            }
        }

        $validated['total_income'] = $validated['price_per_kg'] * $validated['weight_kg'];

        DB::transaction(function () use ($sale, $validated, $deductStock) {
            $sale->update([
                'land_id' => $validated['land_id'],
                'crop_type' => $validated['crop_type'],
                'buyer_name' => $validated['buyer_name'],
                'price_per_kg' => $validated['price_per_kg'],
                'weight_kg' => $validated['weight_kg'],
                'total_income' => $validated['total_income'],
                'date' => $validated['date'],
            ]);

            $deduction = $sale->stockDeduction;

            if ($deductStock) {
                $attributes = [
                    'user_id' => $sale->user_id,
                    'land_id' => $validated['land_id'],
                    'crop_type' => $validated['crop_type'],
                    'green_kg' => 0,
                    'processed_kg' => -$validated['weight_kg'],
                    'date' => $validated['date'],
                ];

                if ($deduction) {
                    $deduction->update($attributes);
                } else {
                    CropStock::create($attributes + ['sale_id' => $sale->id]);
                }
            } elseif ($deduction) {
                // "Deduct from Current Stock" was unchecked on edit —
                // remove the previously auto-generated deduction row.
                $deduction->delete();
            }
        });

        return redirect()->route('sales.index')->with('success', 'Sale updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Sale $sale)
    {
        $this->authorizeSale($sale);

        $sale->delete();

        return redirect()->route('sales.index')->with('success', 'Sale record deleted successfully.');
    }

    /**
     * Make sure the logged-in user owns this sale record.
     */
    private function authorizeSale(Sale $sale): void
    {
        abort_if($sale->user_id !== auth()->id(), 403);
    }
}
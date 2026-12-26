<?php

namespace App\Http\Controllers;

use App\Models\Land;
use App\Models\FertilizerRecord;
use Illuminate\Http\Request;

class FertilizerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $fertilizers = FertilizerRecord::with('land')
            ->where('user_id', auth()->id())
            ->orderBy('date_applied', 'desc')
            ->get();

        return view('fertilizers.index', compact('fertilizers'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $lands = Land::where('user_id', auth()->id())->orderBy('name')->get();

        return view('fertilizers.create', compact('lands'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $minDate = $this->minDateForLand($request->input('land_id'));

        $validated = $request->validate([
            'land_id' => 'nullable|exists:lands,id',
            'brand_name' => 'required|string|max:255',
            'chemical_content' => 'required|string|max:255',
            'vendor_name' => 'required|string|max:255',
            'cost' => 'required|numeric|min:0',
            'dosage_amount' => 'required|numeric|min:0',
            'dosage_unit' => 'required|in:gms_per_cent,ml_per_litre',
            'date_applied' => 'required|date|after_or_equal:' . $minDate . '|before_or_equal:' . now()->toDateString(),
            'climate' => 'nullable|in:sunny,cloudy,slight_rainy,rainy',
            'observation' => 'nullable|string',
        ]);

        if (!empty($validated['land_id'])) {
            $land = Land::findOrFail($validated['land_id']);
            abort_if($land->user_id !== auth()->id(), 403);
        }

        $validated['user_id'] = auth()->id();

        FertilizerRecord::create($validated);

        return redirect()->route('fertilizers.index')->with('success', 'Fertilizer record added successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(FertilizerRecord $fertilizer)
    {
        $this->authorizeFertilizer($fertilizer);

        $lands = Land::where('user_id', auth()->id())->orderBy('name')->get();

        return view('fertilizers.edit', compact('fertilizer', 'lands'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, FertilizerRecord $fertilizer)
    {
        $this->authorizeFertilizer($fertilizer);

        $minDate = $this->minDateForLand($request->input('land_id'));

        $validated = $request->validate([
            'land_id' => 'nullable|exists:lands,id',
            'brand_name' => 'required|string|max:255',
            'chemical_content' => 'required|string|max:255',
            'vendor_name' => 'required|string|max:255',
            'cost' => 'required|numeric|min:0',
            'dosage_amount' => 'required|numeric|min:0',
            'dosage_unit' => 'required|in:gms_per_cent,ml_per_litre',
            'date_applied' => 'required|date|after_or_equal:' . $minDate . '|before_or_equal:' . now()->toDateString(),
            'climate' => 'nullable|in:sunny,cloudy,slight_rainy,rainy',
            'observation' => 'nullable|string',
        ]);

        if (!empty($validated['land_id'])) {
            $land = Land::findOrFail($validated['land_id']);
            abort_if($land->user_id !== auth()->id(), 403);
        }

        $fertilizer->update($validated);

        return redirect()->route('fertilizers.index')->with('success', 'Fertilizer record updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(FertilizerRecord $fertilizer)
    {
        $this->authorizeFertilizer($fertilizer);

        $fertilizer->delete();

        return redirect()->route('fertilizers.index')->with('success', 'Fertilizer record deleted successfully.');
    }

    /**
     * The earliest allowed date_applied. If a specific land is selected,
     * this is that land's plantation year. Otherwise it falls back to the
     * earliest plantation year across all of the user's lands.
     */
    private function minDateForLand(?string $landId): string
    {
        if ($landId) {
            $land = Land::where('user_id', auth()->id())->find($landId);
            if ($land && $land->plantation_year) {
                return $land->plantation_year . '-01-01';
            }
        }

        $minYear = Land::where('user_id', auth()->id())->whereNotNull('plantation_year')->min('plantation_year');

        return $minYear ? $minYear . '-01-01' : '2000-01-01';
    }

    /**
     * Make sure the logged-in user owns this fertilizer record.
     */
    private function authorizeFertilizer(FertilizerRecord $fertilizer): void
    {
        abort_if($fertilizer->user_id !== auth()->id(), 403);
    }
}
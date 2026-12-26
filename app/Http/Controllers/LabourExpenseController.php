<?php

namespace App\Http\Controllers;

use App\Models\Land;
use App\Models\Labourer;
use App\Models\LabourExpense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LabourExpenseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $labourExpenses = LabourExpense::with('lands')
            ->where('user_id', auth()->id())
            ->orderBy('date', 'desc')
            ->get();

        return view('labour.index', compact('labourExpenses'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $lands = Land::where('user_id', auth()->id())->orderBy('name')->get();
        $labourers = Labourer::where('user_id', auth()->id())->with('lands')->orderBy('name')->get();

        return view('labour.create', compact('lands', 'labourers'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'land_id' => 'required|array|min:1',
            'land_id.*' => 'exists:lands,id',
            'date' => 'required|date',
            'type' => 'required|in:daily_total,weekly_total,per_labourer',
            'notes' => 'nullable|string',
            'total_amount' => 'required_if:type,daily_total,weekly_total|nullable|numeric|min:0',
            'labourer_ids' => 'required_if:type,per_labourer|array',
            'labourer_ids.*' => 'nullable|required_if:type,per_labourer|exists:labourers,id',
            'labourer_amounts' => 'required_if:type,per_labourer|array',
            'labourer_amounts.*' => 'nullable|numeric|min:0',
        ]);

        $landIds = $validated['land_id'] ?? [];

        // Security check: make sure every selected land belongs to this user
        if (!empty($landIds)) {
            $ownedLands = Land::where('user_id', auth()->id())->whereIn('id', $landIds)->get();
            abort_if($ownedLands->count() !== count($landIds), 403);

            $latestPlantationYear = $ownedLands->pluck('plantation_year')->filter()->max();
            if ($latestPlantationYear) {
                $minDate = $latestPlantationYear . '-01-01';
                if ($validated['date'] < $minDate) {
                    return back()->withErrors(['date' => "The date cannot be before {$latestPlantationYear} for the selected land(s)."])->withInput();
                }
            }
        }

        DB::transaction(function () use ($validated, $request, $landIds) {
            if (in_array($validated['type'], ['daily_total', 'weekly_total'], true)) {
                $labourExpense = LabourExpense::create([
                    'user_id' => auth()->id(),
                    'land_id' => $landIds[0] ?? null,
                    'date' => $validated['date'],
                    'type' => $validated['type'],
                    'total_amount' => $validated['total_amount'],
                    'notes' => $validated['notes'] ?? null,
                ]);
            } else {
                // Per labourer: calculate total from the individual amounts
                $labourerIds = $request->input('labourer_ids', []);
                $labourerAmounts = $request->input('labourer_amounts', []);

                $total = 0;
                foreach ($labourerAmounts as $amount) {
                    $total += (float) $amount;
                }

                $labourExpense = LabourExpense::create([
                    'user_id' => auth()->id(),
                    'land_id' => $landIds[0] ?? null,
                    'date' => $validated['date'],
                    'type' => 'per_labourer',
                    'total_amount' => $total,
                    'notes' => $validated['notes'] ?? null,
                ]);

                foreach ($labourerIds as $index => $labourerId) {
                    // Security check: make sure this labourer belongs to this user
                    $labourer = Labourer::findOrFail($labourerId);
                    abort_if($labourer->user_id !== auth()->id(), 403);

                    $labourExpense->items()->create([
                        'labourer_id' => $labourerId,
                        'amount' => $labourerAmounts[$index] ?? 0,
                    ]);
                }
            }

            $labourExpense->lands()->sync($landIds);
        });

        return redirect()->route('labour.index')->with('success', 'Labour expense recorded successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(LabourExpense $labour)
    {
        $this->authorizeLabourExpense($labour);

        $labour->load('items.labourer', 'lands', 'labourer');

        $lands = Land::where('user_id', auth()->id())->orderBy('name')->get();
        $labourers = Labourer::where('user_id', auth()->id())->with('lands')->orderBy('name')->get();

        return view('labour.edit', ['labourExpense' => $labour, 'lands' => $lands, 'labourers' => $labourers]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, LabourExpense $labour)
    {
        $this->authorizeLabourExpense($labour);

        $validated = $request->validate([
            'land_id' => 'nullable|array',
            'land_id.*' => 'exists:lands,id',
            'date' => 'required|date',
            'type' => 'required|in:daily_total,weekly_total,per_labourer',
            'notes' => 'nullable|string',
            'total_amount' => 'required_if:type,daily_total,weekly_total|nullable|numeric|min:0',
            'labourer_ids' => 'required_if:type,per_labourer|array',
            'labourer_ids.*' => 'nullable|required_if:type,per_labourer|exists:labourers,id',
            'labourer_amounts' => 'required_if:type,per_labourer|array',
            'labourer_amounts.*' => 'nullable|numeric|min:0',
        ]);

        $landIds = $validated['land_id'] ?? [];

        // Security check: make sure every selected land belongs to this user
        if (!empty($landIds)) {
            $ownedLands = Land::where('user_id', auth()->id())->whereIn('id', $landIds)->get();
            abort_if($ownedLands->count() !== count($landIds), 403);

            $latestPlantationYear = $ownedLands->pluck('plantation_year')->filter()->max();
            if ($latestPlantationYear) {
                $minDate = $latestPlantationYear . '-01-01';
                if ($validated['date'] < $minDate) {
                    return back()->withErrors(['date' => "The date cannot be before {$latestPlantationYear} for the selected land(s)."])->withInput();
                }
            }
        }

        DB::transaction(function () use ($validated, $request, $landIds, $labour) {
            if (in_array($validated['type'], ['daily_total', 'weekly_total'], true)) {
                $labour->update([
                    'land_id' => $landIds[0] ?? null,
                    'date' => $validated['date'],
                    'type' => $validated['type'],
                    'total_amount' => $validated['total_amount'],
                    'notes' => $validated['notes'] ?? null,
                ]);

                // Switching away from "Per Labourer" — drop any old item breakdown.
                $labour->items()->delete();
            } else {
                // Per labourer: calculate total from the individual amounts
                $labourerIds = $request->input('labourer_ids', []);
                $labourerAmounts = $request->input('labourer_amounts', []);

                $total = 0;
                foreach ($labourerAmounts as $amount) {
                    $total += (float) $amount;
                }

                $labour->update([
                    'land_id' => $landIds[0] ?? null,
                    'labourer_id' => null,
                    'date' => $validated['date'],
                    'type' => 'per_labourer',
                    'total_amount' => $total,
                    'notes' => $validated['notes'] ?? null,
                ]);

                // Replace the old breakdown with the submitted one, rather than
                // trying to diff/match rows against what existed before.
                $labour->items()->delete();

                foreach ($labourerIds as $index => $labourerId) {
                    // Security check: make sure this labourer belongs to this user
                    $labourer = Labourer::findOrFail($labourerId);
                    abort_if($labourer->user_id !== auth()->id(), 403);

                    $labour->items()->create([
                        'labourer_id' => $labourerId,
                        'amount' => $labourerAmounts[$index] ?? 0,
                    ]);
                }
            }

            $labour->lands()->sync($landIds);
        });

        return redirect()->route('labour.index')->with('success', 'Labour expense updated successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(LabourExpense $labour)
    {
        $this->authorizeLabourExpense($labour);

        $labour->load('items.labourer', 'lands', 'labourer');

        return view('labour.show', ['labourExpense' => $labour]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(LabourExpense $labour)
    {
        $this->authorizeLabourExpense($labour);

        $labour->delete();

        return redirect()->route('labour.index')->with('success', 'Labour expense deleted successfully.');
    }

    /**
     * Make sure the logged-in user owns this labour expense record.
     */
    private function authorizeLabourExpense(LabourExpense $labourExpense): void
    {
        abort_if($labourExpense->user_id !== auth()->id(), 403);
    }
}
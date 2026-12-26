<?php

namespace App\Http\Controllers;

use App\Models\Land;
use App\Models\OtherExpense;
use Illuminate\Http\Request;

class OtherExpenseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $expenses = OtherExpense::with('land')
            ->where('user_id', auth()->id())
            ->orderBy('date', 'desc')
            ->get();

        return view('expenses.index', compact('expenses'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $lands = Land::where('user_id', auth()->id())->orderBy('name')->get();

        return view('expenses.create', compact('lands'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $minDate = $this->minDateForLand($request->input('land_id'));

        $validated = $request->validate([
            'land_id' => 'required|exists:lands,id',
            'type' => 'required|in:transportation,electricity,other',
            'amount' => 'required|numeric|min:0',
            'date' => 'required|date|after_or_equal:' . $minDate . '|before_or_equal:' . date('Y-m-d'),
            'notes' => 'nullable|string',
        ]);

        $land = Land::findOrFail($validated['land_id']);
        abort_if($land->user_id !== auth()->id(), 403);

        $validated['user_id'] = auth()->id();

        OtherExpense::create($validated);

        return redirect()->route('expenses.index')->with('success', 'Expense added successfully.');
    }

    /**
     * The earliest allowed date for an expense. If a specific land is selected,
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
     * Show the form for editing the specified resource.
     */
    public function edit(OtherExpense $expense)
    {
        $this->authorizeExpense($expense);

        $lands = Land::where('user_id', auth()->id())->orderBy('name')->get();

        return view('expenses.edit', compact('expense', 'lands'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, OtherExpense $expense)
    {
        $this->authorizeExpense($expense);

        $minDate = $this->minDateForLand($request->input('land_id'));

        $validated = $request->validate([
            'land_id' => 'required|exists:lands,id',
            'type' => 'required|in:transportation,electricity,other',
            'amount' => 'required|numeric|min:0',
            'date' => 'required|date|after_or_equal:' . $minDate . '|before_or_equal:' . date('Y-m-d'),
            'notes' => 'nullable|string',
        ]);

        $land = Land::findOrFail($validated['land_id']);
        abort_if($land->user_id !== auth()->id(), 403);

        $expense->update($validated);

        return redirect()->route('expenses.index')->with('success', 'Expense updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(OtherExpense $expense)
    {
        $this->authorizeExpense($expense);

        $expense->delete();

        return redirect()->route('expenses.index')->with('success', 'Expense deleted successfully.');
    }

    /**
     * Make sure the logged-in user owns this expense record.
     */
    private function authorizeExpense(OtherExpense $expense): void
    {
        abort_if($expense->user_id !== auth()->id(), 403);
    }
}
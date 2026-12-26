<?php

namespace App\Http\Controllers;

use App\Models\Land;
use Illuminate\Http\Request;

class LandController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $lands = Land::where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();

        return view('lands.index', compact('lands'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('lands.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'plantation_year' => 'required|digits:4|integer|min:1900|max:' . date('Y'),
        ]);

        $validated['user_id'] = auth()->id();

        Land::create($validated);

        return redirect()->route('lands.index')->with('success', 'Land added successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Land $land)
    {
        $this->authorizeLand($land);

        return view('lands.show', compact('land'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Land $land)
    {
        $this->authorizeLand($land);

        return view('lands.edit', compact('land'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Land $land)
    {
        $this->authorizeLand($land);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'plantation_year' => 'required|digits:4|integer|min:1900|max:' . date('Y'),
        ]);

        $land->update($validated);

        return redirect()->route('lands.index')->with('success', 'Land updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Land $land)
    {
        $this->authorizeLand($land);

        $land->delete();

        return redirect()->route('lands.index')->with('success', 'Land deleted successfully.');
    }

    /**
     * Make sure the logged-in user owns this land record.
     * This is a critical security check so one farmer cannot
     * view, edit, or delete another farmer's land.
     */
    private function authorizeLand(Land $land): void
    {
        abort_if($land->user_id !== auth()->id(), 403);
    }
}
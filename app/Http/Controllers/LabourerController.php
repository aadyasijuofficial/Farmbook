<?php

namespace App\Http\Controllers;

use App\Models\Labourer;
use App\Models\Land;
use Illuminate\Http\Request;

class LabourerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $labourers = Labourer::where('user_id', auth()->id())
            ->with('lands')
            ->orderBy('name')
            ->get();

        return view('labourers.index', compact('labourers'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $lands = Land::where('user_id', auth()->id())->orderBy('name')->get();

        return view('labourers.create', compact('lands'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'assignment_type' => 'nullable|in:single,multiple',
            'lands_single' => 'nullable|exists:lands,id',
            'lands_multi' => 'nullable|array',
            'lands_multi.*' => 'exists:lands,id',
        ]);

        $validator->after(function ($validator) use ($request) {
            $type = $request->input('assignment_type', 'single');

            if ($type === 'multiple') {
                $landIds = $request->input('lands_multi', []);
                if (count($landIds) < 2) {
                    $validator->errors()->add('lands_multi', 'Please select more than one land, or switch to Single Land.');
                }
            } else {
                if (empty($request->input('lands_single'))) {
                    $validator->errors()->add('lands_single', 'Please select a land.');
                }
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $type = $validated['assignment_type'] ?? 'single';
        $landIds = $type === 'multiple' ? ($validated['lands_multi'] ?? []) : [$validated['lands_single']];

        $labourer = Labourer::create([
            'user_id' => auth()->id(),
            'name' => $validated['name'],
            'default_rate' => 0,
        ]);
        $labourer->lands()->sync($landIds);

        return redirect()->route('labourers.index')->with('success', 'Labourer added successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Labourer $labourer)
    {
        $this->authorizeLabourer($labourer);

        $lands = Land::where('user_id', auth()->id())->orderBy('name')->get();

        return view('labourers.edit', compact('labourer', 'lands'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Labourer $labourer)
    {
        $this->authorizeLabourer($labourer);

        $validator = \Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'assignment_type' => 'nullable|in:single,multiple',
            'lands_single' => 'nullable|exists:lands,id',
            'lands_multi' => 'nullable|array',
            'lands_multi.*' => 'exists:lands,id',
        ]);

        $validator->after(function ($validator) use ($request) {
            $type = $request->input('assignment_type', 'single');

            if ($type === 'multiple') {
                $landIds = $request->input('lands_multi', []);
                if (count($landIds) < 2) {
                    $validator->errors()->add('lands_multi', 'Please select more than one land, or switch to Single Land.');
                }
            } else {
                if (empty($request->input('lands_single'))) {
                    $validator->errors()->add('lands_single', 'Please select a land.');
                }
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $type = $validated['assignment_type'] ?? 'single';
        $landIds = $type === 'multiple' ? ($validated['lands_multi'] ?? []) : [$validated['lands_single']];

        $labourer->update(['name' => $validated['name']]);
        $labourer->lands()->sync($landIds);

        return redirect()->route('labourers.index')->with('success', 'Labourer updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Labourer $labourer)
    {
        $this->authorizeLabourer($labourer);

        $labourer->delete();

        return redirect()->route('labourers.index')->with('success', 'Labourer removed successfully.');
    }

    /**
     * Make sure the logged-in user owns this labourer record.
     */
    private function authorizeLabourer(Labourer $labourer): void
    {
        abort_if($labourer->user_id !== auth()->id(), 403);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\FarmSetting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    /**
     * Display the settings page.
     */
    public function index()
    {
        $settings = FarmSetting::firstOrCreate(
            ['user_id' => auth()->id()],
            ['season_start_month' => 1, 'default_labour_day_rate' => 0]
        );

        return view('settings.index', compact('settings'));
    }

    /**
     * Update the settings.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'season_start_month' => 'required|integer|min:1|max:12',
            'default_labour_day_rate' => 'nullable|numeric|min:0',
        ]);

        $validated['default_labour_day_rate'] = $validated['default_labour_day_rate'] ?? 0;

        $settings = FarmSetting::firstOrCreate(['user_id' => auth()->id()]);
        $settings->update($validated);

        return redirect()->route('settings.index')->with('success', 'Settings updated successfully.');
    }
}
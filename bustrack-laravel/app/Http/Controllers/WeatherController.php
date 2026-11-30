<?php

namespace App\Http\Controllers;

use App\Support\CampusWeather;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WeatherController
{
    public function current(Request $request, CampusWeather $weather)
    {
        $user = $request->user();
        $campus = $user->university_id ? $user->tenant()->university() : null;
        $isDefault = ! isset($campus->weather_lat, $campus->weather_lng);

        return response()->json([
            'label' => $isDefault ? __('Amman (default)') : $campus->weather_location,
            'weather' => $isDefault ? $weather->fetch(31.9539, 35.9106) : $weather->fetch($campus->weather_lat, $campus->weather_lng),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function preview(Request $request, CampusWeather $weather)
    {
        $data = $request->validate($this->coordinateRules());

        return response()->json(['weather' => $weather->fetch($data['lat'], $data['lng'])]);
    }

    public function update(Request $request)
    {
        $data = $request->validate($this->coordinateRules() + ['name' => 'required|string|max:100']);
        DB::table('universities')->where('id', $request->user()->university_id)->update([
            'weather_lat' => $data['lat'], 'weather_lng' => $data['lng'],
            'weather_location' => $data['name'], 'updated_at' => now(),
        ]);

        return $request->is('api/v1/*') ? response()->noContent() : back()->with('status', __('Campus weather location saved.'));
    }

    private function coordinateRules(): array
    {
        return ['lat' => 'required|numeric|between:-90,90', 'lng' => 'required|numeric|between:-180,180'];
    }
}

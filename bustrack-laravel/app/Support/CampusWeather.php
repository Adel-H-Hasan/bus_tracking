<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class CampusWeather
{
    private const URL = 'https://api.open-meteo.com/v1/forecast';

    public function fetch(float $lat, float $lng): ?array
    {
        $lat = round($lat, 3);
        $lng = round($lng, 3);
        $key = 'campus-weather:v1:'.$lat.':'.$lng;
        $cached = Cache::get($key);
        if (is_array($cached) && $cached['fetched_at'] >= now()->subMinutes(15)->timestamp) {
            return $cached + ['stale' => false];
        }
        if (Cache::get($key.':backoff')) {
            return $cached ? $cached + ['stale' => true] : null;
        }

        try {
            $response = Http::acceptJson()->connectTimeout(2)->timeout(5)->get(self::URL, [
                'latitude' => $lat, 'longitude' => $lng, 'timezone' => 'auto', 'forecast_hours' => 7,
                'current' => 'temperature_2m,weather_code,wind_gusts_10m,precipitation',
                'hourly' => 'weather_code,wind_gusts_10m,precipitation,visibility',
            ]);
        } catch (ConnectionException) {
            $response = null;
        }

        $current = $response?->successful() ? $response->json('current') : null;
        if (! is_array($current) || ! is_numeric($current['weather_code'] ?? null) || ! is_numeric($current['temperature_2m'] ?? null)) {
            Cache::put($key.':backoff', true, now()->addMinutes(2));

            return $cached ? $cached + ['stale' => true] : null;
        }

        $alerts = [];
        $this->collect($alerts, $current, null);
        $hourly = $response->json('hourly', []);
        foreach (array_slice($hourly['time'] ?? [], 0, 7, true) as $i => $time) {
            if (! is_string($time) || $time <= ($current['time'] ?? '')) {
                continue;
            }
            $this->collect($alerts, [
                'weather_code' => $hourly['weather_code'][$i] ?? null,
                'wind_gusts_10m' => $hourly['wind_gusts_10m'][$i] ?? null,
                'precipitation' => $hourly['precipitation'][$i] ?? null,
                'visibility' => $hourly['visibility'][$i] ?? null,
            ], $time);
        }
        $result = [
            'temperature' => round((float) $current['temperature_2m']),
            'code' => (int) $current['weather_code'],
            'wind_gusts' => is_numeric($current['wind_gusts_10m'] ?? null) ? round((float) $current['wind_gusts_10m']) : null,
            'local_time' => $current['time'] ?? null,
            'alerts' => array_values($alerts),
            'fetched_at' => now()->timestamp,
        ];
        Cache::put($key, $result, now()->addHours(2));

        return $result + ['stale' => false];
    }

    private function collect(array &$alerts, array $sample, ?string $time): void
    {
        $code = (int) ($sample['weather_code'] ?? 0);
        $flags = [
            'thunder' => in_array($code, [95, 96, 99], true),
            'ice' => in_array($code, [56, 57, 66, 67, 71, 73, 75, 77, 85, 86], true),
            'rain' => in_array($code, [65, 82], true) || ($sample['precipitation'] ?? 0) >= 5,
            'wind' => ($sample['wind_gusts_10m'] ?? 0) >= 55,
            'fog' => in_array($code, [45, 48], true) || (is_numeric($sample['visibility'] ?? null) && $sample['visibility'] < 1000),
        ];
        foreach ($flags as $kind => $flag) {
            if ($flag && ! isset($alerts[$kind])) {
                $alerts[$kind] = ['kind' => $kind, 'time' => $time];
            }
        }
    }
}

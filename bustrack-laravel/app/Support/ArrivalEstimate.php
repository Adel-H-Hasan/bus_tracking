<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class ArrivalEstimate
{
    public function minutes(object $bus, array $target): ?int
    {
        if (! $bus->trip_id || $bus->lat === null || $bus->lng === null || ! $bus->located_at
            || Carbon::parse($bus->located_at)->isBefore(now()->subSeconds(45))) {
            return null;
        }
        $start = [(float) $bus->lat, (float) $bus->lng];
        $direct = $this->distance($start, $target);
        if ($direct <= 45) {
            return 0;
        }
        $stops = array_map(fn ($stop) => [(float) $stop['lat'], (float) $stop['lng']], $bus->stops);
        $remaining = $direct * 1.3;
        if (count($stops) >= 2) {
            [$startProgress, $startOffset] = $this->project($start, $stops);
            [$targetProgress, $targetOffset] = $this->project($target, $stops);
            if ($startOffset <= 250 && $targetOffset <= 250 && $targetProgress >= $startProgress) {
                $remaining = max($direct, $targetProgress - $startProgress + $startOffset + $targetOffset);
            }
        }
        $speed = (float) $bus->speed_kmh;
        $speed = $speed >= 4 && $speed <= 100 ? max(12, min(60, $speed)) : 28;

        return max(1, (int) ceil($remaining / ($speed * 1000 / 60)));
    }

    private function project(array $point, array $stops): array
    {
        $best = [0.0, INF];
        $before = 0.0;
        $scale = cos(deg2rad($point[0]));
        for ($i = 1; $i < count($stops); $i++) {
            [$a, $b] = [$stops[$i - 1], $stops[$i]];
            $dy = $b[0] - $a[0];
            $dx = ($b[1] - $a[1]) * $scale;
            $length = $dy * $dy + $dx * $dx;
            $ratio = $length ? max(0, min(1, (($point[0] - $a[0]) * $dy + ($point[1] - $a[1]) * $scale * $dx) / $length)) : 0;
            $segment = $this->distance($a, $b);
            $offset = $this->distance($point, [$a[0] + $dy * $ratio, $a[1] + ($b[1] - $a[1]) * $ratio]);
            if ($offset < $best[1]) {
                $best = [$before + $segment * $ratio, $offset];
            }
            $before += $segment;
        }

        return $best;
    }

    private function distance(array $a, array $b): float
    {
        $arc = sin(deg2rad($b[0] - $a[0]) / 2) ** 2
            + cos(deg2rad($a[0])) * cos(deg2rad($b[0])) * sin(deg2rad($b[1] - $a[1]) / 2) ** 2;

        return 12742000 * asin(sqrt(min(1, $arc)));
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CampusDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal()) {
            return;
        }

        $admin = User::where('email', 'admin@bustrack.test')->where('role', 'admin')->first();
        if (! $admin?->university_id) {
            return;
        }

        $tenant = $admin->tenant();
        DB::transaction(function () use ($tenant) {
            $tenant->lock();
            $primarySemester = $tenant->table('semesters')->where('name', 'Current demo semester')->first();
            if (! $primarySemester) {
                return;
            }

            DB::table('universities')->where('id', $tenant->id)->whereNull('weather_lat')->update([
                'weather_lat' => 32.01511, 'weather_lng' => 35.87371, 'weather_location' => 'Amman Campus',
            ]);
            $this->record($tenant, 'semesters', ['name' => 'Upcoming demo semester'], [
                'starts_on' => today()->addMonths(3)->addDay()->toDateString(),
                'ends_on' => today()->addMonths(6)->toDateString(),
                'price_fils' => 18000,
            ]);

            $remaining = max(0, $tenant->plan()->bus_limit - $tenant->table('buses')->count());
            for ($i = 2; $i <= 12; $i++) {
                $busName = sprintf('Campus Shuttle %02d', $i);
                $existing = $tenant->table('buses')->where('name', $busName)->first();
                if (! $existing && $remaining === 0) {
                    continue;
                }
                $driver = $this->person($tenant, 'driver', $i);
                $route = $this->record($tenant, 'bus_routes', ['name' => sprintf('Campus Route %02d', $i)], [
                    'stops' => json_encode($stops = $this->stops($i), JSON_THROW_ON_ERROR),
                ]);
                $busId = $existing?->id ?? $tenant->insert('buses', [
                    'name' => $busName, 'capacity' => 22 + ($i % 5) * 3,
                    'bus_route_id' => $route, 'driver_id' => $driver,
                ]);
                if (! $existing) {
                    $remaining--;
                }
                // Demo trips and schedule history are added only when this fixture bus is first created.
                if ($existing || ! $driver) {
                    continue;
                }
                for ($slot = 1; $slot <= 5; $slot++) {
                    $schedule = $tenant->insert('schedules', [
                        'bus_id' => $busId, 'label' => "Campus departure {$slot}",
                        'starts_at' => $slot <= 2 ? now()->subDays($slot) : now()->addHours($slot - 2),
                    ]);
                    if ($slot <= 2) {
                        $tenant->insert('trips', [
                            'driver_id' => $driver, 'bus_id' => $busId, 'schedule_id' => $schedule,
                            'started_at' => now()->subDays($slot)->addMinutes($i % 3 ? -2 : 6),
                            'ended_at' => now()->subDays($slot)->addMinutes(32),
                            'riders' => 7 + $i + $slot, 'fulfilled_waits' => $slot + ($i % 3),
                        ]);
                    }
                }
                if (in_array($i, [2, 3], true)) {
                    $tenant->insert('trips', [
                        'driver_id' => $driver, 'bus_id' => $busId, 'active_bus_id' => $busId,
                        'started_at' => now(), 'demo' => true, 'simulate_on_server' => true, 'riders' => $i === 2 ? 8 : 14,
                        'lat' => $stops[0]['lat'], 'lng' => $stops[0]['lng'], 'located_at' => now(),
                    ]);
                }
            }

            for ($i = 1; $i <= 16; $i++) {
                $student = $this->person($tenant, 'student', $i);
                if (! $student || $i > 11) {
                    continue;
                }
                $this->record($tenant, 'passes', ['student_id' => $student, 'semester_id' => $primarySemester->id], [
                    'qr_token' => Str::random(48), 'status' => 'active',
                ]);
                if ($i <= 6) {
                    $this->record($tenant, 'feedback', ['student_id' => $student, 'body' => $this->comments()[$i - 1]], [
                        'category' => $i % 2 ? 'suggestion' : 'delay', 'urgency' => 'normal', 'sentiment' => 'neutral',
                    ]);
                }
            }
        }, 3);
    }

    private function person(Tenant $tenant, string $role, int $number): ?int
    {
        $name = sprintf('%s %02d', $role === 'driver' ? 'Driver' : 'Campus Rider', $number);
        $email = sprintf('%s%02d@bustrack.test', $role === 'driver' ? 'driver' : 'rider', $number);
        $user = User::firstOrCreate(['email' => $email], [
            'name' => $name, 'password' => DatabaseSeeder::DEMO_PASSWORD, 'role' => $role,
            'university_id' => $tenant->id, 'phone' => $role === 'driver' ? '+1 202 555 '.sprintf('01%02d', $number) : null,
        ]);

        return $user->university_id === $tenant->id && $user->role === $role ? $user->id : null;
    }

    private function record(Tenant $tenant, string $table, array $keys, array $values): int
    {
        return $tenant->table($table)->where($keys)->value('id') ?? $tenant->insert($table, $keys + $values);
    }

    private function stops(int $number): array
    {
        $shift = ($number - 2) * .0017;

        return [
            ['name' => 'Campus North Gate', 'lat' => 32.017 + $shift, 'lng' => 35.883 - $shift],
            ['name' => 'Student Centre', 'lat' => 32.014 + $shift, 'lng' => 35.879 - $shift],
            ['name' => 'Library', 'lat' => 32.011 + $shift, 'lng' => 35.875 - $shift],
            ['name' => 'Main Campus', 'lat' => 32.009 + $shift, 'lng' => 35.871 - $shift],
        ];
    }

    private function comments(): array
    {
        return [
            'يرجى إضافة رحلة بعد محاضرات المساء.',
            'وصل الباص إلى البوابة متأخرًا عشر دقائق.',
            'Could the library stop have clearer signage?',
            'انتظرنا طويلًا عند بداية الرحلة الصباحية.',
            'A later departure would help students leaving the lab.',
            'لم يتزامن الانطلاق مع الوقت الموجود في الجدول.',
        ];
    }
}

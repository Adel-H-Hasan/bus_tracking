<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public const DEMO_PASSWORD = '12345678';

    public function run(): void
    {
        foreach ([
            ['Starter', 5, 500, 0, 35000],
            ['Growth', 20, 3000, 250, 105000],
            ['Campus', 100, 20000, 1000, 250000],
        ] as [$name, $buses, $students, $ai, $price]) {
            DB::table('plans')->insertOrIgnore(['name' => $name,
                'bus_limit' => $buses, 'student_limit' => $students, 'ai_limit' => $ai, 'monthly_fils' => $price,
            ]);
        }
        if (! app()->isLocal()) {
            return;
        }
        if (User::where('email', 'owner@bustrack.test')->exists()) {
            $this->call(CampusDemoSeeder::class);

            return;
        }
        $id = DB::table('universities')->insertGetId([
            'name' => 'Amman University Demo', 'plan_id' => DB::table('plans')->where('name', 'Growth')->value('id'),
            'status' => 'trial', 'renews_at' => now()->addDays(30), 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (['owner' => 'super_admin', 'admin' => 'admin', 'driver' => 'driver', 'student' => 'student'] as $name => $role) {
            $users[$name] = User::create([
                'name' => ucfirst($name), 'email' => $name.'@bustrack.test', 'password' => self::DEMO_PASSWORD,
                'role' => $role, 'university_id' => $role === 'super_admin' ? null : $id,
            ]);
        }
        $tenant = new Tenant($id);
        $route = $tenant->insert('bus_routes', ['name' => 'North Campus Loop', 'stops' => json_encode([
            ['name' => 'North Gate', 'lat' => 32.0162, 'lng' => 35.8799],
            ['name' => 'Library', 'lat' => 32.0128, 'lng' => 35.8731],
            ['name' => 'Main Campus', 'lat' => 32.0095, 'lng' => 35.8714],
        ])]);
        $bus = $tenant->insert('buses', ['name' => 'North Loop 01', 'capacity' => 24, 'bus_route_id' => $route, 'driver_id' => $users['driver']->id]);
        $tenant->insert('schedules', ['bus_id' => $bus, 'label' => 'Morning campus shuttle', 'starts_at' => now()->addHour()]);
        $tenant->insert('semesters', ['name' => 'Current demo semester', 'starts_on' => today()->subDays(5)->toDateString(), 'ends_on' => today()->addMonths(3)->toDateString(), 'price_fils' => 15000]);
        $this->call(CampusDemoSeeder::class);
    }
}

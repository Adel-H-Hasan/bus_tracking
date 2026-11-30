<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\ValidationException;

class Fleet
{
    public const TABLES = [
        'buses' => 'buses',
        'routes' => 'bus_routes',
        'schedules' => 'schedules',
        'semesters' => 'semesters',
    ];

    public function save(Tenant $tenant, string $resource, Request $request, ?int $id = null): object
    {
        $table = self::TABLES[$resource] ?? abort(404);

        return DB::transaction(function () use ($tenant, $table, $resource, $request, $id) {
            $tenant->lock();
            abort_unless($tenant->operational(), 403);
            if ($id) {
                $tenant->table($table)->find($id) ?? abort(404);
                if ($table === 'buses' && $tenant->table('trips')->where('active_bus_id', $id)->exists()) {
                    throw ValidationException::withMessages(['record_id' => __('End the active trip before editing this bus.')]);
                }
                if ($table === 'semesters' && ($tenant->table('passes')->where('semester_id', $id)->exists()
                    || $tenant->table('payments')->where('semester_id', $id)->exists())) {
                    throw ValidationException::withMessages(['record_id' => __('This semester already has subscriptions or payments.')]);
                }
            }
            $data = match ($resource) {
                'buses' => $this->busInput($request, $tenant, $id),
                'routes' => $this->routeInput($request),
                'schedules' => $request->validate([
                    'bus_id' => ['required', 'integer', $this->exists($tenant, 'buses')],
                    'label' => 'required|string|max:140', 'starts_at' => 'required|date_format:Y-m-d\TH:i',
                ]),
                'semesters' => $this->semesterInput($request),
            };
            if ($resource === 'schedules') {
                $data['starts_at'] = Carbon::parse($data['starts_at'])->toDateTimeString();
            }
            if ($id) {
                $tenant->table($table)->where('id', $id)->update($data + ['updated_at' => now()]);
            } else {
                $id = $tenant->insert($table, $data);
            }

            return $tenant->table($table)->find($id);
        }, 3);
    }

    public function delete(Tenant $tenant, string $resource, int $id): void
    {
        $table = self::TABLES[$resource] ?? abort(404);
        $references = match ($resource) {
            'buses' => ['schedules' => 'bus_id', 'trips' => 'bus_id', 'feedback' => 'bus_id'],
            'routes' => ['buses' => 'bus_route_id'],
            'schedules' => ['trips' => 'schedule_id'],
            'semesters' => ['passes' => 'semester_id', 'payments' => 'semester_id'],
        };

        DB::transaction(function () use ($tenant, $table, $id, $references) {
            $tenant->lock();
            abort_unless($tenant->operational(), 403);
            $query = $tenant->table($table)->where('id', $id);
            abort_unless($query->exists(), 404);
            foreach ($references as $dependent => $column) {
                abort_if($tenant->table($dependent)->where($column, $id)->exists(), 409, __('This record is still in use.'));
            }
            try {
                $query->delete();
            } catch (QueryException $error) {
                if (in_array($error->errorInfo[0] ?? null, ['23000', '23503'], true)) {
                    abort(409, __('This record is still in use.'));
                }
                throw $error;
            }
        }, 3);
    }

    private function exists(Tenant $t, string $table): Exists
    {
        return Rule::exists($table, 'id')->where('university_id', $t->id);
    }

    private function busInput(Request $request, Tenant $t, ?int $id): array
    {
        if (! $id && $t->table('buses')->count() >= $t->plan()->bus_limit) {
            throw ValidationException::withMessages(['name' => __('Plan limit reached. Contact the platform owner to upgrade.')]);
        }
        $data = $request->validate([
            'name' => 'required|string|max:120', 'capacity' => 'required|integer|min:1|max:200',
            'bus_route_id' => ['required', 'integer', $this->exists($t, 'bus_routes')],
            'driver_id' => ['nullable', 'integer', $this->exists($t, 'users')->where('role', 'driver')->where('enabled', true)],
        ]);
        $data['driver_id'] ??= null;
        if ($data['driver_id'] && $t->table('buses')->where('driver_id', $data['driver_id'])->where('id', '!=', $id ?? 0)->exists()) {
            throw ValidationException::withMessages(['driver_id' => __('This driver is already assigned to another bus.')]);
        }

        return $data;
    }

    private function routeInput(Request $request): array
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'stops' => 'required|array|min:2|max:30',
            'stops.*.name' => 'required|string|max:80', 'stops.*.lat' => 'required|numeric|between:-90,90', 'stops.*.lng' => 'required|numeric|between:-180,180']);

        return ['name' => $data['name'], 'stops' => json_encode(array_values($data['stops']), JSON_THROW_ON_ERROR)];
    }

    private function semesterInput(Request $request): array
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on', 'stripe_price_cents' => 'nullable|integer|min:50|max:100000', 'price' => 'required|regex:/^\d{1,6}(?:\.\d{1,3})?$/']);
        [$whole, $fraction] = array_pad(explode('.', $data['price']), 2, '');
        $price = (int) $whole * 1000 + (int) str_pad($fraction, 3, '0');
        if ($price < config('bustrack.price_min_fils') || $price > config('bustrack.price_max_fils')) {
            throw ValidationException::withMessages(['price' => __('Price must be within the platform limits.')]);
        }
        unset($data['price']);

        return $data + ['price_fils' => $price];
    }
}

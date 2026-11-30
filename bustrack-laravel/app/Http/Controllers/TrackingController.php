<?php

namespace App\Http\Controllers;

use App\Events\RefreshDashboard;
use App\Jobs\AnalyzeFeedback;
use App\Models\User;
use App\Support\ArrivalEstimate;
use App\Support\Tenant;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TrackingController
{
    public function student(Request $request)
    {
        $user = $request->user();
        if (! $user->canTrack()) {
            return redirect()->route('student.passes')->with('status', __('An active semester pass is required to track buses.'));
        }

        $tenant = $user->tenant();
        $stops = $tenant->table('bus_routes')->whereIn('id', $tenant->table('buses')->select('bus_route_id'))
            ->pluck('stops')->flatMap(fn (string $route) => array_column(json_decode($route, true), 'name'))
            ->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();

        return view('tracking', ['mode' => 'student', 'university' => $tenant->university(), 'stops' => $stops]);
    }

    public function studentSchedule(Request $request)
    {
        $tenant = $request->user()->tenant();
        $departures = $tenant->table('schedules', 's')->join('buses as b', function ($join) {
            $join->on('b.id', '=', 's.bus_id')->on('b.university_id', '=', 's.university_id');
        })->where('s.starts_at', '>=', now())->orderBy('s.starts_at')->orderBy('s.id')
            ->paginate(10, ['s.label', 's.starts_at', 'b.name as bus_name']);

        return view('student-schedule', ['departures' => $departures, 'university' => $tenant->university()]);
    }

    public function studentHistory(Request $request)
    {
        $user = $request->user();
        $tenant = $user->tenant();
        $tab = $request->validate(['tab' => 'nullable|in:trips,payments'])['tab'] ?? 'trips';
        $university = $tenant->university();

        if ($tab === 'payments') {
            $payments = $tenant->table('payments')->where('student_id', $user->id)
                ->latest('id')->paginate(10)->appends(['tab' => $tab]);

            return view('student-history', compact('tab', 'university', 'payments'));
        }

        $tripIds = $tenant->table('boardings')->select('trip_id')->distinct()
            ->lazyById(200, 'trip_id');
        $boardingIds = [];
        foreach ($tripIds->chunk(200) as $tripBatch) {
            $hashes = $tripBatch->map(fn (object $trip) => $this->boardingHash($trip->trip_id, $user->id))->all();
            $matching = $tenant->table('boardings')->whereIn('trip_id', $tripBatch->pluck('trip_id'))
                ->whereIn('pass_hash', $hashes)->pluck('id');
            foreach ($matching as $id) {
                $boardingIds[] = $id;
            }
        }
        rsort($boardingIds, SORT_NUMERIC);
        $page = LengthAwarePaginator::resolveCurrentPage();
        $pageSize = 10;
        $offset = min($page - 1, intdiv(count($boardingIds) + $pageSize - 1, $pageSize)) * $pageSize;
        $rows = $tenant->table('boardings', 'b')->join('trips as tr', function ($join) {
            $join->on('tr.id', '=', 'b.trip_id')->on('tr.university_id', '=', 'b.university_id');
        })->join('buses as bus', function ($join) {
            $join->on('bus.id', '=', 'tr.bus_id')->on('bus.university_id', '=', 'tr.university_id');
        })->whereIn('b.id', array_slice($boardingIds, $offset, $pageSize))
            ->orderByDesc('b.id')->get(['b.created_at as boarded_at', 'bus.name as bus_name', 'tr.ended_at']);

        $boardings = new LengthAwarePaginator($rows, count($boardingIds), $pageSize, $page, ['path' => $request->url()]);

        return view('student-history', compact('tab', 'university', 'boardings'));
    }

    public function studentFeedback(Request $request)
    {
        $user = $request->user();
        $tenant = $user->tenant();
        $feedback = $tenant->table('feedback', 'f')->leftJoin('buses as b', function ($join) {
            $join->on('b.id', '=', 'f.bus_id')->on('b.university_id', '=', 'f.university_id');
        })->where('f.student_id', $user->id)->orderByDesc('f.id')
            ->paginate(5, ['f.body', 'f.created_at', 'f.reviewed_at', 'b.name as bus_name'], 'feedback_page')->withQueryString();
        $input = $request->validate(['bus' => 'nullable|integer|min:1']);
        $bus = isset($input['bus']) ? $tenant->table('buses')->find($input['bus'], ['id', 'name']) : null;

        return view('student-feedback', [
            'feedback' => $feedback, 'bus' => $bus, 'canSend' => $user->canTrack(),
            'university' => $tenant->university(),
        ]);
    }

    public function driver(Request $request)
    {
        $user = $request->user();
        $t = $user->tenant();
        $bus = $this->assigned($t, $user);
        $schedules = $t->table('schedules')->where('bus_id', $bus?->id)
            ->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at')->paginate(10)->withQueryString();

        if ($request->is('api/v1/*')) {
            if ($bus) {
                $bus->stops = json_decode($bus->stops, true, 512, JSON_THROW_ON_ERROR);
            }

            return response()->json(['bus' => $bus, 'operational' => $t->operational(), 'schedules' => $schedules]);
        }

        $day = today();
        $week = $day->copy()->subDays(6);
        $month = $day->copy()->startOfMonth();
        $series = ['trips' => [], 'boardings' => [], 'minutes' => []];
        for ($offset = 0; $offset < 7; $offset++) {
            $date = $week->copy()->addDays($offset)->toDateString();
            foreach (array_keys($series) as $kind) {
                $series[$kind][$date] = 0;
            }
        }
        foreach ($t->table('trips')->where('driver_id', $user->id)->where('demo', false)
            ->whereNotNull('ended_at')->where('started_at', '>=', $week)
            ->cursor(['started_at', 'ended_at', 'riders']) as $trip) {
            $date = substr($trip->started_at, 0, 10);
            if (! isset($series['trips'][$date])) {
                continue;
            }
            $series['trips'][$date]++;
            $series['boardings'][$date] += $trip->riders;
            $series['minutes'][$date] += (int) max(0, Carbon::parse($trip->started_at)->diffInMinutes(Carbon::parse($trip->ended_at)));
        }
        $calendarDates = $t->table('schedules')->where('bus_id', $bus?->id)
            ->where('starts_at', '>=', $month)->where('starts_at', '<', $month->copy()->addMonth())
            ->selectRaw('DATE(starts_at) as schedule_date, count(*) as departures')
            ->groupByRaw('DATE(starts_at)')->pluck('departures', 'schedule_date');

        $recentTrips = $schedules->isEmpty() ? $t->table('trips', 'tr')
            ->join('buses as b', 'b.id', '=', 'tr.bus_id')
            ->leftJoin('schedules as s', 's.id', '=', 'tr.schedule_id')
            ->where('tr.driver_id', $user->id)->orderByDesc('tr.started_at')
            ->limit(4)->get(['b.name as bus_name', 's.label', 'tr.started_at', 'tr.ended_at']) : collect();

        return view('tracking', ['mode' => 'driver', 'university' => $t->university(),
            'operational' => $t->operational(), 'bus' => $bus, 'schedules' => $schedules,
            'series' => $series, 'month' => $month, 'calendarDates' => $calendarDates, 'recentTrips' => $recentTrips]);
    }

    public function driverTrips(Request $request)
    {
        $driver = $request->user();
        $size = $request->validate(['per_page' => 'nullable|integer|min:1|max:50'])['per_page'] ?? 10;

        return $driver->tenant()->table('trips', 'tr')->join('buses as b', 'b.id', '=', 'tr.bus_id')
            ->where('tr.driver_id', $driver->id)->orderByDesc('tr.started_at')->orderByDesc('tr.id')
            ->paginate($size, ['tr.id', 'tr.bus_id', 'b.name as bus_name', 'tr.schedule_id',
                'tr.started_at', 'tr.ended_at', 'tr.demo', 'tr.riders', 'tr.fulfilled_waits'])->withQueryString();
    }

    public function buses(Request $request)
    {
        $user = $request->user();
        abort_unless($user->canTrack() || ($user->role === 'driver' && $user->tenant()->operational()), 403);
        $t = $user->tenant();
        $inputs = $request->validate(['bus' => 'nullable|integer|min:1', 'q' => 'nullable|string|max:100',
            'per_page' => 'nullable|integer|min:1|max:50', 'stop' => 'nullable|string|max:190']);
        $buses = $this->busesQuery($t);
        $results = (clone $buses)->when($inputs['q'] ?? null, fn (Builder $q, string $name) => $q->where('b.name', 'like', "%{$name}%"));
        if ($user->role === 'student' && isset($inputs['stop'])) {
            $stop = $inputs['stop'];
            if ($results->getConnection()->getDriverName() === 'sqlite') {
                $results->whereRaw("EXISTS (SELECT 1 FROM json_each(r.stops) AS route_stop WHERE json_extract(route_stop.value, '$.name') = ?)", [$stop]);
            } else {
                $results->whereJsonContains('r.stops', [['name' => $stop]]);
            }
        }

        $list = $results->orderByRaw('CASE WHEN tr.id IS NULL THEN 1 ELSE 0 END')->orderBy('b.id')->paginate($inputs['per_page'] ?? ($request->is('api/v1/*') ? 10 : 5))->withQueryString();
        $selected = isset($inputs['bus']) ? (clone $buses)->where('b.id', $inputs['bus'])->first() : null;
        $own = $user->role === 'driver' ? (clone $buses)->where('b.driver_id', $user->id)->first() : null;
        $wait = $user->role === 'student' ? $t->table('waits', 'w')->join('trips as current_trip', 'current_trip.id', '=', 'w.trip_id')
            ->where('w.student_id', $user->id)->where('w.expires_at', '>', now())->first(['w.trip_id', 'w.lat', 'w.lng', 'current_trip.bus_id']) : null;
        $waits = $user->role === 'driver' && $own?->trip_id
            ? $t->table('waits', 'w')->join('users as u', 'u.id', '=', 'w.student_id')->where('w.trip_id', $own->trip_id)
                ->where('w.expires_at', '>', now())->orderByDesc('w.id')->paginate($request->is('api/v1/*') ? 10 : 5, ['w.id', 'u.name', 'w.lat', 'w.lng'], 'wait_page')->withQueryString()
            : null;
        $origin = $own ? (json_decode($own->stops, true)[0] ?? []) : [];
        $lat = $own->lat ?? $origin['lat'] ?? null;
        $lng = $own->lng ?? $origin['lng'] ?? null;
        $nearby = $own && $lat !== null && $lng !== null ? (clone $buses)->where('b.id', '!=', $own->id)
            ->whereBetween('tr.lat', [$lat - .14, $lat + .14])->whereBetween('tr.lng', [$lng - .22, $lng + .22])
            ->where(fn (Builder $query) => $query->where('tr.located_at', '>', now()->subSeconds(45))->orWhere('tr.simulate_on_server', true))
            ->orderByRaw('((tr.lat - ?) * (tr.lat - ?) + (tr.lng - ?) * (tr.lng - ?))', [$lat, $lat, $lng, $lng])
            ->paginate(5, ['*'], 'nearby_page')->withQueryString() : null;
        $nearbyOrigin = $lat !== null && $lng !== null ? [(float) $lat, (float) $lng] : null;
        $nearest = $nearby?->currentPage() === 1 ? ($nearby->items()[0] ?? null) : null;
        $studentBus = $user->role === 'student' ? ($selected ?? ($list->items()[0] ?? null)) : null;
        $departureQuery = $studentBus ? $t->table('schedules')->where('bus_id', $studentBus->id)->orderBy('starts_at') : null;
        $nextDeparture = $departureQuery ? (clone $departureQuery)->where('starts_at', '>=', now())->value('starts_at') : null;
        $departures = $departureQuery?->where('starts_at', '>=', now()->startOfDay())
            ->paginate($request->is('api/v1/*') ? 10 : 5, ['label', 'starts_at'], 'departure_page')->withQueryString();

        $format = fn (object $bus) => $this->formatBus($bus, $request->is('api/v1/*'));
        $list->through($format);
        // The nearest bus is the same object as the first nearby result.
        $nearby?->through($format);
        $selected = $selected ? $format($selected) : null;
        $own = $own ? $format($own) : null;

        return response()->json(compact('list', 'selected', 'own', 'wait', 'waits', 'nearest', 'nearby', 'nearbyOrigin', 'departures', 'nextDeparture'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function arrival(Request $request, ArrivalEstimate $estimator, int $id)
    {
        $user = $request->user();
        abort_unless($user->canTrack() || ($user->role === 'driver' && $user->tenant()->operational()), 403);
        $data = $request->validate([
            'lat' => 'required_without:stop_index|prohibits:stop_index|numeric|between:-90,90',
            'lng' => 'required_without:stop_index|prohibits:stop_index|numeric|between:-180,180',
            'stop_index' => 'nullable|integer|min:0|max:29',
        ]);
        $record = $this->busesQuery($user->tenant())->where('b.id', $id)->first() ?? abort(404);
        $bus = $this->formatBus($record, true);
        $stop = isset($data['stop_index']) ? ($bus->stops[$data['stop_index']] ?? abort(404)) : null;
        $target = $stop ?? $data;
        $minutes = $estimator->minutes($bus, [(float) $target['lat'], (float) $target['lng']]);

        return response()->json(['data' => [
            'bus_id' => $bus->id, 'stop' => $stop['name'] ?? null,
            'minutes' => $minutes, 'estimated_arrival_at' => $minutes !== null ? now()->addMinutes($minutes)->toIso8601String() : null,
            'located_at' => $bus->located_at,
        ]])->header('Cache-Control', 'private, no-store');
    }

    private function busesQuery(Tenant $t): Builder
    {
        return $t->table('buses', 'b')->join('bus_routes as r', 'r.id', '=', 'b.bus_route_id')
            ->leftJoin('users as u', 'u.id', '=', 'b.driver_id')->leftJoin('trips as tr', 'tr.active_bus_id', '=', 'b.id')
            ->select('b.id', 'b.name', 'b.capacity', 'b.driver_id', 'u.name as driver', 'u.phone',
                'r.name as route', 'r.stops', 'tr.id as trip_id', 'tr.riders', 'tr.lat', 'tr.lng', 'tr.located_at', 'tr.demo', 'tr.speed_kmh', 'tr.simulate_on_server')
            ->selectSub($t->table('waits', 'w')->whereColumn('w.trip_id', 'tr.id')->where('w.expires_at', '>', now())
                ->selectRaw('count(*)'), 'waiting_count');
    }

    private function formatBus(object $bus, bool $api): object
    {
        if (app()->isLocal() && $bus->demo && $bus->simulate_on_server && $bus->trip_id) {
            $stops = json_decode($bus->stops, true);
            if (count($stops) >= 2) {
                $segments = count($stops) - 1;
                $phase = ((now()->timestamp + $bus->id * 19) % ($segments * 180)) / 90;
                $offset = $phase <= $segments ? $phase : ($segments * 2 - $phase);
                $segment = min($segments - 1, (int) $offset);
                $ratio = $offset - $segment;
                foreach (['lat', 'lng'] as $key) {
                    $bus->{$key} = $stops[$segment][$key] * (1 - $ratio) + $stops[$segment + 1][$key] * $ratio;
                }
                $bus->speed_kmh = 26;
                $bus->located_at = now()->toDateTimeString();
            }
        }
        $bus->located_at = $bus->located_at ? Carbon::parse($bus->located_at)->toIso8601String() : null;

        if ($api) {
            $bus->stops = json_decode($bus->stops, true, 512, JSON_THROW_ON_ERROR);
        }

        return $bus;
    }

    public function start(Request $request)
    {
        $user = $request->user();
        $t = $user->tenant();
        abort_unless($t->operational(), 403);
        $data = $request->validate(['schedule_id' => 'nullable|integer', 'demo' => 'nullable|boolean']);
        [$tripId, $created] = DB::transaction(function () use ($t, $user, $data) {
            $t->lock();
            abort_unless($t->operational() && $t->table('users')->where('enabled', true)->find($user->id), 403);
            $bus = $this->assigned($t, $user) ?? abort(404);
            $tripId = $t->table('trips')->where('active_bus_id', $bus->id)->value('id');
            if ($tripId) {
                return [$tripId, false];
            }
            $scheduleId = $data['schedule_id'] ?? null;
            if ($scheduleId) {
                abort_unless($t->table('schedules')->where('bus_id', $bus->id)->find($scheduleId), 404);
            }
            $tripId = $t->insert('trips', [
                'bus_id' => $bus->id, 'active_bus_id' => $bus->id, 'driver_id' => $user->id, 'schedule_id' => $scheduleId,
                'started_at' => now(), 'demo' => $data['demo'] ?? false,
            ]);

            return [$tripId, true];
        }, 3);
        $this->notify($t, $user->id);

        if ($request->is('api/v1/*')) {
            return response()->json(['data' => ['id' => $tripId, 'status' => 'active']], $created ? 201 : 200);
        }

        return back()->with('status', __('Trip started.'));
    }

    public function end(Request $request)
    {
        $user = $request->user();
        $t = $user->tenant();
        DB::transaction(function () use ($t, $user, $request) {
            $trip = $t->table('trips')->where('driver_id', $user->id)->whereNotNull('active_bus_id')->lockForUpdate()->first();
            if (! $trip && $request->is('api/v1/*')) {
                return;
            }
            abort_unless($trip, 409);
            $t->table('trips')->where('id', $trip->id)->update(['active_bus_id' => null, 'ended_at' => now(), 'updated_at' => now()]);
            $t->table('waits')->where('trip_id', $trip->id)->delete();
        }, 3);
        $this->notify($t, $user->id);

        return $request->is('api/v1/*') ? response()->noContent() : back()->with('status', __('Trip ended.'));
    }

    public function location(Request $request)
    {
        $data = $request->validate($this->coordinates() + ['speed_kmh' => 'nullable|numeric|min:0|max:160']);
        $position = array_intersect_key($data, ['lat' => true, 'lng' => true]);
        $user = $request->user();
        $t = $user->tenant();
        abort_unless($t->operational(), 403);
        $changed = DB::transaction(function () use ($user, $t, $data, $position) {
            $trip = $this->trip($t, $user);
            if ($trip->located_at && $trip->located_at > now()->subSeconds(2)->format('Y-m-d H:i:s')) {
                return false;
            }
            $t->table('trips')->where('id', $trip->id)->update($position + [
                'located_at' => now(), 'updated_at' => now(), 'speed_kmh' => $data['speed_kmh'] ?? null,
            ]);
            if (! $trip->demo) {
                $t->insert('trip_locations', $position + ['trip_id' => $trip->id]);
            }

            return true;
        }, 3);
        if ($changed) {
            RefreshDashboard::send("university.{$t->id}.buses");
        }

        return response()->noContent();
    }

    public function wait(Request $request)
    {
        $user = $request->user();
        abort_unless($user->canTrack(), 403);
        $t = $user->tenant();
        $data = $request->validate($this->coordinates() + ['bus_id' => 'required|integer', 'consent' => 'accepted']);
        $driverIds = DB::transaction(function () use ($t, $user, $data) {
            $t->lock();
            abort_unless($t->operational() && $t->table('users')->where('enabled', true)->find($user->id)
                && $t->validPasses($user->id)->exists(), 403);
            $trip = $t->table('trips')->where('active_bus_id', $data['bus_id'])->lockForUpdate()->first() ?? abort(404);
            $bus = $t->table('buses')->find($trip->bus_id) ?? abort(404);
            if ($trip->riders >= $bus->capacity) {
                throw ValidationException::withMessages(['bus_id' => __('Bus full')]);
            }
            $previous = $t->table('waits', 'w')->join('trips as tr', 'tr.id', '=', 'w.trip_id')
                ->where('w.student_id', $user->id)->value('tr.driver_id');
            $t->table('waits')->where('student_id', $user->id)->delete();
            $t->insert('waits', ['trip_id' => $trip->id, 'student_id' => $user->id,
                'lat' => $data['lat'], 'lng' => $data['lng'], 'expires_at' => now()->addMinutes(20)]);

            return array_unique(array_filter([$previous, $trip->driver_id]));
        }, 3);
        foreach ($driverIds as $driverId) {
            $this->notify($t, $driverId);
        }

        return response()->noContent();
    }

    public function cancelWait(Request $request)
    {
        $user = $request->user();
        $t = $user->tenant();
        $driverId = DB::transaction(function () use ($t, $user) {
            $t->lock();
            $driverId = $t->table('waits', 'w')->join('trips as tr', 'tr.id', '=', 'w.trip_id')
                ->where('w.student_id', $user->id)->value('tr.driver_id');
            $t->table('waits')->where('student_id', $user->id)->delete();

            return $driverId;
        }, 3);
        if ($driverId) {
            $this->notify($t, $driverId);
        }

        return response()->noContent();
    }

    public function board(Request $request)
    {
        $user = $request->user();
        $t = $user->tenant();
        abort_unless($t->operational(), 403);
        $data = $request->validate(['code' => 'nullable|string|regex:/^(BT:)?[A-Za-z0-9]{48}$/', 'wait_id' => 'nullable|integer']);
        DB::transaction(function () use ($t, $user, $data) {
            $t->lock();
            $trip = $this->trip($t, $user);
            $bus = $t->table('buses')->find($trip->bus_id) ?? abort(404);
            if ($trip->riders >= $bus->capacity) {
                throw ValidationException::withMessages(['code' => __('Bus full')]);
            }
            $waits = $t->table('waits')->where('trip_id', $trip->id)->where('expires_at', '>', now());
            $fulfilled = 0;
            if ($code = ($data['code'] ?? null)) {
                $token = str_replace('BT:', '', $code);
                $pass = $t->validPasses()->join('users as u', 'u.id', '=', 'p.student_id')
                    ->where('u.university_id', $t->id)->where('u.enabled', true)->where('p.qr_token', $token)
                    ->first(['p.student_id', 'p.qr_token']);
                if (! $pass || ! hash_equals($pass->qr_token, $token)) {
                    throw ValidationException::withMessages(['code' => __('This QR pass is invalid or expired.')]);
                }
                $hash = $this->boardingHash($trip->id, $pass->student_id);
                if ($t->table('boardings')->where('trip_id', $trip->id)->where('pass_hash', $hash)->exists()) {
                    throw ValidationException::withMessages(['code' => __('This student already boarded this trip.')]);
                }
                $t->insert('boardings', ['trip_id' => $trip->id, 'pass_hash' => $hash]);
                $fulfilled = $waits->where('student_id', $pass->student_id)->delete();
            } elseif ($waitId = ($data['wait_id'] ?? null)) {
                $wait = $waits->where('id', $waitId)->first() ?? abort(404);
                $hash = $this->boardingHash($trip->id, $wait->student_id);
                if ($t->table('boardings')->where('trip_id', $trip->id)->where('pass_hash', $hash)->exists()) {
                    throw ValidationException::withMessages(['code' => __('This student already boarded this trip.')]);
                }
                $t->insert('boardings', ['trip_id' => $trip->id, 'pass_hash' => $hash]);
                $fulfilled = $waits->delete();
            }
            $t->table('trips')->where('id', $trip->id)->update([
                'riders' => $trip->riders + 1, 'fulfilled_waits' => $trip->fulfilled_waits + $fulfilled, 'updated_at' => now(),
            ]);
        }, 3);
        $this->notify($t, $user->id);

        return ($request->is('api/v1/*') || $request->expectsJson()) ? response()->noContent() : back()->with('status', __('Passenger boarded.'));
    }

    public function feedback(Request $request)
    {
        $user = $request->user();
        abort_unless($user->canTrack(), 403);
        $t = $user->tenant();
        $data = $request->validate(['body' => 'required|string|max:1500',
            'bus_id' => ['nullable', 'integer', Rule::exists('buses', 'id')->where('university_id', $t->id)]]);
        $id = $t->insert('feedback', $data + ['student_id' => $user->id]);
        if ($t->plan()->ai_limit) {
            AnalyzeFeedback::dispatch($t->id, $id);
        }
        RefreshDashboard::send("university.{$t->id}.admin", 'feedback');

        return $request->is('api/v1/*')
            ? response()->json(['data' => ['id' => $id, 'status' => 'submitted']], 201)
            : back()->with('status', __('Feedback sent.'));
    }

    private function boardingHash(int $tripId, int $studentId): string
    {
        return hash_hmac('sha256', $tripId.':'.$studentId, config('app.key'));
    }

    private function assigned(Tenant $t, User $user): ?object
    {
        return $t->table('buses', 'b')->join('bus_routes as r', 'r.id', '=', 'b.bus_route_id')->where('b.driver_id', $user->id)
            ->first(['b.*', 'r.name as route', 'r.stops']);
    }

    private function trip(Tenant $t, User $user): object
    {
        return $t->table('trips')->where('driver_id', $user->id)->whereNotNull('active_bus_id')->lockForUpdate()->first() ?? abort(409);
    }

    private function coordinates(): array
    {
        return ['lat' => 'required|numeric|between:-90,90', 'lng' => 'required|numeric|between:-180,180'];
    }

    private function notify(Tenant $t, int $driver): void
    {
        RefreshDashboard::send("university.{$t->id}.buses");
        RefreshDashboard::send("driver.{$driver}");
    }
}

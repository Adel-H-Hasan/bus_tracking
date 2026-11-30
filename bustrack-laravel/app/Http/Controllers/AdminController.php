<?php

namespace App\Http\Controllers;

use App\Jobs\AnalyzeFeedback;
use App\Models\User;
use App\Support\Billing;
use App\Support\CampusOverview;
use App\Support\Fleet;
use App\Support\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController
{
    public const SECTIONS = [
        'overview' => 'Overview', 'live' => 'Live map', 'buses' => 'Buses', 'routes' => 'Routes',
        'drivers' => 'Drivers', 'schedules' => 'Schedules', 'students' => 'Students',
        'semesters' => 'Semesters', 'passes' => 'Passes', 'feedback' => 'Feedback & AI',
        'billing' => 'Billing', 'settings' => 'Settings',
    ];

    public function page(Request $request, string $section = 'overview')
    {
        $t = $request->user()->tenant();
        abort_unless(isset(self::SECTIONS[$section]), 404);
        $university = $t->university();
        $plan = $t->plan();
        $search = in_array($section, ['buses', 'routes', 'schedules', 'semesters'], true)
            ? ($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '') : '';
        $perPage = $request->is('api/v1/*') ? 10 : 5;
        $data = match ($section) {
            'overview' => [
                'metrics' => [
                    'Live buses' => $t->table('trips')->whereNull('ended_at')->count(),
                    'Waiting students' => $t->table('waits')->where('expires_at', '>', now())->count(),
                    'Full buses' => $t->table('trips')->join('buses', 'buses.id', '=', 'trips.bus_id')
                        ->whereNull('ended_at')->whereColumn('trips.riders', '>=', 'buses.capacity')->count(),
                    'Unread feedback' => $t->table('feedback')->whereNull('reviewed_at')->count(),
                ],
                'summary' => $t->table('summaries')->latest('period')->first(),
            ],
            'drivers' => $this->driverData($t, $request),
            'students' => [
                'rows' => $this->people($t, 'student', $request),
                'invites' => $this->invitations($t, 'student'),
            ],
            'settings' => ['rows' => $this->people($t, 'admin', $request), 'invites' => $this->invitations($t, 'admin')],
            'buses' => ['rows' => $t->table('buses')->join('bus_routes', 'bus_routes.id', '=', 'buses.bus_route_id')
                ->leftJoin('users', 'users.id', '=', 'buses.driver_id')
                ->select('buses.*', 'bus_routes.name as route_name', 'users.name as driver_name')
                ->when($search !== '', fn (Builder $query) => $query->where('buses.name', 'like', "%{$search}%"))
                ->orderByDesc('buses.id')->paginate($perPage)->withQueryString()],
            'routes' => ['rows' => $t->table('bus_routes')
                ->when($search !== '', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                ->latest('id')->paginate($perPage)->withQueryString()],
            'schedules' => ['rows' => $t->table('schedules')->join('buses', 'buses.id', '=', 'schedules.bus_id')
                ->select('schedules.*', 'buses.name as bus_name')
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $match) => $match
                    ->where('schedules.label', 'like', "%{$search}%")->orWhere('buses.name', 'like', "%{$search}%")))
                ->orderByDesc('starts_at')->paginate($perPage)->withQueryString()],
            'semesters' => ['rows' => $t->table('semesters')
                ->when($search !== '', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                ->latest('starts_on')->paginate($perPage)->withQueryString()],
            'passes' => [
                'rows' => $t->table('passes')->join('semesters', 'semesters.id', '=', 'passes.semester_id')
                    ->join('users', 'users.id', '=', 'passes.student_id')
                    ->select('passes.id', 'passes.student_id', 'passes.semester_id', 'passes.status', 'semesters.name as semester', 'semesters.starts_on', 'semesters.ends_on', 'users.name as student')
                    ->orderByDesc('passes.id')->paginate(10),
                'active' => $t->validPasses()->distinct()->count('p.student_id'),
                'revenue' => $t->table('payments')->where('type', 'student')->where('status', 'paid')->sum('amount_fils'),
            ],
            'feedback' => [
                'rows' => $t->table('feedback')->leftJoin('buses', 'buses.id', '=', 'feedback.bus_id')
                    ->select('feedback.*', 'buses.name as bus_name')->orderByRaw("CASE WHEN urgency = 'urgent' THEN 0 ELSE 1 END")
                    ->orderByDesc('feedback.id')->paginate(10, ['*'], 'feedback_page')->withQueryString(),
                'summaries' => $t->table('summaries')->latest('period')->paginate(5, ['*'], 'summary_page')->withQueryString(),
                'usage' => $t->table('ai_usage')->where('month', now()->format('Y-m'))->first(),
            ],
            'billing' => ['rows' => $t->table('payments')->where('type', 'university')->latest('id')->paginate(10)],
            default => [],
        };

        if ($request->is('api/v1/*')) {
            unset($university->stripe_account);

            return response()->json($data + compact('section', 'university', 'plan'))->header('Cache-Control', 'private, no-store');
        }

        if ($section === 'overview') {
            $days = $request->validate(['days' => 'nullable|integer|in:7,30'])['days'] ?? 7;
            $data['overview'] = app(CampusOverview::class)->build($t, $days);
        }

        return view('admin', $data + compact('section', 'university', 'plan') + [
            'sections' => self::SECTIONS, 'unread' => $t->table('feedback')->whereNull('reviewed_at')->count(),
        ]);
    }

    private function people(Tenant $t, string $role, Request $request): LengthAwarePaginator
    {
        $search = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '';

        return $t->table('users')->where('role', $role)
            ->when($search, fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('name')->paginate($request->is('api/v1/*') ? 10 : 5, ['id', 'name', 'role', 'email', 'phone', 'enabled'], 'people_page')->withQueryString();
    }

    private function invitations(Tenant $t, string $role)
    {
        return $t->table('invitations')->where('role', $role)->latest('id')
            ->paginate(5, ['id', 'email', 'role', 'expires_at', 'accepted_at'], 'invite_page')->withQueryString();
    }

    private function driverData(Tenant $t, Request $request): array
    {
        $search = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '';
        $start = now()->subDays(30);
        $stats = $t->table('trips', 'tr')->leftJoin('schedules as sc', 'sc.id', '=', 'tr.schedule_id')
            ->where('tr.demo', false)->where('tr.started_at', '>=', $start)
            ->selectRaw('tr.driver_id, COUNT(*) as started, SUM(CASE WHEN tr.ended_at IS NULL THEN 0 ELSE 1 END) as completed, SUM(tr.riders) as riders, SUM(tr.fulfilled_waits) as pickups')
            ->selectRaw('COUNT(sc.id) as scheduled, SUM(CASE WHEN sc.id IS NOT NULL AND tr.started_at <= sc.starts_at THEN 1 ELSE 0 END) as on_time')
            ->groupBy('tr.driver_id');
        $rows = $t->table('users', 'u')->where('u.role', 'driver')
            ->leftJoinSub($stats, 'stats', 'stats.driver_id', '=', 'u.id')->leftJoin('buses as b', 'b.driver_id', '=', 'u.id')
            ->select('u.id', 'u.name', 'u.role', 'u.email', 'u.phone', 'u.enabled', 'b.name as bus_name', 'stats.started', 'stats.completed', 'stats.riders', 'stats.pickups', 'stats.scheduled', 'stats.on_time')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $match) => $match
                ->where('u.name', 'like', "%{$search}%")->orWhere('u.email', 'like', "%{$search}%")))
            ->orderBy('u.name')->paginate($request->is('api/v1/*') ? 10 : 5, ['*'], 'people_page')->withQueryString();

        return ['rows' => $rows, 'invites' => $this->invitations($t, 'driver')];
    }

    public function save(Request $request, string $section, Fleet $fleet)
    {
        $t = $request->user()->tenant();
        if ($section === 'settings') {
            $data = $request->validate(['name' => 'required|string|max:140']);
            DB::table('universities')->where('id', $t->id)->update($data + ['updated_at' => now()]);

            return $request->is('api/v1/*') ? response()->noContent() : back()->with('status', __('Saved.'));
        }

        $id = $request->validate(['record_id' => 'nullable|integer|min:1'])['record_id'] ?? null;
        $fleet->save($t, $section, $request, $id);

        return redirect()->route('admin.page', $section)->with('status', __('Saved.'));
    }

    public function edit(Request $request, string $section, int $id)
    {
        $t = $request->user()->tenant();
        $table = match ($section) {
            'buses' => 'buses', 'routes' => 'bus_routes', 'schedules' => 'schedules', 'semesters' => 'semesters',
            default => abort(404),
        };
        $record = $t->table($table)->find($id) ?? abort(404);

        return view('admin-edit', compact('record', 'section'));
    }

    public function options(Request $request, string $kind)
    {
        $t = $request->user()->tenant();
        $query = match ($kind) {
            'drivers' => $t->table('users')->where('role', 'driver')->where('enabled', true),
            'students' => $t->table('users')->where('role', 'student')->where('enabled', true),
            'routes' => $t->table('bus_routes'),
            'buses' => $t->table('buses'),
            'semesters' => $t->table('semesters'),
            default => abort(404),
        };
        $q = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '';

        return $query->when($q, fn (Builder $query) => $query->where('name', 'like', "%{$q}%"))
            ->orderBy('name')->paginate(10, ['id', 'name']);
    }

    public function invite(Request $request)
    {
        $t = $request->user()->tenant();
        abort_unless($t->operational(), 403);
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);
        $data = $request->validate(['email' => 'required|email|max:190|unique:users', 'role' => 'required|in:student,driver,admin']);
        $code = Str::random(40);
        $expires = now()->addDays(7);
        $id = $t->insert('invitations', $data + ['token_hash' => hash('sha256', $code), 'expires_at' => $expires]);
        $url = route('invite.form', ['code' => $code]);
        if ($request->is('api/v1/*')) {
            return response()->json(['data' => $data + ['id' => $id, 'code' => $code, 'url' => $url, 'expires_at' => $expires->toIso8601String()]], 201)
                ->header('Cache-Control', 'no-store');
        }

        return back()->with('invitation', $url);
    }

    public function listInvitations(Request $request)
    {
        $tenant = $request->user()->tenant();
        $input = $request->validate(['role' => 'nullable|in:student,driver,admin', 'per_page' => 'nullable|integer|min:1|max:50']);

        return $tenant->table('invitations')
            ->when($input['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->latest('id')->paginate($input['per_page'] ?? 10, ['id', 'email', 'role', 'expires_at', 'accepted_at'])
            ->withQueryString();
    }

    public function revokeInvitation(Request $request, int $id)
    {
        $tenant = $request->user()->tenant();
        DB::transaction(function () use ($tenant, $id) {
            $query = $tenant->table('invitations')->where('id', $id);
            $invitation = $query->lockForUpdate()->first() ?? abort(404);
            abort_if($invitation->accepted_at, 409, __('This invitation has already been accepted.'));
            $query->where('expires_at', '>', now())->update(['expires_at' => now(), 'updated_at' => now()]);
        }, 3);

        return response()->noContent();
    }

    public function showAccount(Request $request, int $id)
    {
        $account = $request->user()->tenant()->table('users')
            ->find($id, ['id', 'name', 'email', 'role', 'phone', 'enabled']) ?? abort(404);

        return ['data' => $account];
    }

    public function showFeedback(Request $request, int $id)
    {
        return ['data' => $request->user()->tenant()->table('feedback')->find($id) ?? abort(404)];
    }

    public function account(Request $request, int $id)
    {
        $t = $request->user()->tenant();
        abort_if($id === $request->user()->id, 422);
        $request->validate(['enabled' => 'required|boolean']);
        $enabled = $request->boolean('enabled');
        DB::transaction(function () use ($t, $enabled, $id) {
            $t->lock();
            abort_unless($t->table('users')->find($id), 404);
            $t->table('users')->where('id', $id)->update(['enabled' => $enabled, 'updated_at' => now()]);
            if (! $enabled) {
                User::find($id)->tokens()->delete();
                DB::table('sessions')->where('user_id', $id)->delete();
                $t->table('waits')->where('student_id', $id)->delete();
                foreach ($t->table('trips')->where('driver_id', $id)->whereNull('ended_at')->pluck('id') as $tripId) {
                    $t->table('waits')->where('trip_id', $tripId)->delete();
                    $t->table('trips')->where('id', $tripId)->update(['ended_at' => now(), 'active_bus_id' => null, 'updated_at' => now()]);
                }
            }
        }, 3);

        return $request->is('api/v1/*') ? response()->noContent() : back()->with('status', __('Saved.'));
    }

    public function pass(Request $request, Billing $billing)
    {
        $t = $request->user()->tenant();
        abort_unless($t->operational(), 403);
        $data = $request->validate(['student_id' => 'required|integer', 'semester_id' => 'required|integer']);
        $billing->manualPass($t, $data['student_id'], $data['semester_id']);

        return $request->is('api/v1/*') ? response()->noContent() : back()->with('status', __('Saved.'));
    }

    public function import(Request $request, Billing $billing)
    {
        $t = $request->user()->tenant();
        abort_unless($t->operational(), 403);
        $data = $request->validate(['semester_id' => 'required|integer', 'file' => 'required|file|max:128|mimes:csv,txt']);
        $file = new \SplFileObject($data['file']->getRealPath());
        $headers = array_map(fn ($value) => trim((string) $value, "\xEF\xBB\xBF \t\r\n"), $file->fgetcsv(',', '"', '') ?: []);
        $column = array_search('email', $headers, true);
        if ($column === false) {
            throw ValidationException::withMessages(['file' => __('The CSV must include an email header.')]);
        }

        $emails = [];
        while (! $file->eof()) {
            $row = $file->fgetcsv(',', '"', '');
            if ($row === false || $row === [null]) {
                continue;
            }
            $email = Str::lower(trim((string) ($row[$column] ?? '')));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages(['file' => __('The CSV contains an invalid email address.')]);
            }
            $emails[$email] = true;
            if (count($emails) > 250) {
                throw ValidationException::withMessages(['file' => __('Import at most 250 students at once.')]);
            }
        }
        if (! $emails) {
            throw ValidationException::withMessages(['file' => __('The CSV contains no student rows.')]);
        }
        DB::transaction(function () use ($t, $data, $emails, $billing) {
            $t->lock();
            $students = $t->table('users')->where('role', 'student')->where('enabled', true)
                ->whereIn('email', array_keys($emails))->pluck('id', 'email');
            if ($students->count() !== count($emails)) {
                throw ValidationException::withMessages(['file' => __('Every email must belong to an enabled student in your university.')]);
            }
            foreach ($students as $student) {
                $billing->manualPass($t, $student, $data['semester_id']);
            }
        }, 3);

        return $request->is('api/v1/*') ? response()->json(['imported' => count($emails)]) : back()->with('status', __('Passes imported.'));
    }

    public function revoke(Request $request, int $id)
    {
        $t = $request->user()->tenant();
        DB::transaction(function () use ($t, $id) {
            $t->lock();
            $pass = $t->table('passes')->find($id) ?? abort(404);
            $t->table('passes')->where('id', $id)->update(['status' => 'cancelled', 'updated_at' => now()]);
            if (! $t->validPasses($pass->student_id)->exists()) {
                $t->table('waits')->where('student_id', $pass->student_id)->delete();
            }
        }, 3);

        return $request->is('api/v1/*') ? response()->noContent() : back()->with('status', __('Saved.'));
    }

    public function review(Request $request, int $id)
    {
        $data = $request->validate(['category' => ['nullable', Rule::in(AnalyzeFeedback::CATEGORIES)]]);
        abort_unless($request->user()->tenant()->table('feedback')->where('id', $id)
            ->update(array_filter($data) + ['reviewed_at' => now(), 'updated_at' => now()]), 404);

        return $request->is('api/v1/*') ? response()->noContent() : back()->with('status', __('Saved.'));
    }
}

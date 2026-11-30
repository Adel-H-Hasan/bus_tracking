<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;

class StudentController
{
    public function semesters(Request $request)
    {
        $user = $request->user();
        $tenant = $user->tenant();

        return $tenant->table('semesters', 's')
            ->select('s.id', 's.name', 's.starts_on', 's.ends_on', 's.price_fils', 's.stripe_price_cents')
            ->selectSub($tenant->table('passes', 'p')->whereColumn('p.semester_id', 's.id')
                ->where('p.student_id', $user->id)->where('p.status', 'active')->select('p.id')->limit(1), 'pass_id')
            ->whereDate('s.ends_on', '>=', today())->orderByDesc('s.starts_on')
            ->paginate($this->pageSize($request))->withQueryString();
    }

    public function passes(Request $request)
    {
        $user = $request->user();

        return $user->tenant()->table('passes', 'p')->join('semesters as s', 's.id', '=', 'p.semester_id')
            ->where('p.student_id', $user->id)->orderByDesc('s.starts_on')
            ->paginate($this->pageSize($request), ['p.id', 'p.semester_id', 'p.status', 's.name', 's.starts_on', 's.ends_on'])
            ->withQueryString();
    }

    public function payments(Request $request)
    {
        $user = $request->user();

        return $user->tenant()->table('payments')->where('student_id', $user->id)->orderByDesc('id')
            ->paginate($this->pageSize($request), ['reference', 'semester_id', 'status', 'provider', 'amount_fils',
                'currency', 'stripe_price_cents', 'expires_at', 'created_at'])->withQueryString();
    }

    public function wait(Request $request)
    {
        $user = $request->user();
        abort_unless($user->canTrack(), 403);
        $wait = $user->tenant()->table('waits', 'w')->join('trips as tr', 'tr.id', '=', 'w.trip_id')
            ->where('w.student_id', $user->id)->where('w.expires_at', '>', now())
            ->first(['tr.bus_id', 'w.trip_id', 'w.lat', 'w.lng', 'w.expires_at']);

        return response()->json(['data' => $wait])->header('Cache-Control', 'private, no-store');
    }

    public function feedback(Request $request)
    {
        $user = $request->user();

        return $user->tenant()->table('feedback')->where('student_id', $user->id)->orderByDesc('id')
            ->paginate($this->pageSize($request), ['id', 'bus_id', 'body', 'reviewed_at', 'created_at'])->withQueryString();
    }

    private function pageSize(Request $request): int
    {
        return $request->validate(['per_page' => 'nullable|integer|min:1|max:50'])['per_page'] ?? 10;
    }
}

<?php

namespace App\Http\Controllers;

use App\Support\Billing;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlatformController
{
    public function index(Request $request)
    {
        $rows = DB::table('universities as u')->join('plans as p', 'p.id', '=', 'u.plan_id')
            ->select('u.*', 'p.name as plan_name')
            ->selectSub(DB::table('buses')->whereColumn('university_id', 'u.id')->selectRaw('count(*)'), 'bus_count')
            ->selectSub(DB::table('passes as pa')->join('semesters as s', 's.id', '=', 'pa.semester_id')
                ->whereColumn('pa.university_id', 'u.id')->where('pa.status', 'active')
                ->whereDate('s.starts_on', '<=', today())->whereDate('s.ends_on', '>=', today())
                ->selectRaw('count(distinct pa.student_id)'), 'student_count')
            ->selectSub(DB::table('ai_usage')->whereColumn('university_id', 'u.id')->where('month', now()->format('Y-m'))->select('requests'), 'ai_count')
            ->orderByDesc('u.id')->paginate(10, ['*'], 'university_page')->withQueryString();

        $data = [
            'rows' => $rows, 'plans' => DB::table('plans')->orderBy('monthly_fils')->paginate(10, ['*'], 'plan_page')->withQueryString(),
            'active' => DB::table('universities')->where('status', 'active')->where('renews_at', '>', now())->count(),
            'revenue' => DB::table('payments')->where('type', 'university')->where('status', 'paid')->where('created_at', '>=', now()->startOfMonth())->sum('amount_fils'),
        ];

        return $request->is('api/v1/*') ? response()->json($data) : view('platform', $data);
    }

    public function show(int $id)
    {
        $tenant = new Tenant($id);

        return ['data' => $tenant->university(), 'plan' => $tenant->plan()];
    }

    public function payments(Request $request, int $id)
    {
        $size = $request->validate(['per_page' => 'nullable|integer|min:1|max:50'])['per_page'] ?? 10;
        $tenant = new Tenant($id);
        $tenant->university();

        return $tenant->table('payments')->where('type', 'university')->latest('id')->paginate($size)->withQueryString();
    }

    public function update(Request $request, int $id, Billing $billing)
    {
        $data = $request->validate([
            'status' => 'required|in:trial,active,past_due,disabled', 'plan_id' => 'required|exists:plans,id',
            'stripe_account' => 'nullable|regex:/^acct_[A-Za-z0-9]+$/', 'payment_months' => 'nullable|integer|in:1,12', 'receipt_nonce' => 'required_with:payment_months|uuid',
        ]);
        $tenant = new Tenant($id);
        DB::transaction(function () use ($tenant, $data, $billing) {
            $tenant->lock();
            $university = $tenant->university();
            $plan = DB::table('plans')->where('id', $data['plan_id'])->lockForUpdate()->first() ?? abort(404);
            if ($plan->id !== $university->plan_id
                && ($tenant->table('buses')->count() > $plan->bus_limit || $billing->occupied($tenant)->count() > $plan->student_limit)) {
                throw ValidationException::withMessages(['plan_id' => __('Current usage exceeds the selected plan limits.')]);
            }
            $fields = ['status' => $data['status'], 'plan_id' => $plan->id, 'stripe_account' => $data['stripe_account'] ?? null, 'updated_at' => now()];
            if ($months = ($data['payment_months'] ?? null)) {
                $reference = 'university:'.$tenant->id.':'.$data['receipt_nonce'];
                if ($tenant->table('payments')->where('reference', $reference)->exists()) {
                    return;
                }
                $base = max(now(), Carbon::parse($university->renews_at));
                $fields['renews_at'] = $base->copy()->addMonthsNoOverflow($months);
                $fields['status'] = 'active';
                $tenant->insert('payments', ['type' => 'university', 'provider' => 'manual', 'status' => 'paid',
                    'amount_fils' => $plan->monthly_fils * $months, 'reference' => $reference]);
            }
            DB::table('universities')->where('id', $tenant->id)->update($fields);
        }, 3);

        return $request->is('api/v1/*') ? response()->json($this->show($id)) : back()->with('status', __('Saved.'));
    }
}

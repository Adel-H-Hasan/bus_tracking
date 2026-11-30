<?php

namespace App\Http\Controllers\Api;

use App\Support\Billing;
use App\Support\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PlanController
{
    public function index(Request $request)
    {
        $size = $request->validate(['per_page' => 'nullable|integer|min:1|max:50'])['per_page'] ?? 10;

        return DB::table('plans')->orderBy('monthly_fils')->orderBy('id')->paginate($size)->withQueryString();
    }

    public function show(int $id)
    {
        return ['data' => DB::table('plans')->find($id) ?? abort(404)];
    }

    public function store(Request $request)
    {
        $id = DB::table('plans')->insertGetId($this->fields($request));

        return response()->json($this->show($id), 201);
    }

    public function update(Request $request, Billing $billing, int $id)
    {
        $data = $this->fields($request, $id);
        DB::transaction(function () use ($id, $data, $billing) {
            DB::table('plans')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
            $universities = DB::table('universities')->where('plan_id', $id)->orderBy('id')->lockForUpdate()->pluck('id');
            foreach ($universities as $university) {
                $tenant = new Tenant($university);
                abort_if($tenant->table('buses')->count() > $data['bus_limit']
                    || $billing->occupied($tenant)->count() > $data['student_limit'], 409,
                    __('Current usage exceeds the selected plan limits.'));
            }
            DB::table('plans')->where('id', $id)->update($data);
        }, 3);

        return $this->show($id);
    }

    public function destroy(int $id)
    {
        DB::transaction(function () use ($id) {
            $plan = DB::table('plans')->where('id', $id);
            $plan->lockForUpdate()->first() ?? abort(404);
            abort_if(DB::table('universities')->where('plan_id', $id)->exists(), 409, __('This record is still in use.'));
            try {
                $plan->delete();
            } catch (QueryException $error) {
                if (in_array($error->errorInfo[0] ?? null, ['23000', '23503'], true)) {
                    abort(409, __('This record is still in use.'));
                }
                throw $error;
            }
        }, 3);

        return response()->noContent();
    }

    private function fields(Request $request, ?int $id = null): array
    {
        $name = Rule::unique('plans', 'name');

        return $request->validate([
            'name' => ['required', 'string', 'max:100', $id ? $name->ignore($id) : $name],
            'bus_limit' => 'required|integer|min:1|max:10000',
            'student_limit' => 'required|integer|min:1|max:1000000',
            'ai_limit' => 'required|integer|min:0|max:1000000',
            'monthly_fils' => 'required|integer|min:0|max:100000000',
        ]);
    }
}

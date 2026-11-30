<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Billing
{
    public function reserve(Tenant $t, int $student, int $semesterId): object
    {
        abort_unless($t->operational(), 403);

        return DB::transaction(function () use ($t, $student, $semesterId) {
            $t->lock();
            $semester = $this->semester($t, $semesterId);
            $provider = config('bustrack.payment_driver');
            if ($provider === 'stripe' && ! $semester->stripe_price_cents) {
                throw ValidationException::withMessages(['semester_id' => __('No Stripe price is configured for this semester.')]);
            }
            $pass = $t->table('passes')->where('student_id', $student)->where('semester_id', $semesterId)->first();
            if ($pass?->status === 'active') {
                throw ValidationException::withMessages(['semester_id' => __('You already have this pass.')]);
            }
            $existing = $t->table('payments')->where('student_id', $student)->where('semester_id', $semesterId)
                ->where('provider', $provider)->where('status', 'pending')->where('expires_at', '>', now())->latest('id')->first();
            if ($existing) {
                return $existing;
            }
            $this->ensureRoom($t, $student);
            $id = $t->insert('payments', [
                'type' => 'student', 'student_id' => $student, 'semester_id' => $semesterId,
                'provider' => $provider, 'status' => 'pending', 'reference' => Str::uuid()->toString(),
                'amount_fils' => $semester->price_fils, 'stripe_price_cents' => $provider === 'stripe' ? $semester->stripe_price_cents : null, 'expires_at' => now()->addHour(),
            ]);

            return $t->table('payments')->find($id);
        }, 3);
    }

    public function complete(Tenant $t, string $reference, string $provider, ?object $session = null): void
    {
        DB::transaction(function () use ($t, $reference, $provider, $session) {
            $t->lock();
            $payment = $t->table('payments')->where('reference', $reference)->where('provider', $provider)->first() ?? abort(404);
            if ($session && ($session->currency !== 'usd' || $session->amount_total !== $payment->stripe_price_cents
                || ($payment->gateway_id && $session->id !== $payment->gateway_id))) {
                abort(400);
            }
            if ($payment->status === 'paid') {
                return;
            }
            if (! $session) {
                abort_unless($payment->status === 'pending' && $payment->expires_at > now()->toDateTimeString() && $t->operational(), 409);
            } elseif ($payment->status !== 'pending') {
                abort(409);
            }
            $t->table('payments')->where('id', $payment->id)->update([
                'status' => 'paid', 'updated_at' => now(), 'gateway_id' => $session?->id,
            ]);
            $this->grant($t, $payment->student_id, $payment->semester_id);
        }, 3);
    }

    public function declineLocal(Tenant $tenant, int $id): string
    {
        return DB::transaction(function () use ($tenant, $id) {
            $tenant->lock();
            $query = $tenant->table('payments')->where('id', $id)->where('provider', 'sandbox');
            $payment = $query->first() ?? abort(404);
            if ($payment->status === 'pending' && $payment->expires_at > now()->toDateTimeString()) {
                $query->update(['status' => 'failed', 'updated_at' => now()]);

                return 'failed';
            }

            return $payment->status === 'pending' ? 'expired' : $payment->status;
        }, 3);
    }

    public function manualPass(Tenant $t, int $student, int $semester): void
    {
        DB::transaction(function () use ($t, $student, $semester) {
            $t->lock();
            abort_unless($t->table('users')->where('role', 'student')->where('enabled', true)->find($student), 404);
            $this->semester($t, $semester);
            $this->ensureRoom($t, $student);
            $this->grant($t, $student, $semester);
        }, 3);
    }

    public function occupied(Tenant $t)
    {
        $today = today()->toDateString();
        $passes = $t->table('passes', 'p')->join('semesters as s', 's.id', '=', 'p.semester_id')
            ->where('s.university_id', $t->id)->where('p.status', 'active')->whereDate('s.ends_on', '>=', $today)->select('p.student_id');
        $pending = $t->table('payments', 'pay')->where('pay.type', 'student')->where('pay.status', 'pending')
            ->where('pay.expires_at', '>', now())->select('pay.student_id');

        return DB::query()->fromSub($passes->union($pending), 'occupied');
    }

    private function ensureRoom(Tenant $t, int $student): void
    {
        $occupied = $this->occupied($t);
        if (! (clone $occupied)->where('student_id', $student)->exists() && $occupied->count() >= $t->plan()->student_limit) {
            throw ValidationException::withMessages(['semester_id' => __('Plan limit reached. Contact the platform owner to upgrade.')]);
        }
    }

    private function semester(Tenant $t, int $id): object
    {
        return $t->table('semesters')->whereDate('ends_on', '>=', today()->toDateString())->find($id) ?? abort(404);
    }

    private function grant(Tenant $t, int $student, int $semester): void
    {
        $existing = $t->table('passes')->where('student_id', $student)->where('semester_id', $semester)->first();
        if ($existing?->status === 'active') {
            return;
        }
        $fields = ['status' => 'active', 'qr_token' => Str::random(48), 'reminded_at' => null, 'updated_at' => now()];
        if ($existing) {
            $t->table('passes')->where('id', $existing->id)->update($fields);
        } else {
            $t->insert('passes', $fields + ['student_id' => $student, 'semester_id' => $semester]);
        }
    }
}

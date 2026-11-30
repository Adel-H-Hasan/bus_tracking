<?php

namespace App\Http\Controllers;

use App\Support\Billing;
use App\Support\PaymentGateway;
use App\Support\Tenant;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class BillingController
{
    public function passes(Request $request)
    {
        $user = $request->user();
        $t = $user->tenant();

        $today = today()->toDateString();
        $subscribed = $t->table('passes')->where('student_id', $user->id)->where('status', 'active')->select('semester_id');
        $semesters = $t->table('semesters')->whereDate('ends_on', '>=', $today)->whereNotIn('id', $subscribed)
            ->orderBy('starts_on')->orderBy('id')->paginate(5, ['*'], 'semester_page')->withQueryString();

        return view('passes', [
            'university' => $t->university(), 'operational' => $t->operational(),
            'semesters' => $semesters,
            'passes' => $t->table('passes', 'p')->join('semesters as s', 's.id', '=', 'p.semester_id')
                ->where('s.university_id', $t->id)->where('p.student_id', $user->id)->select('p.*', 's.name', 's.starts_on', 's.ends_on')
                ->orderByRaw("CASE WHEN p.status = 'active' AND s.starts_on <= ? AND s.ends_on >= ? THEN 0 WHEN p.status = 'active' AND s.starts_on > ? THEN 1 ELSE 2 END", [$today, $today, $today])
                ->orderByDesc('s.starts_on')->orderByDesc('p.id')->paginate(10, ['*'], 'pass_page')->withQueryString(),
        ]);
    }

    public function purchase(Request $request, Billing $billing, PaymentGateway $gateway)
    {
        $data = $request->validate(['semester_id' => 'required|integer']);
        $t = $request->user()->tenant();
        if (config('bustrack.payment_driver') === 'stripe') {
            abort_unless(config('bustrack.stripe_key') && $t->university()->stripe_account, 503, __('Online checkout is unavailable for this university.'));
        }
        $payment = $billing->reserve($t, $request->user()->id, $data['semester_id']);

        $url = $gateway->url($payment, $t->university());
        if ($request->is('api/v1/*')) {
            return response()->json(['data' => [
                'reference' => $payment->reference, 'provider' => $payment->provider, 'status' => $payment->status,
                'checkout_url' => $payment->provider === 'sandbox' ? route('api.checkout.show', $payment->reference) : $url,
                'hosted_checkout_url' => $url,
            ]])->header('Cache-Control', 'private, no-store');
        }

        return redirect()->away($url);
    }

    public function checkout(Request $request, string $reference)
    {
        $payment = $this->localPayment($request, $reference);
        $tenant = $request->user()->tenant();
        $university = $tenant->university();
        $semester = $tenant->table('semesters')->find($payment->semester_id) ?? abort(404);

        if ($request->is('api/v1/*')) {
            return response()->json(['data' => [
                'reference' => $payment->reference, 'provider' => $payment->provider,
                'status' => $payment->status === 'pending' && $payment->expires_at <= now()->toDateTimeString() ? 'expired' : $payment->status,
                'semester' => $semester->name, 'university' => $university->name,
                'amount_fils' => $payment->amount_fils, 'currency' => $payment->currency,
                'expires_at' => $payment->expires_at, 'scenarios' => ['approve', 'decline'],
                'confirm_url' => route('api.checkout.confirm', $payment->reference),
            ]])->header('Cache-Control', 'private, no-store');
        }

        return view('checkout', compact('payment', 'semester', 'university'));
    }

    public function confirm(Request $request, string $reference, Billing $billing)
    {
        $payment = $this->localPayment($request, $reference);
        $scenario = $request->validate(['scenario' => 'nullable|in:approve,decline'])['scenario'] ?? 'approve';
        if ($scenario === 'decline') {
            $status = $billing->declineLocal($request->user()->tenant(), $payment->id);
            if ($request->is('api/v1/*')) {
                return response()->json(['data' => ['reference' => $reference, 'status' => $status]]);
            }

            if ($status === 'paid') {
                return redirect()->route('student.passes')->with('status', __('Payment recorded. Your pass is ready to print.'));
            }

            return redirect()->route('student.passes')->withErrors(['payment' => __('The test card was declined. You can retry from your passes.')]);
        }
        $tenant = $request->user()->tenant();
        $billing->complete($tenant, $reference, 'sandbox');
        if ($request->is('api/v1/*')) {
            $passId = $tenant->table('passes')->where('student_id', $request->user()->id)
                ->where('semester_id', $payment->semester_id)->value('id');

            return response()->json(['data' => [
                'reference' => $reference, 'status' => 'paid', 'pass_id' => $passId,
                'qr_url' => route('api.student.qr', $passId),
            ]])->header('Cache-Control', 'private, no-store');
        }

        return redirect()->route('student.passes')->with('status', __('Payment recorded. Your pass is ready to print.'));
    }

    private function localPayment(Request $request, string $reference): object
    {
        abort_unless(app()->environment('local', 'testing') && config('bustrack.payment_driver') === 'sandbox', 404);

        return $request->user()->tenant()->table('payments')->where('student_id', $request->user()->id)
            ->where('reference', $reference)->where('provider', 'sandbox')->first() ?? abort(404);
    }

    public function print(Request $request, int $id)
    {
        $user = $request->user();
        $t = $user->tenant();
        abort_unless($t->operational(), 403);
        $pass = $t->table('passes', 'p')->join('semesters as s', 's.id', '=', 'p.semester_id')
            ->where('s.university_id', $t->id)->whereDate('s.ends_on', '>=', today()->toDateString())
            ->where('p.student_id', $user->id)->where('p.id', $id)->where('p.status', 'active')
            ->first(['p.*', 's.name', 's.starts_on', 's.ends_on']) ?? abort(404);
        $qr = (new Writer(new ImageRenderer(new RendererStyle(260, 4), new SvgImageBackEnd)))->writeString('BT:'.$pass->qr_token);
        if ($request->is('api/v1/*')) {
            return response($qr, 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
        }
        $university = $t->university();

        return response()->view('print-pass', compact('pass', 'qr', 'user', 'university'))->header('Cache-Control', 'private, no-store');
    }

    public function webhook(Request $request, Billing $billing)
    {
        abort_unless(config('bustrack.payment_driver') === 'stripe' && config('bustrack.stripe_webhook_secret'), 404);
        try {
            $event = Webhook::constructEvent($request->getContent(), $request->header('Stripe-Signature', ''), config('bustrack.stripe_webhook_secret'));
        } catch (\UnexpectedValueException|SignatureVerificationException) {
            abort(400);
        }
        $session = $event->data->object;
        if (in_array($event->type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.expired', 'checkout.session.async_payment_failed'], true)) {
            $payment = DB::table('payments')->where('provider', 'stripe')->where('reference', $session->client_reference_id)->first();
            if ($payment && $session->payment_status === 'paid' && in_array($event->type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
                $billing->complete(new Tenant($payment->university_id), $payment->reference, 'stripe', $session);
            } elseif ($payment && in_array($event->type, ['checkout.session.expired', 'checkout.session.async_payment_failed'], true)) {
                DB::table('payments')->where('id', $payment->id)->where('status', 'pending')
                    ->where(fn ($q) => $q->whereNull('gateway_id')->orWhere('gateway_id', $session->id))
                    ->update(['status' => $event->type === 'checkout.session.expired' ? 'expired' : 'failed', 'updated_at' => now()]);
            }
        }

        return response()->noContent();
    }
}

<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminController;
use App\Jobs\AnalyzeFeedback;
use App\Jobs\SummarizeFeedback;
use App\Models\User;
use App\Support\Billing;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class BusTrackTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    private User $driver;

    private User $student;

    private int $bus;

    private int $semester;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        config(['bustrack.payment_driver' => 'sandbox']);
        $this->tenant = $this->university('Test University');
        $this->admin = $this->person($this->tenant, 'admin');
        $this->driver = $this->person($this->tenant, 'driver');
        $this->student = $this->person($this->tenant, 'student');
        $route = $this->tenant->insert('bus_routes', ['name' => 'Campus route', 'stops' => json_encode([
            ['name' => 'Gate', 'lat' => 32.0, 'lng' => 35.8], ['name' => 'Campus', 'lat' => 31.9, 'lng' => 35.9],
        ])]);
        $this->bus = $this->tenant->insert('buses', [
            'name' => 'Bus 01', 'capacity' => 2, 'bus_route_id' => $route, 'driver_id' => $this->driver->id,
        ]);
        $this->semester = $this->tenant->insert('semesters', ['name' => 'Fall', 'starts_on' => today()->subDay(),
            'ends_on' => today()->addDays(20), 'price_fils' => 12000]);
    }

    public function test_every_dashboard_page_renders_and_records_are_paginated(): void
    {
        $this->actingAs($this->admin);
        foreach (array_keys(AdminController::SECTIONS) as $section) {
            $this->get('/admin/'.$section)->assertOk();
        }
        $this->get('/admin/buses/'.$this->bus.'/edit')->assertOk();
        for ($i = 0; $i < 12; $i++) {
            $this->person($this->tenant, 'student');
        }
        $this->getJson('/admin/options/students')->assertJsonCount(10, 'data')->assertJsonPath('last_page', 2);
        $this->get('/admin/students?people_page=2')->assertOk();
        $this->actingAs($this->driver)->get('/driver')->assertOk();
        $this->actingAs($this->student)->get('/student/passes')->assertOk();
        $owner = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($owner)->get('/platform')->assertOk();
    }

    public function test_local_checkout_prints_a_unique_pass_and_boarding_updates_capacity_and_kpis(): void
    {
        $this->actingAs($this->student)->getJson('/live/buses')->assertForbidden();
        $purchase = $this->post('/student/passes', ['semester_id' => $this->semester])->assertRedirect();
        $checkout = $purchase->headers->get('Location');
        $this->get($checkout)->assertOk();
        $this->post($checkout)->assertRedirect(route('student.passes'));
        $this->post($checkout)->assertRedirect(route('student.passes'));
        $this->assertDatabaseCount('passes', 1);
        $pass = DB::table('passes')->first();
        $this->get('/student/passes/'.$pass->id.'/print')->assertOk()->assertSee('data:image/svg+xml;base64,', false);
        $this->actingAs($this->driver)->post('/driver/start')->assertRedirect();
        $this->postJson('/driver/location', ['lat' => 32.01, 'lng' => 35.91])->assertNoContent();
        $this->assertDatabaseCount('trip_locations', 1);
        $this->actingAs($this->student)->getJson('/live/buses?bus='.$this->bus)->assertOk()
            ->assertJsonPath('selected.name', 'Bus 01');
        $this->postJson('/student/wait', ['bus_id' => $this->bus, 'lat' => 32.01, 'lng' => 35.91, 'consent' => true])->assertNoContent();
        $this->actingAs($this->driver)->getJson('/live/buses')->assertJsonPath('waits.total', 1);
        $this->postJson('/driver/board', ['code' => 'BT:'.$pass->qr_token])->assertNoContent();
        $this->assertDatabaseCount('waits', 0);
        $this->postJson('/driver/board', ['code' => 'BT:'.$pass->qr_token])->assertUnprocessable();
        $this->postJson('/driver/board', [])->assertNoContent();
        $this->postJson('/driver/board', [])->assertUnprocessable();
        $this->post('/driver/end')->assertRedirect();
        $this->assertDatabaseHas('trips', ['driver_id' => $this->driver->id, 'active_bus_id' => null, 'riders' => 2, 'fulfilled_waits' => 1]);
        $this->actingAs($this->admin)->get('/admin/drivers')->assertOk();
    }

    public function test_student_history_only_shows_their_own_boardings_and_payments(): void
    {
        $otherStudent = $this->person($this->tenant, 'student');
        $trip = $this->tenant->insert('trips', [
            'bus_id' => $this->bus, 'driver_id' => $this->driver->id,
            'started_at' => now()->subHour(), 'ended_at' => now(),
        ]);
        $this->tenant->insert('boardings', ['trip_id' => $trip,
            'pass_hash' => hash_hmac('sha256', $trip.':'.$this->student->id, config('app.key')),
        ]);
        foreach ([$this->student, $otherStudent] as $index => $student) {
            $this->tenant->insert('payments', [
                'student_id' => $student->id, 'semester_id' => $this->semester,
                'type' => 'student', 'provider' => 'sandbox', 'status' => 'paid',
                'reference' => 'history-payment-'.$index, 'amount_fils' => 12000,
            ]);
        }

        $this->actingAs($this->student)->get('/student/history')->assertOk()->assertSee('Bus 01');
        $this->get('/student/history?tab=payments')->assertOk()
            ->assertSee('history-payment-0')->assertDontSee('history-payment-1');
        $this->actingAs($otherStudent)->get('/student/history')->assertOk()->assertDontSee('Bus 01');
        $this->get('/student/history?tab=payments')->assertOk()
            ->assertSee('history-payment-1')->assertDontSee('history-payment-0');
    }

    public function test_student_can_filter_a_paginated_bus_list_by_an_exact_stop(): void
    {
        $route = $this->tenant->insert('bus_routes', ['name' => 'Annex route', 'stops' => json_encode([
            ['name' => 'Gate Annex', 'lat' => 32.01, 'lng' => 35.81],
        ])]);
        $annexBus = $this->tenant->insert('buses', ['name' => 'Annex bus', 'capacity' => 20, 'bus_route_id' => $route]);
        $mainRoute = $this->tenant->table('buses')->where('id', $this->bus)->value('bus_route_id');
        $this->tenant->insert('buses', ['name' => 'Bus 02', 'capacity' => 20, 'bus_route_id' => $mainRoute]);
        $this->tenant->insert('passes', [
            'student_id' => $this->student->id, 'semester_id' => $this->semester,
            'qr_token' => Str::random(48), 'status' => 'active',
        ]);

        $this->actingAs($this->student)->get('/student')->assertOk()->assertSee('Gate Annex');
        $this->getJson('/live/buses?stop=Gate&per_page=1&bus='.$annexBus)->assertOk()
            ->assertJsonPath('list.total', 2)->assertJsonPath('list.last_page', 2)
            ->assertJsonPath('list.data.0.id', $this->bus)->assertJsonPath('selected.id', $annexBus);
        $this->getJson('/live/buses?stop=Gate&per_page=1&page=2')->assertOk()
            ->assertJsonPath('list.data.0.name', 'Bus 02');
        $this->getJson('/live/buses?stop=Gate%20Annex')->assertOk()
            ->assertJsonPath('list.total', 1)->assertJsonPath('list.data.0.id', $annexBus);
    }

    public function test_tenant_and_role_boundaries_apply_to_reads_changes_and_private_channel_auth(): void
    {
        $other = $this->university('Other University');
        $otherAdmin = $this->person($other, 'admin');
        $otherStudent = $this->person($other, 'student');
        $this->actingAs($otherAdmin)->get('/admin/buses/'.$this->bus.'/edit')->assertNotFound();
        $this->post('/admin/account/'.$this->student->id, ['enabled' => 0])->assertNotFound();
        $this->post('/admin/passes/grant', ['student_id' => $this->student->id, 'semester_id' => $this->semester])->assertNotFound();
        $this->getJson('/live/buses?bus='.$this->bus)->assertOk()->assertJsonPath('selected', null)->assertJsonPath('list.total', 0);

        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret', 'broadcasting.connections.reverb.app_id' => 'test-app']);
        Broadcast::purge('reverb');
        require base_path('routes/channels.php');
        $channel = 'private-university.'.$this->tenant->id.'.buses';
        $this->postJson('/broadcasting/auth', ['socket_id' => '1.2', 'channel_name' => $channel])->assertForbidden();
        $this->actingAs($this->admin)->postJson('/broadcasting/auth', ['socket_id' => '1.2', 'channel_name' => $channel])->assertOk();
        $this->actingAs($otherStudent)->postJson('/broadcasting/auth', ['socket_id' => '1.2', 'channel_name' => $channel])->assertForbidden();
        $this->get('/admin')->assertForbidden();
    }

    public function test_price_and_student_plan_limits_are_enforced(): void
    {
        $this->actingAs($this->admin)->post('/admin/semesters', [
            'name' => 'Too expensive', 'starts_on' => today()->format('Y-m-d'),
            'ends_on' => today()->addMonth()->format('Y-m-d'), 'price' => '999.999',
        ])->assertSessionHasErrors('price');
        DB::table('plans')->where('id', $this->tenant->plan()->id)->update(['student_limit' => 1]);
        $this->actingAs($this->student)->post('/student/passes', ['semester_id' => $this->semester])->assertRedirect();
        $otherStudent = $this->person($this->tenant, 'student');
        $this->actingAs($otherStudent)->postJson('/student/passes', ['semester_id' => $this->semester])
            ->assertUnprocessable()->assertJsonValidationErrors('semester_id');
    }

    public function test_stripe_webhook_requires_signature_and_is_idempotent(): void
    {
        config(['bustrack.payment_driver' => 'stripe', 'bustrack.stripe_webhook_secret' => 'test-secret']);
        $this->tenant->table('semesters')->where('id', $this->semester)->update(['stripe_price_cents' => 1700]);
        $payment = app(Billing::class)->reserve($this->tenant, $this->student->id, $this->semester);
        $body = json_encode(['id' => 'evt_1', 'object' => 'event', 'type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_test_1', 'object' => 'checkout.session', 'client_reference_id' => $payment->reference,
            'currency' => 'usd', 'amount_total' => 1700, 'payment_status' => 'paid',
        ]]]);
        $this->call('POST', '/stripe/webhook', [], [], [], [], $body)->assertBadRequest();
        $time = time();
        $signature = 't='.$time.',v1='.hash_hmac('sha256', $time.'.'.$body, 'test-secret');
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => $signature], $body)->assertNoContent();
        }
        $this->assertDatabaseCount('passes', 1);
        $this->assertDatabaseHas('payments', ['status' => 'paid', 'gateway_id' => 'cs_test_1']);
    }

    public function test_feedback_classification_and_bilingual_summary_use_only_tenant_comments(): void
    {
        $other = $this->university('Other University');
        $otherStudent = $this->person($other, 'student');
        $other->insert('feedback', ['student_id' => $otherStudent->id, 'body' => 'Private other university feedback']);
        $id = $this->tenant->insert('feedback', ['student_id' => $this->student->id, 'body' => 'الباص تأخر', 'bus_id' => $this->bus]);

        Http::fakeSequence()->push(['message' => ['content' => '{"category":"delay","urgency":"normal","sentiment":"negative"}']])
            ->push(['message' => ['content' => '{"ar":"ذكر طالب تأخر الباص","en":"One student reported a delay"}']]);
        AnalyzeFeedback::dispatchSync($this->tenant->id, $id);
        SummarizeFeedback::dispatchSync($this->tenant->id, today()->toDateString());
        $this->assertDatabaseHas('feedback', ['id' => $id, 'category' => 'delay']);
        $this->assertDatabaseHas('summaries', ['university_id' => $this->tenant->id, 'sample_size' => 1]);
        $this->assertDatabaseHas('ai_usage', ['university_id' => $this->tenant->id, 'requests' => 2]);
        Http::assertNotSent(fn ($request) => str_contains($request->body(), 'Private other university feedback'));
        Http::assertNotSent(fn ($request) => str_contains($request->body(), $this->student->email));
    }

    public function test_student_invitation_uses_its_assigned_email_once(): void
    {
        $email = 'new-student@campus.test';
        $this->actingAs($this->admin)->post('/admin/invite', ['email' => $email, 'role' => 'student'])->assertRedirect();
        parse_str(parse_url(session('invitation'), PHP_URL_QUERY), $params);
        $this->post('/logout');
        $fields = ['code' => $params['code'], 'name' => 'Invited student', 'password' => 'a-strong-password', 'password_confirmation' => 'a-strong-password'];
        $this->post('/join', $fields + ['email' => 'wrong@campus.test'])->assertSessionHasErrors('code');
        $this->post('/join', $fields + ['email' => $email])->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('users', ['email' => $email, 'role' => 'student', 'university_id' => $this->tenant->id]);
        $this->post('/logout');
        $this->post('/join', $fields + ['email' => 'another@campus.test'])->assertSessionHasErrors('code');
    }

    public function test_owner_can_record_a_subscription_payment_without_duplicate_renewals(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin']);
        $startingRenewal = Carbon::parse($this->tenant->university()->renews_at);
        $data = [
            'status' => 'active', 'plan_id' => $this->tenant->plan()->id,
            'payment_months' => 1, 'receipt_nonce' => Str::uuid()->toString(),
        ];
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->actingAs($owner)->post('/platform/universities/'.$this->tenant->id, $data)->assertRedirect();
        }
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame($startingRenewal->addMonthNoOverflow()->toDateTimeString(), $this->tenant->university()->renews_at);
    }

    public function test_csv_pass_import_rejects_external_students_without_partial_grants(): void
    {
        $externalStudent = $this->person($this->university('Other university'), 'student');
        $upload = UploadedFile::fake()->createWithContent(
            'passes.csv', "email\n{$this->student->email}\n{$externalStudent->email}\n"
        );
        $this->actingAs($this->admin)->post('/admin/passes/import', ['semester_id' => $this->semester, 'file' => $upload])
            ->assertSessionHasErrors('file');
        $this->assertDatabaseCount('passes', 0);
        $this->get('/admin/passes')->assertOk();
        $upload = UploadedFile::fake()->createWithContent('passes.csv', "email\n{$this->student->email}\n");
        $this->post('/admin/passes/import', ['semester_id' => $this->semester, 'file' => $upload])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('passes', ['student_id' => $this->student->id, 'status' => 'active']);
    }

    public function test_weather_preview_and_campus_alerts_use_the_saved_tenant_location(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response([
            'current' => ['weather_code' => 95, 'temperature_2m' => 12, 'wind_gusts_10m' => 60, 'time' => '2026-11-26T10:00'],
            'hourly' => ['time' => ['2026-11-26T11:00'], 'weather_code' => [65], 'visibility' => [500]],
        ])]);
        $point = ['lat' => 32.012, 'lng' => 35.876];
        $this->actingAs($this->student)->postJson('/admin/weather/preview', $point)->assertForbidden();
        $this->actingAs($this->admin)->postJson('/admin/weather/preview', $point)
            ->assertOk()->assertJsonPath('weather.alerts.0.kind', 'thunder')
            ->assertJsonPath('weather.alerts.2.time', '2026-11-26T11:00');
        $this->post('/admin/weather/location', $point + ['name' => 'North Campus'])->assertRedirect();
        $this->assertDatabaseHas('universities', ['id' => $this->tenant->id, 'weather_location' => 'North Campus']);
        $this->actingAs($this->student)->getJson('/weather')->assertOk()
            ->assertJsonPath('label', 'North Campus')->assertJsonPath('weather.temperature', 12);
        $this->actingAs($this->driver)->getJson('/weather')->assertOk()->assertJsonCount(4, 'weather.alerts');
        Http::assertSentCount(1);
    }

    public function test_declined_demo_checkout_can_be_retried_without_granting_a_pass_early(): void
    {
        $this->actingAs($this->student);
        $checkout = $this->post('/student/passes', ['semester_id' => $this->semester])
            ->assertRedirect()->headers->get('Location');
        $this->get($checkout)->assertOk()->assertSee('4242 4242 4242 4242');
        $this->post($checkout, ['scenario' => 'decline'])->assertSessionHasErrors('payment');
        $this->assertDatabaseHas('payments', ['status' => 'failed']);
        $this->assertDatabaseCount('passes', 0);

        $retry = $this->post('/student/passes', ['semester_id' => $this->semester])
            ->assertRedirect()->headers->get('Location');
        $this->assertNotSame($checkout, $retry);
        $this->post($retry, ['scenario' => 'approve'])->assertRedirect(route('student.passes'));
        $this->assertDatabaseCount('passes', 1);
    }

    public function test_api_bearer_tokens_authenticate_without_accept_headers_and_are_revoked_on_logout(): void
    {
        $this->get('/api/v1/me')->assertUnauthorized()->assertJsonStructure(['message']);
        $token = $this->apiToken($this->admin);
        $this->assertDatabaseHas('personal_access_tokens', ['token' => hash('sha256', explode('|', $token, 2)[1])]);

        $this->bearer($token)->get('/api/v1/me')->assertOk()->assertJsonPath('data.email', $this->admin->email)
            ->assertJsonMissingPath('data.password');
        $this->bearer($token)->patchJson('/api/v1/me', ['phone' => '+962 6 555 0100'])
            ->assertOk()->assertJsonPath('data.phone', '+962 6 555 0100');
        $this->bearer($token)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->bearer($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_api_fleet_crud_enforces_roles_tenants_and_references(): void
    {
        $otherUniversity = $this->university('Other campus');
        $otherAdmin = $this->person($otherUniversity, 'admin');
        $admin = $this->apiToken($this->admin);
        $other = $this->apiToken($otherAdmin);
        $student = $this->apiToken($this->student);

        $route = ['name' => 'API route', 'stops' => [
            ['name' => 'Start', 'lat' => 31.9, 'lng' => 35.8],
            ['name' => 'Finish', 'lat' => 32.0, 'lng' => 35.9],
        ]];
        $created = $this->bearer($admin)->postJson('/api/v1/admin/routes', $route)->assertCreated();
        $routeId = $created->json('data.id');
        $this->bearer($admin)->getJson('/api/v1/admin/routes?per_page=1')->assertJsonCount(1, 'data')->assertJsonPath('total', 2);
        $this->bearer($admin)->getJson('/api/v1/admin/routes/'.$routeId)->assertOk()->assertJsonPath('data.stops.0.name', 'Start');
        $this->bearer($other)->getJson('/api/v1/admin/routes/'.$routeId)->assertNotFound();
        $this->bearer($other)->deleteJson('/api/v1/admin/routes/'.$routeId)->assertNotFound();
        $this->bearer($student)->postJson('/api/v1/admin/routes', $route)->assertForbidden();

        $newBus = ['name' => 'Test bus', 'capacity' => 18, 'bus_route_id' => $routeId];
        $busId = $this->bearer($admin)->postJson('/api/v1/admin/buses', $newBus)->assertCreated()->json('data.id');
        $this->bearer($admin)->deleteJson('/api/v1/admin/routes/'.$routeId)->assertConflict();
        $newBus['capacity'] = 25;
        $this->bearer($admin)->putJson('/api/v1/admin/buses/'.$busId, $newBus)->assertOk()->assertJsonPath('data.capacity', 25);
        $this->bearer($admin)->deleteJson('/api/v1/admin/buses/'.$busId)->assertNoContent();
        $this->bearer($admin)->deleteJson('/api/v1/admin/routes/'.$routeId)->assertNoContent();
        $this->bearer($admin)->getJson('/api/v1/admin/drivers')->assertOk()->assertJsonMissingPath('rows.data.0.password');
    }

    public function test_api_student_checkout_and_driver_trip_keep_qr_and_tracking_scoped(): void
    {
        $student = $this->apiToken($this->student);
        $driver = $this->apiToken($this->driver);
        $this->bearer($student)->getJson('/api/v1/tracking/buses')->assertForbidden();
        $payment = $this->bearer($student)->postJson('/api/v1/student/checkout', ['semester_id' => $this->semester])
            ->assertOk()->json('data');
        $this->bearer($student)->getJson($payment['checkout_url'])->assertOk()->assertJsonPath('data.status', 'pending');
        $pass = $this->bearer($student)->postJson('/api/v1/student/checkout/'.$payment['reference'].'/confirm', ['scenario' => 'approve'])
            ->assertOk()->assertJsonPath('data.status', 'paid')->json('data');
        $this->bearer($student)->get($pass['qr_url'])->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->bearer($student)->getJson('/api/v1/student/passes')->assertOk()->assertJsonMissingPath('data.0.qr_token');
        $this->bearer($driver)->getJson('/api/v1/driver/dashboard')->assertOk()->assertJsonPath('bus.name', 'Bus 01');
        $this->bearer($driver)->post('/api/v1/driver/trips')->assertCreated();
        $this->bearer($driver)->putJson('/api/v1/driver/trips/current/location', ['lat' => 32, 'lng' => 35.8, 'speed_kmh' => 25])->assertNoContent();
        $this->bearer($student)->getJson('/api/v1/tracking/buses/'.$this->bus.'/eta?stop_index=0')->assertOk()->assertJsonPath('data.minutes', 0);
        $this->bearer($student)->getJson('/api/v1/tracking/buses?bus='.$this->bus)->assertOk()->assertJsonPath('selected.stops.0.name', 'Gate');
        $this->bearer($student)->putJson('/api/v1/student/wait', ['bus_id' => $this->bus, 'lat' => 32, 'lng' => 35.8, 'consent' => true])->assertNoContent();
        $this->bearer($driver)->getJson('/api/v1/tracking/buses')->assertOk()->assertJsonPath('waits.total', 1);
        $code = $this->tenant->table('passes')->where('id', $pass['pass_id'])->value('qr_token');
        $this->bearer($driver)->postJson('/api/v1/driver/trips/current/boardings', ['code' => 'BT:'.$code])->assertNoContent();
        $this->bearer($driver)->delete('/api/v1/driver/trips/current')->assertNoContent();
        $this->bearer($driver)->getJson('/api/v1/driver/trips')->assertOk()->assertJsonPath('data.0.riders', 1);
    }

    public function test_api_invitation_and_disable_control_token_access(): void
    {
        $admin = $this->apiToken($this->admin);
        $invite = $this->bearer($admin)->postJson('/api/v1/admin/invitations', ['email' => 'new-driver@campus.test', 'role' => 'driver'])
            ->assertCreated()->json('data');
        $this->bearer($admin)->getJson('/api/v1/admin/invitations')->assertOk()->assertJsonMissingPath('data.0.token_hash');
        $this->app['auth']->forgetGuards();
        $joined = $this->postJson('/api/v1/auth/accept-invitation', [
            'code' => $invite['code'], 'email' => $invite['email'], 'name' => 'New driver',
            'password' => 'demo-driver-password', 'password_confirmation' => 'demo-driver-password',
        ])->assertCreated()->assertJsonPath('user.role', 'driver')->json();
        $this->bearer($joined['access_token'])->getJson('/api/v1/me')->assertOk();
        $this->bearer($admin)->patchJson('/api/v1/admin/accounts/'.$joined['user']['id'], ['enabled' => false])->assertNoContent();
        $this->bearer($joined['access_token'])->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_api_owner_can_change_plans_but_cannot_remove_an_assigned_plan(): void
    {
        $owner = $this->apiToken(User::factory()->create(['role' => 'super_admin']));
        $this->bearer($owner)->getJson('/api/v1/platform/universities/'.$this->tenant->id)->assertOk()
            ->assertJsonPath('data.name', 'Test University');
        $this->bearer($owner)->deleteJson('/api/v1/platform/plans/'.$this->tenant->plan()->id)->assertConflict();
        $plan = ['name' => 'API tier', 'bus_limit' => 3, 'student_limit' => 100, 'ai_limit' => 20, 'monthly_fils' => 1000];
        $created = $this->bearer($owner)->postJson('/api/v1/platform/plans', $plan)->assertCreated()->json('data.id');
        $plan['bus_limit'] = 5;
        $this->bearer($owner)->putJson('/api/v1/platform/plans/'.$created, $plan)->assertOk()->assertJsonPath('data.bus_limit', 5);
        $this->bearer($owner)->deleteJson('/api/v1/platform/plans/'.$created)->assertNoContent();
    }

    private function apiToken(User $user): string
    {
        $this->app['auth']->forgetGuards();

        return $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password', 'device_name' => 'API test'])
            ->assertOk()->assertJsonPath('token_type', 'Bearer')->json('access_token');
    }

    private function bearer(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    private function university(string $name): Tenant
    {
        return new Tenant(DB::table('universities')->insertGetId([
            'name' => $name, 'plan_id' => DB::table('plans')->where('name', 'Growth')->value('id'),
            'status' => 'active', 'renews_at' => now()->addMonth(),
        ]));
    }

    private function person(Tenant $tenant, string $role): User
    {
        return User::factory()->create(['role' => $role, 'university_id' => $tenant->id,
            'email' => Str::lower(Str::random(10)).'@example.test']);
    }
}

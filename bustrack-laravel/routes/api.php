<?php

use App\Http\Controllers\AccountController as Account;
use App\Http\Controllers\AdminController as Admin;
use App\Http\Controllers\Api\AuthController as Authentication;
use App\Http\Controllers\Api\FleetController as Fleet;
use App\Http\Controllers\Api\PlanController as Plan;
use App\Http\Controllers\Api\StudentController as Student;
use App\Http\Controllers\BillingController as Billing;
use App\Http\Controllers\PlatformController as Platform;
use App\Http\Controllers\TrackingController as Tracking;
use App\Http\Controllers\WeatherController as Weather;
use App\Jobs\SummarizeFeedback;
use Illuminate\Broadcasting\BroadcastController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/', fn () => ['service' => 'BusTrack', 'version' => 'v1', 'authentication' => 'Bearer']);
    Route::get('/plans', [Plan::class, 'index'])->middleware('throttle:60,1,api-plans:');
    Route::prefix('auth')->middleware('throttle:8,1,api-auth:')->group(function () {
        Route::post('/login', [Authentication::class, 'login']);
        Route::post('/register-university', [Account::class, 'registerUniversity']);
        Route::post('/accept-invitation', [Account::class, 'accept']);
        Route::post('/forgot-password', [Account::class, 'forgot']);
        Route::post('/reset-password', [Account::class, 'reset']);
    });

    Route::middleware(['auth:sanctum', 'role:super_admin,admin,driver,student'])->group(function () {
        Route::get('/me', [Authentication::class, 'me']);
        Route::patch('/me', [Account::class, 'profile']);
        Route::put('/me/password', [Authentication::class, 'updatePassword'])->middleware('throttle:6,1,api-password:');
        Route::post('/auth/logout', [Authentication::class, 'logout']);
        Route::get('/auth/tokens', [Authentication::class, 'tokens']);
        Route::delete('/auth/tokens/{id}', [Authentication::class, 'revoke'])->whereNumber('id');
        Route::post('/broadcasting/auth', [BroadcastController::class, 'authenticate'])
            ->middleware('throttle:60,1,api-broadcast:');
        Route::get('/weather', [Weather::class, 'current'])->middleware('throttle:60,1,api-weather:');
        Route::get('/tracking/buses/{id}/eta', [Tracking::class, 'arrival'])->whereNumber('id')
            ->middleware(['role:admin,driver,student', 'throttle:120,1,api-eta:']);
        Route::get('/tracking/buses', [Tracking::class, 'buses'])
            ->middleware(['role:admin,driver,student', 'throttle:120,1,api-live:']);

        Route::prefix('admin')->middleware('role:admin')->group(function () {
            Route::get('/{resource}', [Fleet::class, 'index'])->whereIn('resource', ['buses', 'routes', 'schedules', 'semesters']);
            Route::post('/{resource}', [Fleet::class, 'store'])->whereIn('resource', ['buses', 'routes', 'schedules', 'semesters']);
            Route::get('/{resource}/{id}', [Fleet::class, 'show'])->whereIn('resource', ['buses', 'routes', 'schedules', 'semesters'])
                ->whereNumber('id')->name('api.fleet.show');
            Route::put('/{resource}/{id}', [Fleet::class, 'update'])->whereIn('resource', ['buses', 'routes', 'schedules', 'semesters'])->whereNumber('id');
            Route::delete('/{resource}/{id}', [Fleet::class, 'destroy'])->whereIn('resource', ['buses', 'routes', 'schedules', 'semesters'])->whereNumber('id');

            Route::get('/{section}', [Admin::class, 'page'])->whereIn('section', ['overview', 'drivers', 'students', 'passes', 'feedback', 'billing', 'settings']);
            Route::patch('/settings', fn (Request $request, Admin $admin, App\Support\Fleet $fleet) => $admin->save($request, 'settings', $fleet));
            Route::get('/options/{kind}', [Admin::class, 'options']);
            Route::get('/invitations', [Admin::class, 'listInvitations']);
            Route::delete('/invitations/{id}', [Admin::class, 'revokeInvitation'])->whereNumber('id');
            Route::get('/accounts/{id}', [Admin::class, 'showAccount'])->whereNumber('id');
            Route::post('/invitations', [Admin::class, 'invite'])->middleware('throttle:30,1,api-invite:');
            Route::patch('/accounts/{id}', [Admin::class, 'account'])->whereNumber('id');
            Route::post('/passes', [Admin::class, 'pass']);
            Route::post('/passes/import', [Admin::class, 'import'])->middleware('throttle:5,1,api-import:');
            Route::delete('/passes/{id}', [Admin::class, 'revoke'])->whereNumber('id');
            Route::get('/feedback/{id}', [Admin::class, 'showFeedback'])->whereNumber('id');
            Route::patch('/feedback/{id}/review', [Admin::class, 'review'])->whereNumber('id');
            Route::post('/feedback/summary', function (Request $request) {
                $tenant = $request->user()->tenant();
                abort_unless($tenant->operational() && $tenant->plan()->ai_limit, 403);
                SummarizeFeedback::dispatch($tenant->id, today()->toDateString(), true);

                return response()->json(['status' => 'queued'], 202);
            })->middleware('throttle:3,1,api-summary:');
            Route::post('/weather/preview', [Weather::class, 'preview'])->middleware('throttle:30,1,api-weather-preview:');
            Route::put('/weather/location', [Weather::class, 'update']);
        });

        Route::prefix('driver')->middleware('role:driver')->group(function () {
            Route::get('/dashboard', [Tracking::class, 'driver']);
            Route::get('/trips', [Tracking::class, 'driverTrips']);
            Route::post('/trips', [Tracking::class, 'start']);
            Route::delete('/trips/current', [Tracking::class, 'end']);
            Route::put('/trips/current/location', [Tracking::class, 'location'])->middleware('throttle:30,1,api-location:');
            Route::post('/trips/current/boardings', [Tracking::class, 'board'])->middleware('throttle:60,1,api-board:');
        });

        Route::prefix('student')->middleware('role:student')->group(function () {
            Route::get('/semesters', [Student::class, 'semesters']);
            Route::get('/passes', [Student::class, 'passes']);
            Route::get('/passes/{id}/qr', [Billing::class, 'print'])->whereNumber('id')->name('api.student.qr');
            Route::get('/payments', [Student::class, 'payments']);
            Route::post('/checkout', [Billing::class, 'purchase'])->middleware('throttle:10,1,api-checkout:');
            Route::get('/checkout/{reference}', [Billing::class, 'checkout'])->whereUuid('reference')->name('api.checkout.show');
            Route::post('/checkout/{reference}/confirm', [Billing::class, 'confirm'])->whereUuid('reference')
                ->middleware('throttle:10,1,api-confirm:')->name('api.checkout.confirm');
            Route::get('/wait', [Student::class, 'wait']);
            Route::put('/wait', [Tracking::class, 'wait'])->middleware('throttle:10,1,api-wait:');
            Route::delete('/wait', [Tracking::class, 'cancelWait']);
            Route::get('/feedback', [Student::class, 'feedback']);
            Route::post('/feedback', [Tracking::class, 'feedback'])->middleware('throttle:5,1,api-feedback:');
        });

        Route::prefix('platform')->middleware('role:super_admin')->group(function () {
            Route::get('/universities', [Platform::class, 'index']);
            Route::get('/universities/{id}', [Platform::class, 'show'])->whereNumber('id');
            Route::get('/universities/{id}/payments', [Platform::class, 'payments'])->whereNumber('id');
            Route::put('/universities/{id}', [Platform::class, 'update'])->whereNumber('id');
            Route::get('/plans/{id}', [Plan::class, 'show'])->whereNumber('id');
            Route::post('/plans', [Plan::class, 'store']);
            Route::put('/plans/{id}', [Plan::class, 'update'])->whereNumber('id');
            Route::delete('/plans/{id}', [Plan::class, 'destroy'])->whereNumber('id');
        });
    });
});

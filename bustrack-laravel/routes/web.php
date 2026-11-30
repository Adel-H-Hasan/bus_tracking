<?php

use App\Http\Controllers\AccountController as Account;
use App\Http\Controllers\AdminController as Admin;
use App\Http\Controllers\BillingController as Billing;
use App\Http\Controllers\PlatformController as Platform;
use App\Http\Controllers\TrackingController as Tracking;
use App\Http\Controllers\WeatherController as Weather;
use App\Jobs\SummarizeFeedback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('home');
Route::view('/privacy', 'privacy')->name('privacy');
Route::post('/locale/{locale}', function (Request $request, string $locale) {
    abort_unless(in_array($locale, ['ar', 'en'], true), 404);
    $request->session()->put('locale', $locale);

    return back();
})->name('locale');

Route::middleware('guest')->group(function () {
    Route::get('/login', fn () => view('auth', ['mode' => 'login']))->name('login');
    Route::post('/login', [Account::class, 'login'])->middleware('throttle:8,1')->name('login.submit');
    Route::get('/universities/register', fn () => view('auth', [
        'mode' => 'register', 'plans' => DB::table('plans')->orderBy('monthly_fils')->get(),
    ]))->name('university.register');
    Route::post('/universities/register', [Account::class, 'registerUniversity'])->middleware('throttle:5,1')->name('university.store');
    Route::get('/join', fn () => view('auth', ['mode' => 'join']))->name('invite.form');
    Route::post('/join', [Account::class, 'accept'])->middleware('throttle:8,1')->name('invite.accept');
    Route::get('/forgot-password', fn () => view('auth', ['mode' => 'forgot']))->name('password.request');
    Route::post('/forgot-password', [Account::class, 'forgot'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', fn ($token) => view('auth', ['mode' => 'reset', 'token' => $token]))->name('password.reset');
    Route::post('/reset-password', [Account::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});
Route::post('/stripe/webhook', [Billing::class, 'webhook'])->name('stripe.webhook');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [Account::class, 'logout'])->name('logout');
    Route::get('/dashboard', fn (Request $r) => redirect()->route(match ($r->user()->role) {
        'super_admin' => 'platform', 'admin' => 'admin.page', 'driver' => 'driver.home', 'student' => 'student.home',
        default => abort(403),
    }))->name('dashboard');
    Route::middleware('role:super_admin,admin,driver,student')->group(function () {
        Route::view('/profile', 'profile')->name('profile');
        Route::post('/profile', [Account::class, 'profile'])->name('profile.update');
    });
    Route::get('/weather', [Weather::class, 'current'])
        ->middleware(['role:super_admin,admin,driver,student', 'throttle:60,1,weather:'])->name('weather.current');
    Route::get('/live/buses', [Tracking::class, 'buses'])->middleware(['role:student,admin,driver', 'throttle:120,1,live-feed:'])->name('live.buses');
    Route::middleware('role:super_admin')->prefix('platform')->group(function () {
        Route::get('/', [Platform::class, 'index'])->name('platform');
        Route::post('/universities/{id}', [Platform::class, 'update'])->whereNumber('id')->name('platform.update');
    });
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::post('/weather/preview', [Weather::class, 'preview'])->middleware('throttle:30,1,weather-preview:')->name('weather.preview');
        Route::post('/weather/location', [Weather::class, 'update'])->name('weather.location');
        Route::get('/options/{kind}', [Admin::class, 'options'])->name('admin.options');
        Route::post('/invite', [Admin::class, 'invite'])->middleware('throttle:30,1')->name('admin.invite');
        Route::post('/account/{id}', [Admin::class, 'account'])->whereNumber('id')->name('admin.account');
        Route::post('/passes/import', [Admin::class, 'import'])->middleware('throttle:5,1')->name('admin.import');
        Route::post('/passes/grant', [Admin::class, 'pass'])->name('admin.grant');
        Route::post('/passes/{id}/revoke', [Admin::class, 'revoke'])->whereNumber('id')->name('admin.revoke');
        Route::post('/feedback/{id}/review', [Admin::class, 'review'])->whereNumber('id')->name('admin.review');
        Route::post('/feedback/summary', function (Request $request) {
            $t = $request->user()->tenant();
            abort_unless($t->operational() && $t->plan()->ai_limit, 403);
            SummarizeFeedback::dispatch($t->id, today()->toDateString(), true);

            return back()->with('status', __('Summary requested. Refresh after the queue has processed it.'));
        })->middleware('throttle:3,1')->name('admin.summary');
        Route::get('/{section}/{id}/edit', [Admin::class, 'edit'])->whereNumber('id')->name('admin.edit');
        Route::post('/{section}', [Admin::class, 'save'])->name('admin.save');
        Route::get('/{section?}', [Admin::class, 'page'])->name('admin.page');
    });
    Route::middleware('role:driver')->prefix('driver')->group(function () {
        Route::get('/', [Tracking::class, 'driver'])->name('driver.home');
        Route::post('/start', [Tracking::class, 'start'])->name('driver.start');
        Route::post('/end', [Tracking::class, 'end'])->name('driver.end');
        Route::post('/location', [Tracking::class, 'location'])->middleware('throttle:30,1,driver-location:')->name('driver.location');
        Route::post('/board', [Tracking::class, 'board'])->middleware('throttle:60,1,boarding:')->name('driver.board');
    });
    Route::middleware('role:student')->prefix('student')->group(function () {
        Route::get('/', [Tracking::class, 'student'])->name('student.home');
        Route::get('/schedule', [Tracking::class, 'studentSchedule'])->name('student.schedule');
        Route::get('/history', [Tracking::class, 'studentHistory'])->name('student.history');
        Route::get('/feedback', [Tracking::class, 'studentFeedback'])->name('student.feedback.index');
        Route::get('/passes', [Billing::class, 'passes'])->name('student.passes');
        Route::post('/passes', [Billing::class, 'purchase'])->middleware('throttle:10,1')->name('student.purchase');
        Route::get('/passes/{id}/print', [Billing::class, 'print'])->whereNumber('id')->name('student.print');
        Route::get('/checkout/{reference}', [Billing::class, 'checkout'])->name('checkout.show');
        Route::post('/checkout/{reference}', [Billing::class, 'confirm'])->middleware('throttle:10,1')->name('checkout.confirm');
        Route::post('/wait', [Tracking::class, 'wait'])->middleware('throttle:10,1,student-wait:')->name('student.wait');
        Route::delete('/wait', [Tracking::class, 'cancelWait'])->name('student.cancel');
        Route::post('/feedback', [Tracking::class, 'feedback'])->middleware('throttle:5,1,student-feedback:')->name('student.feedback');
    });
});

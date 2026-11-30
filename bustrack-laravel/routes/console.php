<?php

use App\Jobs\SummarizeFeedback;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('bustrack:maintenance', function () {
    DB::table('waits')->where('expires_at', '<=', now())->delete();
    DB::table('trip_locations')->where('created_at', '<', now()->subDays(30))->delete();
    DB::table('payments')->where('status', 'pending')->where('provider', 'sandbox')->where('expires_at', '<=', now())
        ->update(['status' => 'expired', 'updated_at' => now()]);
    DB::table('passes')->where('status', 'active')->whereIn('semester_id', DB::table('semesters')
        ->whereDate('ends_on', '<', today()->toDateString())->select('id'))->update(['status' => 'expired', 'updated_at' => now()]);
    DB::table('universities')->whereIn('status', ['active', 'trial'])->where('renews_at', '<=', now())
        ->update(['status' => 'past_due', 'updated_at' => now()]);
});
Artisan::command('bustrack:summaries', function () {
    $period = today()->subDay()->toDateString();
    DB::table('universities')->whereIn('status', ['trial', 'active'])->where('renews_at', '>', now())
        ->whereIn('id', DB::table('feedback')->whereDate('created_at', $period)->select('university_id'))
        ->orderBy('id')->chunkById(100, function ($universities) use ($period) {
            foreach ($universities as $university) {
                SummarizeFeedback::dispatch($university->id, $period);
            }
        });
});
Artisan::command('bustrack:remind', function () {
    DB::table('passes as p')->join('semesters as s', 's.id', '=', 'p.semester_id')->join('users as u', 'u.id', '=', 'p.student_id')
        ->where('p.status', 'active')->whereNull('p.reminded_at')->where('u.enabled', true)
        ->whereBetween('s.ends_on', [today()->toDateString(), today()->addDays(7)->toDateString()])
        ->select('p.id', 'u.email', 's.ends_on')->chunkById(100, function ($passes) {
            foreach ($passes as $pass) {
                Mail::raw("BusTrack: ينتهي اشتراكك / Your pass ends on {$pass->ends_on}.\n".route('student.passes'),
                    fn ($mail) => $mail->to($pass->email)->subject('BusTrack · Semester pass reminder'));
                DB::table('passes')->where('id', $pass->id)->update(['reminded_at' => now()]);
            }
        }, 'p.id', 'id');
});
Artisan::command('bustrack:backup', function () {
    if (DB::connection()->getDriverName() !== 'sqlite') {
        return;
    }
    $directory = storage_path('app/private/backups');
    File::ensureDirectoryExists($directory);
    $path = $directory.DIRECTORY_SEPARATOR.'bustrack-'.today()->toDateString().'.sqlite';
    if (! is_file($path)) {
        $database = DB::connection()->getPdo();
        $temporary = $path.'.'.Str::random(8).'.tmp';
        try {
            $database->exec('VACUUM INTO '.$database->quote($temporary));
            if (! rename($temporary, $path)) {
                throw new RuntimeException('Could not finalize the SQLite backup.');
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }
    foreach (glob($directory.DIRECTORY_SEPARATOR.'bustrack-*.sqlite') ?: [] as $backup) {
        if (filemtime($backup) < now()->subDays(7)->timestamp) {
            unlink($backup);
        }
    }
});
Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('bustrack:backup')->dailyAt('01:05')->withoutOverlapping();
Schedule::command('bustrack:maintenance')->everyMinute()->withoutOverlapping();
Schedule::command('bustrack:summaries')->dailyAt('00:15')->withoutOverlapping();
Schedule::command('bustrack:remind')->dailyAt('09:00')->withoutOverlapping();

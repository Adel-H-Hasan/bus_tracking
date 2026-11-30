<?php

$root = dirname(__DIR__);
chdir($root);

if (! is_file('.env') && ! copy('.env.example', '.env')) {
    fwrite(STDERR, "Could not create .env.\n");
    exit(1);
}

$configuration = file_get_contents('.env');
if (preg_match('/^APP_ENV=local\r?$/m', $configuration)
    && preg_match('/^REVERB_APP_SECRET=\r?$/m', $configuration)) {
    $configuration = preg_replace('/^REVERB_APP_SECRET=/m', 'REVERB_APP_SECRET='.bin2hex(random_bytes(24)), $configuration);
    file_put_contents('.env', $configuration, LOCK_EX);
}

if (preg_match('/^APP_KEY=\r?$/m', $configuration)) {
    passthru(escapeshellarg(PHP_BINARY).' artisan key:generate', $code);
    if ($code !== 0) {
        exit($code);
    }
}

if (preg_match('/^DB_CONNECTION=sqlite\r?$/m', $configuration)
    && ! preg_match('/^DB_DATABASE=.+/m', $configuration)
    && ! is_file('database/database.sqlite')) {
    touch('database/database.sqlite');
}

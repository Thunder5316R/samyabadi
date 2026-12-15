<?php

use App\Services\PostWorkflow;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('posts:publish-due', function (PostWorkflow $flow) {
    $this->info('Published: '.$flow->publishDue());
})->purpose('Publish scheduled posts whose time has come');

Schedule::command('posts:publish-due')->everyMinute()->withoutOverlapping();
Schedule::command('ai-news:discover')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('ai-news:autopilot')->everyThirtyMinutes()->withoutOverlapping();

// Reset a staff password from the server terminal (input is hidden, never stored in .env or shell history).
Artisan::command('admin:password {email}', function (string $email) {
    $user = \App\Models\User::where('email', $email)->first();
    if (! $user) {
        $this->error('No user with that email.');

        return 1;
    }
    $pw = (string) $this->secret('New password (min 12 characters)');
    if (strlen($pw) < 12 || $pw !== (string) $this->secret('Repeat password')) {
        $this->error('Passwords must match and be at least 12 characters.');

        return 1;
    }
    $user->forceFill(['password' => $pw, 'is_active' => true])->save();
    \App\Models\TrustedDevice::where('user_id', $user->id)->delete();
    \App\Models\SecurityLog::record('auth.password_reset_cli', $user, [], 'warn');
    $this->info('Password updated. Old trusted devices were removed.');
})->purpose('Reset a staff member\'s password');

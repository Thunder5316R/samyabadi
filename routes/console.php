<?php

use App\Services\PostWorkflow;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('posts:publish-due', function (PostWorkflow $flow) {
    $this->info('Published: '.$flow->publishDue());
})->purpose('Publish scheduled posts whose time has come');

Schedule::command('posts:publish-due')->everyMinute()->withoutOverlapping();

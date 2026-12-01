<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('events:remind')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('leaderboard:award')->weeklyOn(1, '0:05')->withoutOverlapping();
Schedule::command('hotel:sample-online')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('guests:expire')->everyMinute()->withoutOverlapping();

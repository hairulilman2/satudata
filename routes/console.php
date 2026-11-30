<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('collection-tasks:report-expired')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('dw:load --trigger=jadwal')
    ->dailyAt('01:30')
    ->withoutOverlapping();

<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('tokens:prune-stale --days=30')
          ->dailyAt('02:00')
          ->withoutOverlapping();

Schedule::command('digest:send-weekly')
    ->weeklyOn(1, '08:00')
    ->withoutOverlapping();
    
Schedule::command('qa:prune-orphans')->weekly();    

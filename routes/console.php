<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sarcini zilnice (pe server rulează prin cron: * * * * * php artisan schedule:run)
Schedule::command('vizite:sync-varstnici')->dailyAt('02:00');
Schedule::command('vizite:mementouri')->dailyAt('18:00');

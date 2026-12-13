<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// One light call checks the game version; the full download only happens when it changed.
Schedule::command('catalog:sync')->dailyAt('05:00')->withoutOverlapping();

// Soft-deleted characters and sets are kept 30 days, then removed for good.
Schedule::command('trash:purge')->dailyAt('04:30')->withoutOverlapping();

<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Seat holds must come back even when nobody opens the page, so the scheduler runs the
| release every minute. The booking screen also releases the holds of the trip it shows,
| which keeps a shared-hosting install correct without cron.
*/
Illuminate\Support\Facades\Schedule::command('waygo:expire-holds')->everyMinute()->withoutOverlapping();

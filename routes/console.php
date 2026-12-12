<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('fx:sync-rates')->everyThirtyMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('fx:health-check')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('fx:prune-rate-snapshots')->dailyAt('03:30');
Schedule::command('proxies:sync-usage')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('proxies:process-lifecycle')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('registration:prune-attempts')->dailyAt('03:45');
Schedule::command('login:prune-attempts')->dailyAt('03:50');
Schedule::command('marketplace:release-expired-orders')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('p2p:expire-orders')->everyMinute()->withoutOverlapping();
Schedule::command('giftcards:release-delivered-orders')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('boost:sync-orders')->everyMinute()->withoutOverlapping(5)->onOneServer();
Schedule::command('boost:sync-catalog')->dailyAt('03:30')->withoutOverlapping()->onOneServer();
Schedule::command('numbers:process')->everyMinute()->withoutOverlapping()->onOneServer();
Schedule::command('bill:orders:process')->everyMinute()->withoutOverlapping()->onOneServer();
Schedule::command('deposits:reconcile')->everyFiveMinutes()->withoutOverlapping(10)->onOneServer();




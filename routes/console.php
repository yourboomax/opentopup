<?php

use Illuminate\Support\Facades\Schedule;

// Needs a cron entry running "php artisan schedule:run" every minute. Without
// it, unpaid orders still expire the moment someone opens their invoice.
Schedule::command('orders:expire')->everyMinute()->withoutOverlapping();

// Catches supplier results whose webhook never arrived, see RefreshProcessingOrders.
Schedule::command('orders:refresh')->everyMinute()->withoutOverlapping();

// Keeps supplier prices current, so a price rise at Omnisaku never turns
// into failed orders. See fulfillment.sync.schedule.
$catalogSync = config('fulfillment.sync.schedule');

if (filled(config('fulfillment.providers.omnisaku.api_key')) && in_array($catalogSync, ['hourly', 'daily'], true)) {
    Schedule::command('omnisaku:sync --existing')->{$catalogSync}()->withoutOverlapping();
}

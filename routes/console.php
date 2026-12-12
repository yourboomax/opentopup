<?php

use Illuminate\Support\Facades\Schedule;

// Needs a cron entry running "php artisan schedule:run" every minute. Without
// it, unpaid orders still expire the moment someone opens their invoice.
Schedule::command('orders:expire')->everyMinute()->withoutOverlapping();

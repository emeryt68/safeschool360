<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('outbox:relay')->everyMinute()->withoutOverlapping();
Schedule::command('auth:clear-resets')->everyFifteenMinutes();

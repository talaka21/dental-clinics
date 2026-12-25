<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('appointments:send-reminders')->hourly();
Schedule::command('dentalos:run-scheduled-tasks')->dailyAt('06:00');
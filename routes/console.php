<?php

use Illuminate\Support\Facades\Schedule;

Schedule::useCache('database');

Schedule::command('notifications:dispatch-scheduled')
    ->everyMinute()
    ->withoutOverlapping(5);

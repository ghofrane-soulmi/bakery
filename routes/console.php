<?php

use Illuminate\Support\Facades\Schedule;

// New day, new showcase: yesterday's quantities must not stay on the site.
Schedule::command('oven:reset-stock')->dailyAt('00:01')->withoutOverlapping();

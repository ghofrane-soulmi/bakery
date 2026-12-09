<?php

use Illuminate\Support\Facades\Schedule;

// New day, new showcase: yesterday's quantities must not stay on the site.
Schedule::command('oven:reset-stock')->dailyAt('00:01')->withoutOverlapping();

// Hosted demo only: the oven bakes by itself so the live section is never empty.
Schedule::command('oven:demo-tick')->everyFiveMinutes()->withoutOverlapping()->when(fn () => config('app.demo'));

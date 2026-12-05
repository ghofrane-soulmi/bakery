<?php

use Illuminate\Support\Facades\Route;
use Modules\Oven\Http\Controllers\OvenController;

Route::get('oven', [OvenController::class, 'handleGetOvenState'])
    ->middleware('throttle:60,1')
    ->name('oven.state.show');

<?php

use Illuminate\Support\Facades\Route;
use Modules\CakeRequest\Http\Controllers\CakeRequestController;

Route::get('custom-cake', [CakeRequestController::class, 'handleCreateCakeRequest'])->name('cake-request.requests.create');

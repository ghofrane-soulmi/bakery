<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Http\Controllers\MenuController;

Route::get('menu/{category:slug?}', [MenuController::class, 'handleListProducts'])->name('catalog.products.index');
Route::get('products/{product:slug}', [MenuController::class, 'handleGetProduct'])->name('catalog.products.show');

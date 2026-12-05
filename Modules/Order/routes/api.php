<?php

use Illuminate\Support\Facades\Route;
use Modules\Order\Http\Controllers\OrderController;

// {order} is a hashid, decoded by the controller.
Route::middleware(['auth:sanctum', 'throttle:120,1'])->prefix('orders')->name('order.orders.')->group(function () {
    Route::get('/', [OrderController::class, 'handleListOrders'])->name('index');
    Route::post('/', [OrderController::class, 'handleCreateOrder'])->name('create');
    Route::get('{order}', [OrderController::class, 'handleGetOrder'])->name('show');
    Route::put('{order}', [OrderController::class, 'handleUpdateOrder'])->name('update');
    Route::delete('{order}', [OrderController::class, 'handleDeleteOrder'])->name('delete');
});

<?php

use Illuminate\Support\Facades\Route;
use Modules\Order\Http\Controllers\CheckoutController;

Route::get('cart', [CheckoutController::class, 'handleShowCart'])->name('order.cart.show');
Route::get('checkout', [CheckoutController::class, 'handleShowCheckout'])->name('order.checkout.show');
Route::get('orders/{order:number}/confirmation', [CheckoutController::class, 'handleShowOrderConfirmation'])
    ->middleware('signed')
    ->name('order.orders.confirmation');

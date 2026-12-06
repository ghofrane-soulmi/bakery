<?php

namespace Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Modules\Order\Models\Order;

/** Public click and collect pages. The work happens in the Cart and Checkout Livewire components. */
class CheckoutController extends Controller
{
    /** GET /cart */
    public function handleShowCart(): View
    {
        return view('order::pages.cart');
    }

    /** GET /checkout */
    public function handleShowCheckout(): View
    {
        return view('order::pages.checkout');
    }

    /** GET /orders/{order:number}/confirmation — signed URL, so order numbers can't be enumerated. */
    public function handleShowOrderConfirmation(Order $order): View
    {
        return view('order::pages.confirmation', ['order' => $order->load(['customer', 'items.product'])]);
    }
}

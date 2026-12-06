<?php

namespace Modules\Order\Providers;

use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Order\Livewire\Cart;
use Modules\Order\Livewire\CartButton;
use Modules\Order\Livewire\Checkout;
use Modules\Order\Models\Order;
use Modules\Order\Policies\OrderPolicy;
use Nwidart\Modules\Support\ModuleServiceProvider;

class OrderServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Order';

    protected string $nameLower = 'order';

    protected array $providers = [RouteServiceProvider::class];

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Order::class, OrderPolicy::class);

        Livewire::component('order.cart-button', CartButton::class);
        Livewire::component('order.cart', Cart::class);
        Livewire::component('order.checkout', Checkout::class);
    }
}

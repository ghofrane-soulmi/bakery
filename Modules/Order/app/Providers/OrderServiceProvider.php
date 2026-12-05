<?php

namespace Modules\Order\Providers;

use Illuminate\Support\Facades\Gate;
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
    }
}

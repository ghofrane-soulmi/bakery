<?php

namespace Modules\Catalog\Providers;

use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Catalog\Livewire\ProductAvailability;
use Modules\Catalog\Livewire\ProductCatalog;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Policies\CategoryPolicy;
use Modules\Catalog\Policies\ProductPolicy;
use Nwidart\Modules\Support\ModuleServiceProvider;

class CatalogServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Catalog';

    protected string $nameLower = 'catalog';

    protected array $providers = [RouteServiceProvider::class];

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);

        Livewire::component('catalog.product-catalog', ProductCatalog::class);
        Livewire::component('catalog.product-availability', ProductAvailability::class);
    }
}

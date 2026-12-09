<?php

namespace Modules\Oven\Providers;

use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Oven\Console\DemoTickCommand;
use Modules\Oven\Console\ResetStockCommand;
use Modules\Oven\Livewire\LiveBadge;
use Modules\Oven\Livewire\LiveOven;
use Modules\Oven\Models\Batch;
use Modules\Oven\Policies\BatchPolicy;
use Nwidart\Modules\Support\ModuleServiceProvider;

class OvenServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Oven';

    protected string $nameLower = 'oven';

    protected array $providers = [RouteServiceProvider::class];

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Batch::class, BatchPolicy::class);

        Livewire::component('oven.live-oven', LiveOven::class);
        Livewire::component('oven.live-badge', LiveBadge::class);

        if ($this->app->runningInConsole()) {
            $this->commands([ResetStockCommand::class, DemoTickCommand::class]);
        }
    }
}

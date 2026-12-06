<?php

namespace Modules\CakeRequest\Providers;

use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\CakeRequest\Livewire\CakeRequestForm;
use Modules\CakeRequest\Models\CakeRequest;
use Modules\CakeRequest\Policies\CakeRequestPolicy;
use Nwidart\Modules\Support\ModuleServiceProvider;

class CakeRequestServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'CakeRequest';

    protected string $nameLower = 'cake-request';

    protected array $providers = [RouteServiceProvider::class];

    public function boot(): void
    {
        parent::boot();

        Gate::policy(CakeRequest::class, CakeRequestPolicy::class);

        Livewire::component('cake-request.cake-request-form', CakeRequestForm::class);
    }
}

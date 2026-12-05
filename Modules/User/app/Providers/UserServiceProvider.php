<?php

namespace Modules\User\Providers;

use Illuminate\Support\Facades\Gate;
use Modules\User\Models\User;
use Modules\User\Policies\UserPolicy;
use Nwidart\Modules\Support\ModuleServiceProvider;

class UserServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'User';

    protected string $nameLower = 'user';

    protected array $providers = [RouteServiceProvider::class];

    public function boot(): void
    {
        parent::boot();

        Gate::policy(User::class, UserPolicy::class);
    }
}

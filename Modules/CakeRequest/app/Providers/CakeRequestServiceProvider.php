<?php

namespace Modules\CakeRequest\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;

class CakeRequestServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'CakeRequest';

    protected string $nameLower = 'cake-request';

    protected array $providers = [RouteServiceProvider::class];
}

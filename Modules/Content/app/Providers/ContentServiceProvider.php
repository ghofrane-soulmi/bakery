<?php

namespace Modules\Content\Providers;

use Livewire\Livewire;
use Modules\Content\Livewire\ContactForm;
use Nwidart\Modules\Support\ModuleServiceProvider;

class ContentServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Content';

    protected string $nameLower = 'content';

    protected array $providers = [RouteServiceProvider::class];

    public function boot(): void
    {
        parent::boot();

        Livewire::component('content.contact-form', ContactForm::class);
    }
}

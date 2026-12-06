<?php

namespace Modules\CakeRequest\Filament\Resources\CakeRequests\Pages;

use Filament\Resources\Pages\ViewRecord;
use Modules\CakeRequest\Filament\Resources\CakeRequests\CakeRequestResource;

class ViewCakeRequest extends ViewRecord
{
    protected static string $resource = CakeRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CakeRequestResource::statusAction()->after(fn () => $this->refreshFormData(['status', 'admin_notes'])),
        ];
    }
}

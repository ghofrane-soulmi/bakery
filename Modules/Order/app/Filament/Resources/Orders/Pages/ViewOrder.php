<?php

namespace Modules\Order\Filament\Resources\Orders\Pages;

use Filament\Resources\Pages\ViewRecord;
use Modules\Order\Filament\Resources\Orders\OrderResource;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            OrderResource::advanceAction()->after(fn () => $this->refreshFormData(['status'])),
            OrderResource::cancelAction()->after(fn () => $this->refreshFormData(['status'])),
        ];
    }
}

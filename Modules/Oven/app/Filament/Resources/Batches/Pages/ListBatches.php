<?php

namespace Modules\Oven\Filament\Resources\Batches\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Modules\Oven\Filament\Pages\OvenMode;
use Modules\Oven\Filament\Resources\Batches\BatchResource;

class ListBatches extends ListRecords
{
    protected static string $resource = BatchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('oven-mode')
                ->label('Mode four')
                ->icon(Heroicon::OutlinedDeviceTablet)
                ->color('gray')
                ->url(OvenMode::getUrl()),
            CreateAction::make()->label('Nouvelle fournée'),
        ];
    }
}

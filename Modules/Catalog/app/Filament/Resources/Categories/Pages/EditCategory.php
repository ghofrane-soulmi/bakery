<?php

namespace Modules\Catalog\Filament\Resources\Categories\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Filament\Resources\Categories\CategoryResource;
use Modules\Catalog\Services\CategoryService;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(CategoryService::class)->updateCategory($record->getKey(), $data);
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}

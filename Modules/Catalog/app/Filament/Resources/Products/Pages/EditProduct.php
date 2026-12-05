<?php

namespace Modules\Catalog\Filament\Resources\Products\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Filament\Resources\Products\ProductResource;
use Modules\Catalog\Services\ProductService;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(ProductService::class)->updateProduct($record->getKey(), $data);
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}

<?php

namespace Modules\Catalog\Filament\Resources\Categories\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Filament\Resources\Categories\CategoryResource;
use Modules\Catalog\Services\CategoryService;

class CreateCategory extends CreateRecord
{
    protected static string $resource = CategoryResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(CategoryService::class)->createCategory($data);
    }
}

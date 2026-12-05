<?php

namespace Modules\Oven\Filament\Resources\Batches\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Oven\Filament\Resources\Batches\BatchResource;
use Modules\Oven\Services\BatchService;

class CreateBatch extends CreateRecord
{
    protected static string $resource = BatchResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(BatchService::class)->createBatch($data, auth()->id());
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}

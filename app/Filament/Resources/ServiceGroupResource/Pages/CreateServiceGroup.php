<?php

namespace App\Filament\Resources\ServiceGroupResource\Pages;

use App\Filament\Resources\ServiceGroupResource;
use Filament\Resources\Pages\CreateRecord;

class CreateServiceGroup extends CreateRecord
{
    protected static string $resource = ServiceGroupResource::class;

    protected function afterCreate(): void
    {
        if (\App\Support\Access::isCoordinator()) {
            $this->record->syncNeighbors($this->data['neighbor_ids'] ?? []);
        }
    }
}

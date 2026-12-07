<?php

namespace App\Filament\Resources\VisitGroupResource\Pages;

use App\Filament\Resources\VisitGroupResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateVisitGroup extends CreateRecord
{
    protected static string $resource = VisitGroupResource::class;

    protected function afterCreate(): void
    {
        $this->record->refreshComposition();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

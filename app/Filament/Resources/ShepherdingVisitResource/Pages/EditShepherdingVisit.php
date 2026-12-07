<?php

namespace App\Filament\Resources\ShepherdingVisitResource\Pages;

use App\Filament\Resources\ShepherdingVisitResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditShepherdingVisit extends EditRecord
{
    protected static string $resource = ShepherdingVisitResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

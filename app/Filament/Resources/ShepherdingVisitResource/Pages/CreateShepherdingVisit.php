<?php

namespace App\Filament\Resources\ShepherdingVisitResource\Pages;

use App\Filament\Resources\ShepherdingVisitResource;
use Filament\Resources\Pages\CreateRecord;

class CreateShepherdingVisit extends CreateRecord
{
    protected static string $resource = ShepherdingVisitResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

<?php

namespace App\Filament\Resources\VisiteeResource\Pages;

use App\Filament\Resources\VisiteeResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateVisitee extends CreateRecord
{
    protected static string $resource = VisiteeResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

<?php

namespace App\Filament\Resources\NeedResource\Pages;

use App\Filament\Resources\NeedResource;
use Filament\Resources\Pages\CreateRecord;

class CreateNeed extends CreateRecord
{
    protected static string $resource = NeedResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

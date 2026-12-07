<?php

namespace App\Filament\Resources\VisiteeResource\Pages;

use App\Filament\Resources\VisiteeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditVisitee extends EditRecord
{
    protected static string $resource = VisiteeResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}

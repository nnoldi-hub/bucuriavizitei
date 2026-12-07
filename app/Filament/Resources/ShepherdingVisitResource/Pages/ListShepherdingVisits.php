<?php

namespace App\Filament\Resources\ShepherdingVisitResource\Pages;

use App\Filament\Resources\ShepherdingVisitResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListShepherdingVisits extends ListRecords
{
    protected static string $resource = ShepherdingVisitResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Planifică o vizită')];
    }
}

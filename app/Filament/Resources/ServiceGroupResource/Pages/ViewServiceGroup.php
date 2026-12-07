<?php

namespace App\Filament\Resources\ServiceGroupResource\Pages;

use App\Filament\Resources\ServiceGroupResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

/** Pagina grupei, pentru oricine (supraveghetorii altor grupe o văd fără să o poată modifica). */
class ViewServiceGroup extends ViewRecord
{
    protected static string $resource = ServiceGroupResource::class;

    public function getTitle(): string
    {
        return $this->record->name;
    }

    protected function getHeaderActions(): array
    {
        return [Actions\EditAction::make()->label('Modifică')
            ->visible(fn () => ServiceGroupResource::canEdit($this->record))];
    }
}

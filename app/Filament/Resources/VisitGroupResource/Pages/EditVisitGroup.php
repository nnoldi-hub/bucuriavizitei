<?php

namespace App\Filament\Resources\VisitGroupResource\Pages;

use App\Filament\Resources\VisitGroupResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditVisitGroup extends EditRecord
{
    protected static string $resource = VisitGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }

    protected function afterSave(): void
    {
        $this->record->refreshComposition();
        $this->refreshFormData(['name', 'type']);
    }
}

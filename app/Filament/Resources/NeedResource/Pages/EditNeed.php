<?php

namespace App\Filament\Resources\NeedResource\Pages;

use App\Enums\NeedStatus;
use App\Filament\Resources\NeedResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditNeed extends EditRecord
{
    protected static string $resource = NeedResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $resolved = ($data['status'] ?? null) === NeedStatus::Rezolvata->value;
        $data['resolved_at'] = $resolved ? ($this->record->resolved_at ?? now()) : null;

        return $data;
    }
}

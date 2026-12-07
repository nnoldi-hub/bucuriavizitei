<?php

namespace App\Filament\Resources\PublisherResource\Pages;

use App\Filament\Resources\PublisherResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreatePublisher extends CreateRecord
{
    protected static string $resource = PublisherResource::class;

    protected ?int $spouseId = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->spouseId = $data['spouse_id'] ?? null;
        unset($data['spouse_id']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->marry($this->spouseId ? \App\Models\Publisher::find($this->spouseId) : null);

        // creează / actualizează fișa de vizitare dacă a împlinit vârsta sau s-a schimbat „Primește vizite”
        app(\App\Services\ElderlyVisitSync::class)->sync();
        app(\App\Services\HouseholdBuilder::class)->build(); // familia pentru păstorire
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

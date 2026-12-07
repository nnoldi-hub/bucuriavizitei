<?php

namespace App\Filament\Resources\TrainingPlanResource\Pages;

use App\Filament\Resources\TrainingPlanResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTrainingPlan extends CreateRecord
{
    protected static string $resource = TrainingPlanResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
    }
}

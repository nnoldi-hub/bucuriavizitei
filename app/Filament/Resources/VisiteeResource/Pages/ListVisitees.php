<?php

namespace App\Filament\Resources\VisiteeResource\Pages;

use App\Filament\Resources\VisiteeResource;
use App\Services\ElderlyVisitSync;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListVisitees extends ListRecords
{
    protected static string $resource = VisiteeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('fromElderly')
                ->label('Actualizează după vârstă')
                ->visible(fn () => \App\Support\Access::isCoordinator())
                ->icon('heroicon-o-sparkles')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Vestitorii care au '.config('vizite.elderly_age', 70).' de ani sau mai mult (sau au „Primește vizite: Da”) primesc fișă. Dacă sunt căsătoriți, fișa e pe familie. Fișele celor care nu mai îndeplinesc condiția sunt dezactivate.')
                ->action(function (ElderlyVisitSync $sync) {
                    $r = $sync->sync();
                    Notification::make()->title('Actualizat')
                        ->body("Fișe noi: {$r['created']}, reactivate: {$r['activated']}, dezactivate: {$r['deactivated']}.")
                        ->success()->send();
                }),
            Actions\CreateAction::make()->label('Adaugă'),
        ];
    }
}

<?php

namespace App\Filament\Resources\ServiceGroupResource\Pages;

use App\Filament\Resources\ServiceGroupResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditServiceGroup extends EditRecord
{
    protected static string $resource = ServiceGroupResource::class;

    public function getTitle(): string
    {
        return $this->record->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('accounts')
                ->label('Conturi pentru supraveghetor și asistent')
                ->icon('heroicon-o-key')
                ->color('gray')
                ->visible(fn () => \App\Support\Features::on('conturi_grupe') && \App\Support\Access::isCoordinator() && ($this->record->overseer_id || $this->record->assistant_id))
                ->requiresConfirmation()
                ->modalDescription('Se creează cont (rol: supraveghetor de grupă) pentru cei care nu au încă, folosind emailul din fișa lor. Datele de intrare apar după creare, cu buton de WhatsApp.')
                ->action(function (\App\Services\AccountService $accounts) {
                    foreach (array_filter([$this->record->overseer, $this->record->assistant]) as $p) {
                        if ($p->user_id) {
                            \Filament\Notifications\Notification::make()->title($p->full_name.' are deja cont')->info()->send();
                            continue;
                        }
                        if (! $p->email) {
                            \Filament\Notifications\Notification::make()->title($p->full_name.' nu are email')
                                ->body('Completează emailul în fișa lui de vestitor (sau creează contul de acolo, butonul „Cont”).')
                                ->warning()->persistent()->send();
                            continue;
                        }
                        $r = $accounts->createForPublisher($p, $p->email);
                        $wa = $accounts->whatsappUrl($p, $accounts->welcomeMessage($p, $p->email, $r['password']));
                        \Filament\Notifications\Notification::make()
                            ->title('Cont creat pentru '.$p->full_name)
                            ->body(new \Illuminate\Support\HtmlString('Email: <b>'.e($p->email).'</b><br>Parolă: <b>'.e($r['password']).'</b>'))
                            ->success()->persistent()
                            ->actions(array_filter([$wa ? \Filament\Notifications\Actions\Action::make('wa')->label('Trimite pe WhatsApp')->button()->url($wa, shouldOpenInNewTab: true) : null]))
                            ->send();
                    }
                }),
            Actions\DeleteAction::make()
            ->modalDescription('Vestitorii, vizitații și echipele grupei rămân, dar fără grupă de serviciu.'),
        ];
    }

    protected function afterSave(): void
    {
        if (\App\Support\Access::isCoordinator()) {
            $this->record->syncNeighbors($this->data['neighbor_ids'] ?? []);
        }
    }
}

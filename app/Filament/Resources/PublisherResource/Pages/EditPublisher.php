<?php

namespace App\Filament\Resources\PublisherResource\Pages;

use App\Filament\Resources\PublisherResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPublisher extends EditRecord
{
    protected static string $resource = PublisherResource::class;

    protected ?int $spouseId = null;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ActionGroup::make([
                Actions\Action::make('createAccount')
                    ->label('Creează cont în aplicație')
                    ->icon('heroicon-o-key')
                    ->visible(fn () => ! $this->record->user_id && $this->record->active)
                    ->modalDescription('Supraveghetorul / asistentul va vedea doar grupa lui de serviciu. Coordonatorul vede tot.')
                    ->form([
                        \Filament\Forms\Components\TextInput::make('email')->label('Email (pentru autentificare)')
                            ->email()->required()->default(fn () => $this->record->email),
                        \Filament\Forms\Components\Select::make('role')->label('Rol')
                            ->options([
                                \App\Enums\UserRole::Supraveghetor->value => \App\Enums\UserRole::Supraveghetor->getLabel(),
                                \App\Enums\UserRole::Coordonator->value => \App\Enums\UserRole::Coordonator->getLabel(),
                            ])
                            ->default(\App\Support\Features::simple() ? \App\Enums\UserRole::Coordonator->value : \App\Enums\UserRole::Supraveghetor->value)
                            ->helperText(\App\Support\Features::simple() ? 'În modul simplu, cei câțiva frați care se ocupă de vizite primesc rolul de coordonator (văd tot).' : null)
                            ->required()->selectablePlaceholder(false),
                    ])
                    ->action(function (array $data, \App\Services\AccountService $accounts) {
                        $r = $accounts->createForPublisher($this->record, $data['email'], \App\Enums\UserRole::from($data['role']));
                        $this->sendCredentials($accounts, $data['email'], $r['password'], 'Cont creat');
                    }),
                Actions\Action::make('resetPassword')
                    ->label('Parolă nouă')
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn () => (bool) $this->record->user_id)
                    ->requiresConfirmation()
                    ->modalDescription('Se generează o parolă nouă, pe care i-o poți trimite pe WhatsApp.')
                    ->action(function (\App\Services\AccountService $accounts) {
                        $user = $this->record->user;
                        $this->sendCredentials($accounts, $user->email, $accounts->resetPassword($user), 'Parolă nouă');
                    }),
                Actions\Action::make('deleteAccount')
                    ->label('Șterge contul')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn () => $this->record->user_id && $this->record->user_id !== auth()->id())
                    ->requiresConfirmation()
                    ->modalDescription('Nu mai poate intra în aplicație. Fișa de vestitor rămâne.')
                    ->action(function () {
                        $this->record->user?->delete();
                        $this->record->forceFill(['user_id' => null])->saveQuietly();
                        \Filament\Notifications\Notification::make()->title('Cont șters')->success()->send();
                    }),
            ])
                ->label('Cont')
                ->icon('heroicon-o-key')
                ->button()
                ->color('gray')
                ->visible(fn () => \App\Support\Access::isCoordinator()),
            Actions\Action::make('remove')
                ->label('Scoate din evidență')
                ->icon('heroicon-o-user-minus')
                ->color('warning')
                ->visible(fn () => $this->record->active)
                ->modalHeading(fn () => 'Scoate din evidență: '.$this->record->full_name)
                ->modalDescription('Istoricul vizitelor se păstrează. Fișa lui de vizitare și echipele din care face parte sunt dezactivate; vizitele neefectuate ale echipelor apar la „Necesită atenție”, ca să le dai altei echipe.')
                ->form([
                    \Filament\Forms\Components\Radio::make('reason')->label('Motiv')
                        ->options(\App\Services\PublisherRemoval::REASONS)->required(),
                    \Filament\Forms\Components\TextInput::make('details')->label('Detalii (opțional)')
                        ->placeholder('ex. s-a mutat în congregația X'),
                ])
                ->action(function (array $data, \App\Services\PublisherRemoval $removal) {
                    $r = $removal->remove($this->record, $data['reason'], $data['details'] ?? null);
                    \Filament\Notifications\Notification::make()
                        ->title($this->record->full_name.' a fost scos din evidență')
                        ->body("Fișe închise: {$r['visitees_closed']}, vizite anulate: {$r['visits_cancelled']}, echipe dezactivate: {$r['groups_closed']}, vizite de redat altei echipe: {$r['visits_to_reassign']}.")
                        ->success()->persistent()->send();
                    $this->refreshFormData(['active', 'can_visit', 'notes', 'spouse_id']);
                }),
            Actions\Action::make('restore')
                ->label('Readu în evidență')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('success')
                ->visible(fn () => ! $this->record->active)
                ->requiresConfirmation()
                ->action(function (\App\Services\PublisherRemoval $removal) {
                    $removal->restore($this->record);
                    $this->refreshFormData(['active']);
                    \Filament\Notifications\Notification::make()->title('Readus în evidență')->success()->send();
                }),
            Actions\DeleteAction::make()
                ->visible(fn () => \App\Support\Access::isCoordinator())
                ->label('Șterge definitiv')
                ->modalDescription('Se șterge tot, inclusiv istoricul vizitelor. Pentru cineva care s-a mutat sau a decedat folosește „Scoate din evidență”.'),
        ];
    }

    /** Afișează datele de intrare + buton „Trimite pe WhatsApp”. */
    protected function sendCredentials(\App\Services\AccountService $accounts, string $email, string $password, string $title): void
    {
        $text = $accounts->welcomeMessage($this->record, $email, $password);
        $wa = $accounts->whatsappUrl($this->record, $text);

        \Filament\Notifications\Notification::make()
            ->title($title.' pentru '.$this->record->full_name)
            ->body(new \Illuminate\Support\HtmlString('Email: <b>'.e($email).'</b><br>Parolă: <b style="font-size:1.1em">'.e($password).'</b><br><small>Notează parola acum – nu mai poate fi afișată.</small>'))
            ->success()
            ->persistent()
            ->actions(array_filter([
                $wa ? \Filament\Notifications\Actions\Action::make('wa')->label('Trimite pe WhatsApp')->button()
                    ->url($wa, shouldOpenInNewTab: true) : null,
            ]))
            ->send();
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->spouseId = $data['spouse_id'] ?? null;
        unset($data['spouse_id']);

        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->marry($this->spouseId ? \App\Models\Publisher::find($this->spouseId) : null);

        // creează / actualizează fișa de vizitare dacă a împlinit vârsta sau s-a schimbat „Primește vizite”
        app(\App\Services\ElderlyVisitSync::class)->sync();
    }
}

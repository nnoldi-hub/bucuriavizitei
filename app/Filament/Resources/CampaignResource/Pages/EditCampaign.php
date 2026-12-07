<?php

namespace App\Filament\Resources\CampaignResource\Pages;

use App\Filament\Resources\CampaignResource;
use App\Services\VisitAssignmentService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditCampaign extends EditRecord
{
    protected static string $resource = CampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('generate')
                ->label('Generează vizitele')
                ->icon('heroicon-o-sparkles')
                ->color('primary')
                ->modalHeading('Repartizare automată')
                ->modalDescription('Frații, surorile și familiile vizitate primesc aleator o echipă de vizitare, de preferință din aceeași grupă de serviciu, respectând regulile: cine pe cine poate vizita (cuplu, frați, surori), rude excluse, max. vizite, zonă, fără aceeași echipă ca data trecută.')
                ->form([
                    Forms\Components\Toggle::make('reset')
                        ->label('Șterge mai întâi vizitele programate (neefectuate) și refă repartizarea')
                        ->default(false),
                    Forms\Components\Toggle::make('schedule')
                        ->label('Propune automat data și ora vizitei')
                        ->default(true),
                    Forms\Components\Toggle::make('only_own_group')
                        ->label('Doar în interiorul grupei de serviciu')
                        ->helperText('Debifat: întâi echipe din aceeași grupă; dacă grupa nu are echipă liberă, ajută echipe din alte grupe.')
                        ->default(false),
                    Forms\Components\Select::make('service_groups')
                        ->label('Doar pentru grupele')
                        ->placeholder('Toate grupele')
                        ->options(fn () => \App\Models\ServiceGroup::orderBy('sort')->pluck('name', 'id')->all())
                        ->multiple(),
                ])
                ->action(function (array $data, VisitAssignmentService $service, \App\Services\ElderlyVisitSync $sync) {
                    $synced = $sync->sync(); // cine a împlinit 70 de ani intră automat
                    $removed = $data['reset'] ? $service->resetPending($this->record) : 0;
                    $result = $service->generate(
                        $this->record,
                        (bool) $data['schedule'],
                        (bool) ($data['only_own_group'] ?? false),
                        array_map('intval', $data['service_groups'] ?? []),
                    );

                    $body = "Vizite create: {$result['created']}";
                    if ($synced['created']) {
                        $body .= " (fișe noi pentru vârstnici: {$synced['created']})";
                    }
                    if ($removed) {
                        $body .= " (au fost șterse {$removed} vizite programate anterior)";
                    }
                    if ($result['unassigned']) {
                        $body .= '. Nerepartizați (nicio echipă compatibilă liberă): '.implode(', ', $result['unassigned']);
                    }

                    Notification::make()
                        ->title('Repartizare finalizată')
                        ->body($body)
                        ->status($result['unassigned'] ? 'warning' : 'success')
                        ->persistent()
                        ->send();

                    $this->dispatch('refreshVisits');
                }),
            Actions\Action::make('whatsapp')
                ->label('Mesaje WhatsApp')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color('success')
                ->modalHeading('Mesaje WhatsApp pentru echipe')
                ->modalDescription('Apasă „WhatsApp → nume” ca să deschizi conversația cu mesajul gata scris (pe calculator se deschide WhatsApp Web/Desktop), sau copiază mesajul în grupul vostru de WhatsApp.')
                ->modalWidth('4xl')
                ->modalContent(fn () => view('filament.whatsapp-messages', [
                    'items' => app(\App\Services\VisitMessageBuilder::class)->forCampaign($this->record),
                ]))
                ->modalSubmitActionLabel('Am trimis – marchează ca trimise')
                ->modalCancelActionLabel('Închide')
                ->action(function () {
                    $n = $this->record->visits()->whereNotNull('visit_group_id')->whereNull('whatsapp_sent_at')
                        ->update(['whatsapp_sent_at' => now()]);
                    Notification::make()->title("Marcate ca trimise: {$n}")->success()->send();
                    $this->dispatch('refreshVisits');
                }),
            Actions\Action::make('email')
                ->label('Trimite email')
                ->icon('heroicon-o-envelope')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Fiecare vizitator care are email primește vizitele lui, cu linkul de confirmare și fișierul de calendar atașat. Se trimite doar pentru vizitele neanunțate încă.')
                ->action(function (\App\Services\VisitNotifier $notifier) {
                    $r = $notifier->notifyCampaign($this->record);
                    $body = "Emailuri trimise: {$r['emails']}.";
                    if ($r['without_email']) {
                        $body .= ' Fără email (anunțați pe WhatsApp): '.implode(', ', $r['without_email']);
                    }
                    Notification::make()->title('Notificări trimise')->body($body)
                        ->status($r['without_email'] ? 'warning' : 'success')->persistent()->send();
                }),
            Actions\DeleteAction::make(),
        ];
    }
}

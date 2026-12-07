<?php

namespace App\Filament\HelpWidgets;

use App\Enums\VisitStatus;
use App\Models\Visitee;
use App\Services\HelpBoard;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Frați și surori care s-ar bucura de o vizită (nu au o vizită planificată). */
class UnassignedVisitees extends TableWidget
{
    protected int | string | array $columnSpan = 'full';

    /** Se încarcă odată cu pagina (fără cereri separate în fundal). */
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    public static function query()
    {
        return Visitee::query()->where('active', true)
            ->whereDoesntHave('visits', fn ($v) => $v->whereIn('status', [
                VisitStatus::Programata->value, VisitStatus::Reprogramata->value, VisitStatus::NuPotAjunge->value,
            ]));
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Frați și surori care s-ar bucura de o vizită')
            ->description('Nu au încă o vizită planificată. Cei la care n-a mai trecut nimeni de mai mult timp sunt primii.')
            ->query(static::query()->with(['serviceGroup', 'lastCompletedVisit.visitGroup'])
                ->addSelect(['last_visit_at' => \App\Models\Visit::select('completed_at')->whereColumn('visitee_id', 'visitees.id')
                    ->where('status', VisitStatus::Efectuata->value)->orderByDesc('completed_at')->limit(1)]))
            ->defaultSort('last_visit_at')
            ->emptyStateHeading('Toți au pe cineva care trece pe la ei 🙂')
            ->emptyStateIcon('heroicon-o-heart')
            ->paginated([10, 25, 50])
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Cine')->weight('bold')->searchable()
                    ->description(fn (Visitee $r) => collect([$r->address, $r->city])->filter()->implode(', ')),
                Tables\Columns\TextColumn::make('serviceGroup.name')->label('Grupa')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('last_visit_at')->label('Ultima vizită')->sortable()
                    ->formatStateUsing(fn ($state) => $state ? Carbon::parse($state)->locale('ro')->diffForHumans() : null)
                    ->description(fn (Visitee $r) => $r->lastCompletedVisit?->visitGroup ? 'de '.$r->lastCompletedVisit->visitGroup->name : null)
                    ->placeholder('încă nu e notată'),
            ])
            ->actions([
                Tables\Actions\Action::make('send')->label('Cine merge?')->icon('heroicon-o-heart')->button()
                    ->modalHeading(fn (Visitee $r) => 'O vizită la '.$r->name)
                    ->modalDescription('Alege frații care ar putea merge. După salvare îi poți invita direct pe WhatsApp – ei hotărăsc ziua împreună cu cel vizitat.')
                    ->modalSubmitActionLabel('Salvează')
                    ->form(fn (Visitee $record) => [
                        Forms\Components\Select::make('team')->label('Echipa')
                            ->options(HelpBoard::teamOptions($record))->required()->searchable()
                            ->helperText(empty(HelpBoard::teamOptions($record))
                                ? 'Nu e nicio echipă potrivită (la un frate merg un cuplu sau doi frați). Poți forma una din Vestitori.'
                                : '✓ = aceeași grupă · 🚗 = are mașină'),
                        Forms\Components\DateTimePicker::make('when')->label('Ziua (dacă e stabilită deja)')
                            ->seconds(false)->native(false)->displayFormat('d.m.Y H:i'),
                    ])
                    ->action(function (Visitee $record, array $data) {
                        $visit = HelpBoard::sendTeam($record, (int) $data['team'], $data['when'] ?? null);
                        Notification::make()->title('Mulțumim! 🙂')
                            ->body('Trimite-le o invitație prietenoasă pe WhatsApp:')
                            ->success()->persistent()
                            ->actions(HelpBoard::whatsappActions($visit))
                            ->send();
                    }),
            ]);
    }
}

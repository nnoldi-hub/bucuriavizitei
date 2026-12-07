<?php

namespace App\Filament\Resources;

use App\Enums\VisitStatus;
use App\Filament\Resources\VisitResource\Pages;
use App\Models\Visit;
use App\Models\VisitGroup;
use App\Models\Visitee;
use App\Services\VisitAssignmentService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VisitResource extends Resource
{
    protected static ?string $model = Visit::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationGroup = 'Vizite';
    protected static ?string $modelLabel = 'vizită';
    protected static ?string $pluralModelLabel = 'Vizite';
    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\Select::make('visitee_id')->label('Cine este vizitat')
                    ->relationship('visitee', 'name', fn (Builder $query) => \App\Support\Access::scopeByGroup($query))
                    ->searchable()->preload()->required()->live(),
                Forms\Components\Select::make('visit_group_id')->label('Echipa care vizitează')
                    ->relationship('visitGroup', 'name')->searchable()->preload()->live()
                    ->helperText(function (Get $get) {
                        $group = VisitGroup::find($get('visit_group_id'));
                        $visitee = Visitee::find($get('visitee_id'));
                        if (! $group || ! $visitee) {
                            return null;
                        }

                        return app(VisitAssignmentService::class)->isCompatible($group, $visitee)
                            ? '✓ Compatibil'
                            : '⚠ Atenție: echipa nu respectă regulile pentru acest vizitat (tip sau rudă).';
                    }),
                Forms\Components\Select::make('campaign_id')->label('Campanie')
                    ->relationship('campaign', 'name')->preload()
                    ->hidden(fn ($livewire) => $livewire instanceof \Filament\Resources\RelationManagers\RelationManager),
                Forms\Components\DateTimePicker::make('scheduled_at')->label('Programată la')
                    ->seconds(false)->native(false)->displayFormat('d.m.Y H:i'),
                Forms\Components\Select::make('status')->label('Status')
                    ->options(VisitStatus::class)->default(VisitStatus::Programata)->required(),
                Forms\Components\DateTimePicker::make('completed_at')->label('Efectuată la')
                    ->seconds(false)->native(false)->displayFormat('d.m.Y H:i'),
                Forms\Components\Textarea::make('objectives')->label('Obiectivele vizitei')->rows(3)->columnSpanFull(),
            ]),
            Forms\Components\Section::make('Raport vizită')->columns(3)->schema([
                Forms\Components\Select::make('objective_met')->label('Obiective atinse?')
                    ->options([1 => 'Da', 0 => 'Parțial / Nu']),
                Forms\Components\Toggle::make('needs_help')->label('Are nevoie de ajutor')->inline(false),
                Forms\Components\Toggle::make('needs_transport')->label('Are nevoie de transport')->inline(false),
                Forms\Components\Textarea::make('report')->label('Observații')->rows(3)->columnSpanFull(),
            ]),
        ]);
    }

    public static function tableColumns(bool $showCampaign = true): array
    {
        return array_values(array_filter([
            Tables\Columns\TextColumn::make('scheduled_at')->label('Data')->dateTime('d.m.Y H:i')->sortable()->placeholder('—'),
            Tables\Columns\TextColumn::make('visitee.name')->label('Vizitat')->searchable()->sortable()
                ->description(fn (Visit $r) => collect([$r->visitee?->address, $r->visitee?->city])->filter()->implode(', ')),
            Tables\Columns\TextColumn::make('visitee.serviceGroup.name')->label('Grupa de serviciu')->badge()->color('gray')->sortable()->toggleable(),
            Tables\Columns\TextColumn::make('visitGroup.name')->label('Echipa')->searchable()->placeholder('nerepartizat')
                ->description(fn (Visit $r) => $r->visitGroup?->membersLabel()),
            $showCampaign ? Tables\Columns\TextColumn::make('campaign.name')->label('Campanie')->toggleable(isToggledHiddenByDefault: true) : null,
            Tables\Columns\TextColumn::make('status')->label('Status')->badge()
                ->description(fn (Visit $r) => $r->status === VisitStatus::NuPotAjunge ? $r->unable_reason : null),
            Tables\Columns\IconColumn::make('whatsapp_sent_at')->label('Anunțat')->boolean()
                ->state(fn (Visit $r) => (bool) $r->whatsapp_sent_at || (bool) $r->notified_at)
                ->tooltip(fn (Visit $r) => $r->whatsapp_sent_at ? 'WhatsApp '.$r->whatsapp_sent_at->format('d.m H:i') : ($r->notified_at ? 'Email '.$r->notified_at->format('d.m H:i') : 'Neanunțat'))
                ->toggleable(),
            Tables\Columns\IconColumn::make('objectives')->label('Obiective')->boolean()
                ->state(fn (Visit $r) => filled($r->objectives))->tooltip(fn (Visit $r) => $r->objectives)->toggleable(),
            Tables\Columns\IconColumn::make('needs_help')->label('Ajutor')->boolean()->trueColor('danger')->toggleable(),
            Tables\Columns\IconColumn::make('needs_transport')->label('Transport')->boolean()->trueColor('warning')->toggleable(),
        ]));
    }

    public static function tableFilters(): array
    {
        return [
            Tables\Filters\SelectFilter::make('status')->label('Status')->options(VisitStatus::class),
            Tables\Filters\Filter::make('mine')->label('Ale grupei mele (vârstnicii noștri sau echipele noastre)')
                ->visible(fn () => \App\Support\Access::isLimited())
                ->default(\App\Support\Access::isLimited())
                ->query(fn (Builder $query) => \App\Support\Access::scopeMyVisits($query)),
            Tables\Filters\SelectFilter::make('service_group')->label('Grupa de serviciu')
                ->options(fn () => \App\Models\ServiceGroup::orderBy('sort')->pluck('name', 'id')->all())
                ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                    ? $query->whereHas('visitee', fn ($q) => $q->where('service_group_id', $data['value']))
                    : $query),
            Tables\Filters\SelectFilter::make('visitGroup')->label('Echipa')->relationship('visitGroup', 'name'),
            Tables\Filters\Filter::make('atentie')->label('De văzut (n-au putut ajunge / data a trecut)')
                ->query(fn (Builder $query) => $query->where(fn ($q) => $q
                    ->where('status', VisitStatus::NuPotAjunge->value)
                    ->orWhere(fn ($q) => $q->where('status', VisitStatus::Programata->value)->where('scheduled_at', '<', now())))),
            Tables\Filters\TernaryFilter::make('whatsapp_sent_at')->label('Anunțat pe WhatsApp')->nullable(),
            Tables\Filters\Filter::make('restante')->label('Data propusă a trecut')
                ->query(fn (Builder $query) => $query->where('status', VisitStatus::Programata->value)->where('scheduled_at', '<', now())),
        ];
    }

    public static function rowActions(): array
    {
        return [
            Tables\Actions\Action::make('waze')->label('Waze')->icon('heroicon-o-map')->color('info')
                ->url(fn (Visit $r) => $r->visitee?->wazeUrl(), shouldOpenInNewTab: true)
                ->visible(fn (Visit $r) => (bool) $r->visitee?->wazeUrl()),
            static::whatsappAction(),
            static::completeAction(),
            Tables\Actions\ActionGroup::make([
                Tables\Actions\Action::make('page')->label('Pagina vizitei (pentru echipă)')->icon('heroicon-o-device-phone-mobile')
                    ->url(fn (Visit $r) => app(\App\Services\VisitLinks::class)->page($r), shouldOpenInNewTab: true),
                Tables\Actions\Action::make('gcal')->label('Google Calendar')->icon('heroicon-o-calendar')
                    ->url(fn (Visit $r) => app(\App\Services\VisitLinks::class)->googleCalendar($r), shouldOpenInNewTab: true)
                    ->visible(fn (Visit $r) => (bool) $r->scheduled_at),
                Tables\Actions\Action::make('ics')->label('Descarcă .ics (calendar)')->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (Visit $r) => app(\App\Services\VisitLinks::class)->ics($r)),
                Tables\Actions\Action::make('maps')->label('Google Maps')->icon('heroicon-o-map-pin')
                    ->url(fn (Visit $r) => $r->visitee?->mapsUrl(), shouldOpenInNewTab: true)
                    ->visible(fn (Visit $r) => (bool) $r->visitee?->mapsUrl()),
                static::notHomeAction(),
                Tables\Actions\Action::make('reassign')->label('Schimbă echipa')->icon('heroicon-o-arrow-path')
                    ->visible(fn (Visit $r) => \App\Support\Access::canManageVisit($r))
                    ->form([
                        Forms\Components\Select::make('visit_group_id')->label('Echipă nouă')
                            ->options(fn (Visit $record) => VisitGroup::active()->with(['members', 'serviceGroup'])->get()
                                ->filter(fn (VisitGroup $g) => $g->id !== $record->visit_group_id
                                    && app(VisitAssignmentService::class)->isCompatible($g, $record->visitee)
                                    // supraveghetorul unei alte grupe poate trimite doar echipe de-ale lui
                                    && (\App\Support\Access::ownsGroup($record->visitee?->service_group_id) || \App\Support\Access::ownsGroup($g->service_group_id)))
                                ->sortBy(fn (VisitGroup $g) => $g->service_group_id === $record->visitee?->service_group_id ? 0 : 1)
                                ->mapWithKeys(fn (VisitGroup $g) => [$g->id => $g->name.' ('.$g->type?->getLabel().')'
                                    .($g->serviceGroup ? ' · '.$g->serviceGroup->name : '')
                                    .($g->service_group_id === $record->visitee?->service_group_id ? ' ✓ aceeași grupă' : '')]))
                            ->helperText('Sunt afișate doar echipele compatibile (întâi cele din aceeași grupă de serviciu).')
                            ->required(),
                    ])
                    ->action(fn (Visit $record, array $data) => $record->update([
                        'visit_group_id' => $data['visit_group_id'],
                        'status' => VisitStatus::Programata,
                        'whatsapp_sent_at' => null, 'notified_at' => null, 'reminded_at' => null, 'unable_reason' => null,
                    ])),
                Tables\Actions\ViewAction::make()->hidden(fn ($record) => static::canEdit($record)),
                    Tables\Actions\EditAction::make()->visible(fn ($record) => static::canEdit($record)),
                Tables\Actions\DeleteAction::make(),
            ]),
        ];
    }

    public static function whatsappAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('whatsapp')
            ->label('WhatsApp')
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color('success')
            ->visible(fn (Visit $r) => $r->visit_group_id && in_array($r->status, [VisitStatus::Programata, VisitStatus::Reprogramata], true)
                && \App\Support\Access::canManageVisit($r))
            ->modalHeading('Mesaj WhatsApp')
            ->modalWidth('3xl')
            ->modalContent(function (Visit $record) {
                $builder = app(\App\Services\VisitMessageBuilder::class);
                $record->loadMissing(['visitGroup.members', 'visitee', 'campaign']);
                $text = $builder->forVisit($record);

                return view('filament.whatsapp-messages', ['items' => collect([[
                    'group' => $record->visitGroup,
                    'visits' => collect([$record]),
                    'text' => $text,
                    'links' => $builder->whatsappLinks($record->visitGroup, $text),
                ]])]);
            })
            ->modalSubmitActionLabel('Am trimis')
            ->modalCancelActionLabel('Închide')
            ->action(fn (Visit $record) => $record->update(['whatsapp_sent_at' => now()]));
    }

    public static function completeAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('complete')
            ->label('Efectuată')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (Visit $record) => in_array($record->status, [VisitStatus::Programata, VisitStatus::Reprogramata, VisitStatus::NuAFostAcasa, VisitStatus::NuPotAjunge], true)
                && \App\Support\Access::canManageVisit($record))
            ->modalDescription(fn (Visit $record) => $record->objectives ? 'Obiective: '.$record->objectives : null)
            ->form([
                Forms\Components\Radio::make('objective_met')->label('Obiectivele au fost atinse?')
                    ->options([1 => 'Da', 0 => 'Parțial / Nu'])->inline()
                    ->visible(fn (Visit $record) => filled($record->objectives)),
                Forms\Components\Toggle::make('needs_help')->label('Are nevoie de ajutor')->live(),
                Forms\Components\Select::make('help_type')->label('Ce fel de ajutor')
                    ->options(fn () => collect(\App\Enums\NeedType::cases())->reject(fn ($t) => $t === \App\Enums\NeedType::Transport)->mapWithKeys(fn ($t) => [$t->value => $t->getLabel()])->all())
                    ->default('cumparaturi')
                    ->visible(fn (Forms\Get $get) => (bool) $get('needs_help')),
                Forms\Components\TextInput::make('help_details')->label('Detalii despre ajutor')
                    ->placeholder('ex. medicamente de la farmacie, joi')
                    ->visible(fn (Forms\Get $get) => (bool) $get('needs_help')),
                Forms\Components\Toggle::make('needs_transport')->label('Are nevoie de transport'),
                Forms\Components\Textarea::make('report')->label('Scurt raport')->rows(3)
                    ->helperText('Nevoile bifate devin sarcini în „Nevoi de urmărit”.'),
            ])
            ->action(function (Visit $record, array $data) {
                if (isset($data['objective_met'])) {
                    $data['objective_met'] = (bool) $data['objective_met'];
                }
                $record->markCompleted($data);
                Notification::make()->title('Vizita a fost marcată ca efectuată')->success()->send();
            });
    }

    public static function notHomeAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('notHome')
            ->label('Nu a fost acasă')
            ->icon('heroicon-o-home')
            ->color('warning')
            ->requiresConfirmation()
            ->visible(fn (Visit $record) => $record->status === VisitStatus::Programata && \App\Support\Access::canManageVisit($record))
            ->action(fn (Visit $record) => $record->update(['status' => VisitStatus::NuAFostAcasa]));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['visitee.serviceGroup', 'visitGroup.members', 'campaign']))
            ->columns(static::tableColumns())
            ->filters(static::tableFilters())
            ->actions(static::rowActions())
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()])
            ->defaultSort('scheduled_at');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = \App\Support\Access::scopeVisits(Visit::query())->where(fn ($q) => $q
            ->where('status', VisitStatus::NuPotAjunge->value)
            ->orWhere(fn ($q) => $q->where('status', VisitStatus::Programata->value)->where('scheduled_at', '<', now())))
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return \App\Support\Features::simple() ? 'gray' : 'danger';
    }

    /** Modifică: vizitele din grupa lui sau făcute de echipele grupei lui. */
    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return \App\Support\Access::canManageVisit($record);
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return \App\Support\Access::canManageVisit($record);
    }

    public static function canDeleteAny(): bool
    {
        return \App\Support\Access::isCoordinator();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVisits::route('/'),
            'create' => Pages\CreateVisit::route('/create'),
            'edit' => Pages\EditVisit::route('/{record}/edit'),
        ];
    }
}

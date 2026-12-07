<?php

namespace App\Filament\Resources;

use App\Enums\Gender;
use App\Filament\Resources\PublisherResource\Pages;
use App\Models\Publisher;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PublisherResource extends Resource
{
    protected static ?string $model = Publisher::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Congregație';
    protected static ?string $modelLabel = 'vestitor';
    protected static ?string $pluralModelLabel = 'Vestitori';
    protected static ?int $navigationSort = 1;
    protected static ?string $recordTitleAttribute = 'last_name';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Date personale')->columns(3)->schema([
                Forms\Components\TextInput::make('last_name')->label('Nume')->required(),
                Forms\Components\TextInput::make('first_name')->label('Prenume')->required(),
                Forms\Components\ToggleButtons::make('gender')->label('Gen')
                    ->options(Gender::class)->inline()->required()->live(),
                Forms\Components\DatePicker::make('birth_date')->label('Data nașterii')
                    ->native(false)->displayFormat('d.m.Y')->maxDate(now())
                    ->live(onBlur: true)
                    ->helperText(fn (Forms\Get $get) => $get('birth_date')
                        ? 'Vârsta: '.\Carbon\Carbon::parse($get('birth_date'))->age.' ani'
                        : 'Dacă știi doar anul, alege 1 ianuarie.'),
                Forms\Components\Select::make('privilege')->label('Responsabilitate')
                    ->options(\App\Enums\Privilege::class)->placeholder('Vestitor')
                    ->visible(fn (Forms\Get $get) => (\App\Support\Features::on('pastorire') || \App\Support\Features::on('conturi_grupe'))
                        && ($get('gender') === \App\Enums\Gender::Frate->value || $get('gender') === \App\Enums\Gender::Frate))
                    ->disabled(fn () => ! \App\Support\Access::isCoordinator())
                    ->helperText('Bătrânii și slujitorii auxiliari cu cont îl ajută pe supraveghetor în grupa lor.'),
                Forms\Components\TextInput::make('phone')->label('Telefon')->tel(),
                Forms\Components\TextInput::make('email')->label('Email')->email(),
                Forms\Components\Select::make('spouse_id')->label('Soț / soție')
                    ->options(fn (?Publisher $record) => \App\Support\Access::scopeByGroup(Publisher::query())
                        ->when($record, fn ($q) => $q->whereKeyNot($record->id))
                        ->orderBy('last_name')->get()
                        ->mapWithKeys(fn (Publisher $p) => [$p->id => $p->full_name]))
                    ->searchable()
                    ->helperText('Se leagă automat în ambele sensuri.'),
            ]),
            Forms\Components\Section::make('Adresă')->columns(3)->schema([
                Forms\Components\TextInput::make('address')->label('Adresă')->columnSpan(2),
                Forms\Components\TextInput::make('city')->label('Localitate'),
                Forms\Components\Select::make('service_group_id')->label('Grupa de serviciu')
                    ->relationship('serviceGroup', 'name', fn (Builder $query) => \App\Support\Access::scopeByGroup($query, 'id'))->preload()
                    ->createOptionForm([Forms\Components\TextInput::make('name')->label('Nume')->required()]),
                Forms\Components\TextInput::make('zone')->label('Zonă / cartier'),
                Forms\Components\Select::make('household_id')->label('Familia (pentru păstorire)')
                    ->visible(fn () => \App\Support\Features::on('pastorire'))
                    ->relationship('household', 'name')->searchable()->preload()
                    ->createOptionForm([Forms\Components\TextInput::make('name')->label('Nume familie')->required()])
                    ->helperText('Se formează automat; aici corectezi dacă e nevoie.'),
                Forms\Components\TextInput::make('family')->label('Familie')
                    ->helperText('Aceeași valoare la membrii aceleiași familii.'),
            ]),
            Forms\Components\Section::make('Vizite')->columns(2)->schema([
                Forms\Components\Toggle::make('can_visit')->label('S-a oferit să facă vizite')
                    ->helperText('Doar cei bifați pot fi puși în echipe de vizitare.'),
                Forms\Components\Select::make('visits_mode')->label('Primește vizite')
                    ->options(Publisher::VISITS_MODES)->default('auto')->selectablePlaceholder(false)
                    ->helperText(fn () => 'Automat = de la '.config('vizite.elderly_age', 70).' de ani în sus. „Da” pentru cineva mai tânăr care are nevoie (boală, singurătate).'),
                Forms\Components\Toggle::make('has_car')->label('Are mașină'),
                Forms\Components\Toggle::make('active')->label('Activ')->default(true),
                Forms\Components\Textarea::make('notes')->label('Observații')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['spouse', 'visitGroups', 'serviceGroup', 'absences']))
            ->columns([
                Tables\Columns\TextColumn::make('last_name')->label('Nume')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('first_name')->label('Prenume')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('privilege')->label('Resp.')->badge()->placeholder('')->toggleable()
                    ->visible(fn () => \App\Support\Features::on('pastorire') || \App\Support\Features::on('conturi_grupe')),
                Tables\Columns\TextColumn::make('gender')->label('Gen')->badge()
                    ->color(fn (Gender $state) => $state === Gender::Frate ? 'info' : 'danger'),
                Tables\Columns\TextColumn::make('birth_date')->label('Vârsta')->sortable()
                    ->formatStateUsing(fn ($state) => $state ? \Carbon\Carbon::parse($state)->age.' ani' : null)
                    ->placeholder('—')
                    ->color(fn (Publisher $r) => ($r->age ?? 0) >= config('vizite.elderly_age', 70) ? 'danger' : null),
                Tables\Columns\TextColumn::make('spouse.full_name')->label('Soț/soție')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('phone')->label('Telefon')->searchable()->toggleable(),
                Tables\Columns\TextColumn::make('serviceGroup.name')->label('Grupa')->badge()->color('gray')->sortable(),
                Tables\Columns\TextColumn::make('zone')->label('Zonă')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('visitGroups.name')->label('Echipă')->badge()->color('gray')
                    ->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('away')->label('Plecat')
                    ->state(fn (Publisher $r) => $r->currentAbsence()?->label())
                    ->badge()->color('warning')->placeholder('')->toggleable()
                    ->visible(fn () => \App\Support\Features::on('absente')),
                Tables\Columns\ToggleColumn::make('can_visit')->label('S-a oferit')
                    ->disabled(fn (Publisher $record) => ! \App\Support\Access::ownsGroup($record->service_group_id))
                    ->tooltip('Click pentru a marca cine s-a oferit să facă vizite'),
                Tables\Columns\IconColumn::make('is_elderly')->label('Primește vizite')->boolean()
                    ->trueIcon('heroicon-o-heart')->trueColor('danger')->falseIcon('heroicon-o-minus')->falseColor('gray')
                    ->tooltip(fn (Publisher $r) => Publisher::VISITS_MODES[$r->visits_mode ?? 'auto'] ?? null),
                Tables\Columns\IconColumn::make('has_car')->label('Mașină')->boolean()->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('service_group_id')->label('Grupa de serviciu')
                    ->relationship('serviceGroup', 'name')
                    ->default(\App\Support\Access::myGroupId()),
                Tables\Filters\SelectFilter::make('gender')->label('Gen')->options(Gender::class),

                Tables\Filters\TernaryFilter::make('can_visit')->label('S-a oferit să viziteze'),
                Tables\Filters\TernaryFilter::make('is_elderly')->label('Primește vizite'),
                Tables\Filters\Filter::make('plecati')->label('Plecați acum')
                    ->visible(fn () => \App\Support\Features::on('absente'))
                    ->query(fn (Builder $query) => $query->whereHas('absences', fn ($q) => $q->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today()))),
                Tables\Filters\Filter::make('fara_varsta')->label('Fără dată de naștere')
                    ->query(fn (Builder $query) => $query->whereNull('birth_date')),
                Tables\Filters\Filter::make('fara_grupa')->label('Pot vizita, dar nu au echipă')
                    ->query(fn (Builder $query) => $query->where('can_visit', true)->whereDoesntHave('visitGroups')),
                Tables\Filters\TernaryFilter::make('active')->label('În evidență')->default(true)
                    ->trueLabel('Doar cei activi')->falseLabel('Scoși din evidență')->placeholder('Toți'),
            ])
            ->recordClasses(fn (Publisher $r) => $r->active ? null : 'opacity-50')
            ->actions([Tables\Actions\ViewAction::make()->hidden(fn ($record) => static::canEdit($record)),
                    Tables\Actions\EditAction::make()->visible(fn ($record) => static::canEdit($record))])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('offered')
                        ->label('Marchează: s-au oferit să viziteze')
                        ->icon('heroicon-o-hand-raised')->color('success')
                        ->action(fn (\Illuminate\Support\Collection $records) => $records->filter(fn ($r) => \App\Support\Access::ownsGroup($r->service_group_id))->each->update(['can_visit' => true]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('notOffered')
                        ->label('Scoate de la vizitatori')
                        ->icon('heroicon-o-x-mark')->color('gray')
                        ->action(fn (\Illuminate\Support\Collection $records) => $records->filter(fn ($r) => \App\Support\Access::ownsGroup($r->service_group_id))->each->update(['can_visit' => false]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('absence')
                        ->visible(fn () => \App\Support\Features::on('absente'))
                        ->label('Adaugă absență (plecați)')
                        ->icon('heroicon-o-calendar-days')->color('warning')
                        ->form([Forms\Components\Grid::make(2)->schema(PublisherResource\RelationManagers\AbsencesRelationManager::absenceForm())])
                        ->action(function (\Illuminate\Support\Collection $records, array $data) {
                            $flagged = 0;
                            foreach ($records->filter(fn ($r) => \App\Support\Access::ownsGroup($r->service_group_id)) as $p) {
                                $flagged += $p->absences()->create($data)->flagged;
                            }
                            \Filament\Notifications\Notification::make()->title('Absențe salvate: '.$records->count())
                                ->body($flagged ? "{$flagged} vizite programate în perioada asta trebuie date altei echipe (vezi „Necesită atenție”)." : null)
                                ->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('makeGroup')
                        ->label('Formează echipă de vizitare din selecție')
                        ->icon('heroicon-o-user-plus')
                        ->requiresConfirmation()
                        ->modalDescription('Vestitorii selectați (de regulă 2) vor forma o echipă. Tipul (cuplu, frați, surori) se stabilește automat.')
                        ->action(function (\Illuminate\Support\Collection $records) {
                            if ($records->reject(fn ($r) => \App\Support\Access::ownsGroup($r->service_group_id))->isNotEmpty()) {
                                \Filament\Notifications\Notification::make()->title('Poți forma echipe doar cu frați din grupa ta')->warning()->send();

                                return;
                            }
                            \App\Models\Publisher::whereIn('id', $records->pluck('id'))->update(['can_visit' => true]);
                            $group = app(\App\Services\VisitGroupBuilder::class)->create($records->pluck('id')->all(), [
                                'zone' => $records->first()->zone,
                            ]);
                            \Filament\Notifications\Notification::make()
                                ->title("Echipa „{$group->name}” a fost creată ({$group->type?->getLabel()})")
                                ->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('last_name');
    }

    /** Toți supraveghetorii văd tot; modifică doar în grupa lor (coordonatorul oriunde). */
    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return \App\Support\Access::ownsGroup($record->service_group_id);
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return \App\Support\Access::isCoordinator();
    }

    public static function canDeleteAny(): bool
    {
        return \App\Support\Access::isCoordinator();
    }

    public static function getRelations(): array
    {
        return \App\Support\Features::on('absente') ? [PublisherResource\RelationManagers\AbsencesRelationManager::class] : [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPublishers::route('/'),
            'create' => Pages\CreatePublisher::route('/create'),
            'edit' => Pages\EditPublisher::route('/{record}/edit'),
        ];
    }
}

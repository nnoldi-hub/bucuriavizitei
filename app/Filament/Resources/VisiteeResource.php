<?php

namespace App\Filament\Resources;

use App\Enums\PreferredTime;
use App\Enums\VisiteeType;
use App\Filament\Resources\VisiteeResource\Pages;
use App\Models\Publisher;
use App\Models\Visitee;
use App\Services\GeocodingService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VisiteeResource extends Resource
{
    protected static ?string $model = Visitee::class;

    protected static ?string $navigationIcon = 'heroicon-o-heart';
    protected static ?string $navigationGroup = 'Vizite';
    protected static ?string $modelLabel = 'persoană vizitată';
    protected static ?string $pluralModelLabel = 'Frați și familii vizitate';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Cine este vizitat')->columns(2)->schema([
                Forms\Components\ToggleButtons::make('type')->label('Tip')
                    ->options(VisiteeType::class)->inline()->required()->default(VisiteeType::Sora),
                Forms\Components\TextInput::make('name')->label('Nume afișat')->required()
                    ->placeholder('ex. Sr. Ana Stan / Familia Ionescu'),
                Forms\Components\Select::make('members')->label('Vestitori din această fișă')
                    ->relationship('members', 'last_name', fn (Builder $query) => \App\Support\Access::scopeByGroup($query)->orderBy('last_name'))
                    ->getOptionLabelFromRecordUsing(fn (Publisher $r) => $r->titled_name)
                    ->multiple()->preload()->searchable(['first_name', 'last_name'])
                    ->helperText('Opțional. Membrii nu vor fi trimiși să se viziteze singuri.'),
                Forms\Components\TextInput::make('phone')->label('Telefon')->tel(),
                Forms\Components\Select::make('service_group_id')->label('Grupa de serviciu')
                    ->relationship('serviceGroup', 'name')->preload()
                    ->helperText('Vizitele se dau întâi echipelor din această grupă.'),
            ]),
            Forms\Components\Section::make('Adresă și locație')->columns(3)->schema([
                Forms\Components\TextInput::make('address')->label('Adresă (stradă, număr, bloc, ap.)')->columnSpan(2),
                Forms\Components\TextInput::make('city')->label('Localitate'),
                Forms\Components\TextInput::make('zone')->label('Zonă'),
                Forms\Components\TextInput::make('latitude')->label('Latitudine')->numeric(),
                Forms\Components\TextInput::make('longitude')->label('Longitudine')->numeric(),
                Forms\Components\Actions::make([
                    Forms\Components\Actions\Action::make('geocode')
                        ->label('Află coordonatele din adresă')
                        ->icon('heroicon-o-map-pin')
                        ->action(function (Get $get, Set $set, GeocodingService $geo) {
                            $address = collect([$get('address'), $get('city'), 'România'])->filter()->implode(', ');
                            $hit = $get('address') ? rescue(fn () => $geo->geocode($address), null, false) : null;

                            if (! $hit) {
                                Notification::make()->title('Nu am găsit adresa pe hartă')
                                    ->body('Verifică adresa sau introdu coordonatele manual (click dreapta pe locație în Google Maps → copiezi cifrele).')
                                    ->warning()->send();

                                return;
                            }

                            $set('latitude', round($hit['lat'], 7));
                            $set('longitude', round($hit['lng'], 7));
                            Notification::make()->title('Locație găsită')->body($hit['label'])->success()->send();
                        }),
                    Forms\Components\Actions\Action::make('testWaze')
                        ->label('Testează în Waze')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->color('gray')
                        ->url(fn (?Visitee $record) => $record?->wazeUrl(), shouldOpenInNewTab: true)
                        ->visible(fn (?Visitee $record) => (bool) $record?->wazeUrl()),
                ])->columnSpanFull(),
            ]),
            Forms\Components\Section::make('Vizite')->columns(2)->schema([
                Forms\Components\Textarea::make('objectives')->label('Obiective')
                    ->placeholder("ex.\n• citim împreună un text încurajator\n• întrebăm dacă are nevoie de cumpărături\n• ajutăm la conectarea la întruniri")
                    ->helperText('Se copiază în fiecare vizită nouă; pot fi ajustate pe vizită.')
                    ->rows(4)->columnSpanFull(),
                Forms\Components\Select::make('preferred_time')->label('Moment preferat')
                    ->options(PreferredTime::class)->default(PreferredTime::Oricand)->required(),
                Forms\Components\TextInput::make('visit_frequency_days')->label('Frecvență dorită (zile)')
                    ->numeric()->default(30)->minValue(7)->required(),
                Forms\Components\Select::make('excludedPublishers')->label('Nu trimite acești vestitori (rude etc.)')
                    ->relationship('excludedPublishers', 'last_name')
                    ->getOptionLabelFromRecordUsing(fn (Publisher $r) => $r->full_name)
                    ->multiple()->preload()->searchable(['first_name', 'last_name'])->columnSpanFull(),
                Forms\Components\Toggle::make('active')->label('Activ (primește vizite)')->default(true),
                Forms\Components\Textarea::make('notes')->label('Observații')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['lastCompletedVisit', 'serviceGroup']))
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nume')->searchable()->sortable()
                    ->description(fn (Visitee $r) => collect([$r->address, $r->city])->filter()->implode(', ')),
                Tables\Columns\TextColumn::make('type')->label('Tip')->badge(),
                Tables\Columns\TextColumn::make('serviceGroup.name')->label('Grupa')->badge()->color('gray')->sortable(),
                Tables\Columns\TextColumn::make('phone')->label('Telefon')->toggleable(),
                Tables\Columns\TextColumn::make('lastCompletedVisit.completed_at')->label('Ultima vizită')
                    ->date('d.m.Y')->placeholder('niciodată')
                    ->description(fn (Visitee $r) => $r->lastCompletedVisit?->completed_at?->locale('ro')->diffForHumans())
                    ->color(fn (Visitee $r) => ! \App\Support\Features::simple() && ($r->daysSinceLastVisit() ?? 9999) > $r->visit_frequency_days ? 'danger' : null),
                Tables\Columns\IconColumn::make('has_location')->label('GPS')->boolean()
                    ->state(fn (Visitee $r) => $r->hasLocation())->toggleable(),
                Tables\Columns\IconColumn::make('active')->label('Activ')->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('service_group_id')->label('Grupa de serviciu')
                    ->relationship('serviceGroup', 'name')
                    ->default(\App\Support\Access::myGroupId()),
                Tables\Filters\SelectFilter::make('type')->label('Tip')->options(VisiteeType::class),
                Tables\Filters\TernaryFilter::make('active')->label('Activ')->default(true),
            ])
            ->actions([
                Tables\Actions\Action::make('waze')->label('Waze')->icon('heroicon-o-map')->color('info')
                    ->url(fn (Visitee $r) => $r->wazeUrl(), shouldOpenInNewTab: true)
                    ->visible(fn (Visitee $r) => (bool) $r->wazeUrl()),
                Tables\Actions\Action::make('maps')->label('Maps')->icon('heroicon-o-map-pin')->color('gray')
                    ->url(fn (Visitee $r) => $r->mapsUrl(), shouldOpenInNewTab: true)
                    ->visible(fn (Visitee $r) => (bool) $r->mapsUrl()),
                Tables\Actions\ViewAction::make()->hidden(fn ($record) => static::canEdit($record)),
                    Tables\Actions\EditAction::make()->visible(fn ($record) => static::canEdit($record)),
            ])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()])
            ->defaultSort('name');
    }

    /** Toți supraveghetorii văd tot; modifică doar în grupa lor (coordonatorul oriunde). */
    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return \App\Support\Access::ownsGroup($record->service_group_id);
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return \App\Support\Access::ownsGroup($record->service_group_id);
    }

    public static function canDeleteAny(): bool
    {
        return \App\Support\Access::isCoordinator();
    }

    public static function getRelations(): array
    {
        return [\App\Filament\RelationManagers\NeedsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVisitees::route('/'),
            'create' => Pages\CreateVisitee::route('/create'),
            'edit' => Pages\EditVisitee::route('/{record}/edit'),
        ];
    }
}

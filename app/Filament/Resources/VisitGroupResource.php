<?php

namespace App\Filament\Resources;

use App\Enums\GroupType;
use App\Enums\PreferredTime;
use App\Filament\Resources\VisitGroupResource\Pages;
use App\Models\Publisher;
use App\Models\VisitGroup;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VisitGroupResource extends Resource
{
    protected static ?string $model = VisitGroup::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationGroup = 'Congregație';
    protected static ?string $modelLabel = 'echipă de vizitare';
    protected static ?string $pluralModelLabel = 'Echipe de vizitare';
    protected static ?int $navigationSort = 3;

    public const DAYS = [
        'luni' => 'Luni', 'marti' => 'Marți', 'miercuri' => 'Miercuri', 'joi' => 'Joi',
        'vineri' => 'Vineri', 'sambata' => 'Sâmbătă', 'duminica' => 'Duminică',
    ];

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Componență')->columns(2)->schema([
                Forms\Components\Select::make('members')->label('Vestitori (de regulă 2)')
                    ->relationship(
                        name: 'members',
                        titleAttribute: 'last_name',
                        modifyQueryUsing: fn (Builder $query) => \App\Support\Access::scopeByGroup($query)->where('can_visit', true)->where('active', true)->orderBy('last_name'),
                    )
                    ->getOptionLabelFromRecordUsing(fn (Publisher $r) => $r->titled_name)
                    ->multiple()->preload()->searchable(['first_name', 'last_name'])
                    ->minItems(1)->maxItems(3)->required()
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('name')->label('Nume echipă')
                    ->placeholder('Se completează automat (ex. „Familia Popescu”)'),
                Forms\Components\Placeholder::make('sg_info')->label('Grupa de serviciu (automat)')
                    ->content(fn (?VisitGroup $record) => $record?->serviceGroup?->name ?? 'Se stabilește după membri'),
                Forms\Components\Placeholder::make('type_info')->label('Tip (automat)')
                    ->content(fn (?VisitGroup $record) => $record?->type
                        ? $record->type->getLabel().' — poate vizita: '.implode(', ', $record->type->allowedVisiteeTypes())
                        : 'Se stabilește după salvare'),
            ]),
            Forms\Components\Section::make('Disponibilitate')->columns(3)->schema([
                Forms\Components\TextInput::make('zone')->label('Zonă')
                    ->helperText('Gol = zona primului membru.'),
                Forms\Components\TextInput::make('max_visits_per_campaign')->label('Max. vizite pe lună')
                    ->numeric()->minValue(1)->maxValue(20)->default(config('vizite.default_max_visits_per_campaign', 2))->required(),
                Forms\Components\Select::make('preferred_time')->label('Moment preferat')
                    ->options(PreferredTime::class)->default(PreferredTime::Oricand)->required(),
                Forms\Components\CheckboxList::make('available_days')->label('Zile disponibile')
                    ->helperText('Nimic bifat = orice zi.')
                    ->options(self::DAYS)->columns(7)->columnSpanFull(),
                Forms\Components\Toggle::make('active')->label('Activă')->default(true),
                Forms\Components\Textarea::make('notes')->label('Observații')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['members', 'serviceGroup']))
            ->columns([
                Tables\Columns\TextColumn::make('serviceGroup.name')->label('Grupa de serviciu')->badge()->color('gray')->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Echipă')->searchable()->sortable()
                    ->description(fn (VisitGroup $r) => $r->membersLabel()),
                Tables\Columns\TextColumn::make('type')->label('Tip')->badge(),
                Tables\Columns\TextColumn::make('zone')->label('Zonă')
                    ->state(fn (VisitGroup $r) => $r->effectiveZone())->badge()->color('gray'),
                Tables\Columns\IconColumn::make('has_car')->label('Mașină')->boolean()
                    ->state(fn (VisitGroup $r) => $r->hasCar()),
                Tables\Columns\TextColumn::make('away')->label('Absențe (30 zile)')
                    ->state(fn (VisitGroup $r) => $r->absencesBetween(now(), now()->addDays(30))
                        ->map(fn ($a) => $a->publisher?->first_name.': '.$a->label())->implode('; ') ?: null)
                    ->badge()->color('warning')->placeholder('')->wrap()->toggleable()
                    ->visible(fn () => \App\Support\Features::on('absente')),
                Tables\Columns\TextColumn::make('max_visits_per_campaign')->label('Max/lună')->alignCenter(),
                Tables\Columns\TextColumn::make('visits_count')->label('Total vizite')->counts('visits')->alignCenter(),
                Tables\Columns\IconColumn::make('active')->label('Activă')->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('service_group_id')->label('Grupa de serviciu')
                    ->relationship('serviceGroup', 'name')
                    ->default(\App\Support\Access::myGroupId()),
                Tables\Filters\SelectFilter::make('type')->label('Tip')->options(GroupType::class),
                Tables\Filters\TernaryFilter::make('active')->label('Activă'),
            ])
            ->actions([Tables\Actions\ViewAction::make()->hidden(fn ($record) => static::canEdit($record)),
                    Tables\Actions\EditAction::make()->visible(fn ($record) => static::canEdit($record))])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()])
            ->defaultSort('service_group_id');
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVisitGroups::route('/'),
            'create' => Pages\CreateVisitGroup::route('/create'),
            'edit' => Pages\EditVisitGroup::route('/{record}/edit'),
        ];
    }
}

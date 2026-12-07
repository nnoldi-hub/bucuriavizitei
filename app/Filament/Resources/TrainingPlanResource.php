<?php

namespace App\Filament\Resources;

use App\Enums\Gender;
use App\Enums\Privilege;
use App\Filament\Resources\TrainingPlanResource\Pages;
use App\Filament\Resources\TrainingPlanResource\RelationManagers\ActivitiesRelationManager;
use App\Models\Publisher;
use App\Models\TrainingPlan;
use App\Support\Access;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Instruirea fraților tineri capabili să-și asume responsabilități. */
class TrainingPlanResource extends Resource
{
    protected static ?string $model = TrainingPlan::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationGroup = 'Păstorire';
    protected static ?string $modelLabel = 'parcurs de instruire';
    protected static ?string $pluralModelLabel = 'Instruirea fraților';
    protected static ?int $navigationSort = 3;

    /** Bătrânii; și îndrumătorii (ex. un slujitor auxiliar) pentru fratele lor. */
    public static function canViewAny(): bool
    {
        return \App\Support\Features::on('instruire')
            && (Access::isElder() || TrainingPlan::where('mentor_id', Access::myPublisherId() ?? 0)->exists());
    }

    public static function canCreate(): bool
    {
        return Access::isElder();
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return Access::isElder() || $record->mentor_id === Access::myPublisherId();
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return Access::isElder();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\Select::make('publisher_id')->label('Fratele instruit')
                    ->options(fn () => Publisher::where('active', true)->where('gender', Gender::Frate->value)
                        ->where(fn ($q) => $q->whereNull('privilege')->orWhere('privilege', Privilege::Slujitor->value))
                        ->where('is_elderly', false)->orderBy('last_name')->get()
                        ->mapWithKeys(fn (Publisher $p) => [$p->id => $p->full_name
                            .($p->age ? " ({$p->age} ani)" : '')
                            .($p->privilege ? ' – '.$p->privilege->getLabel() : '')]))
                    ->searchable()->required()
                    ->disabled(fn () => ! Access::isElder()),
                Forms\Components\Select::make('mentor_id')->label('Îndrumător')
                    ->options(fn () => Publisher::where('active', true)
                        ->whereIn('privilege', [Privilege::Batran->value, Privilege::Slujitor->value])
                        ->orderByRaw("privilege = 'batran' desc")->orderBy('last_name')->get()
                        ->mapWithKeys(fn (Publisher $p) => [$p->id => $p->full_name.' – '.$p->privilege->getLabel()]))
                    ->default(fn () => Access::myPublisherId())
                    ->searchable()
                    ->disabled(fn () => ! Access::isElder()),
                Forms\Components\DatePicker::make('started_on')->label('Început')->native(false)->displayFormat('d.m.Y')
                    ->default(now())->required(),
                Forms\Components\Toggle::make('active')->label('Activ')->default(true)->inline(false),
                Forms\Components\CheckboxList::make('areas')->label('Domenii urmărite')
                    ->options(config('vizite.training_areas'))->columns(2)->columnSpanFull(),
                Forms\Components\Textarea::make('goals')->label('Obiective (formulate pozitiv)')->rows(3)->columnSpanFull()
                    ->placeholder("ex.\n• să conducă singur o întrunire pentru serviciul de teren până în martie\n• să însoțească de 3 ori un bătrân la păstorire"),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['publisher.serviceGroup', 'mentor'])
                ->withCount(['activities', 'activities as recent_count' => fn ($q) => $q->where('done_on', '>=', now()->subMonths(3))])
                ->withMax('activities', 'done_on'))
            ->columns([
                Tables\Columns\TextColumn::make('publisher.last_name')->label('Frate')
                    ->formatStateUsing(fn (TrainingPlan $r) => $r->publisher?->full_name)
                    ->description(fn (TrainingPlan $r) => collect([$r->publisher?->age ? $r->publisher->age.' ani' : null, $r->publisher?->privilege?->getLabel(), $r->publisher?->serviceGroup?->name])->filter()->implode(' · '))
                    ->searchable(['first_name', 'last_name']),
                Tables\Columns\TextColumn::make('mentor.full_name')->label('Îndrumător')->placeholder('—'),
                Tables\Columns\TextColumn::make('areas')->label('Domenii')
                    ->formatStateUsing(fn ($state) => collect((array) $state)->map(fn ($a) => \Illuminate\Support\Str::before(config("vizite.training_areas.$a", $a), ' ('))->implode(', '))
                    ->wrap()->limit(80)->toggleable(),
                Tables\Columns\TextColumn::make('recent_count')->label('Activități (3 luni)')->alignCenter()
                    ->color(fn ($state) => $state ? 'success' : 'warning')->weight('bold'),
                Tables\Columns\TextColumn::make('activities_max_done_on')->label('Ultima')->date('d.m.Y')->placeholder('—'),
                Tables\Columns\IconColumn::make('active')->label('Activ')->boolean(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('active')->label('Activ')->default(true),
                Tables\Filters\Filter::make('mine')->label('Pe care îi îndrum eu')
                    ->query(fn (Builder $query) => $query->where('mentor_id', Access::myPublisherId() ?? 0)),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('Deschide')->visible(fn ($record) => static::canEdit($record)),
            ]);
    }

    public static function getRelations(): array
    {
        return [ActivitiesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTrainingPlans::route('/'),
            'create' => Pages\CreateTrainingPlan::route('/create'),
            'edit' => Pages\EditTrainingPlan::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources;

use App\Enums\Gender;
use App\Enums\VisitStatus;
use App\Filament\Resources\ServiceGroupResource\Pages;
use App\Filament\Resources\ServiceGroupResource\RelationManagers;
use App\Models\Publisher;
use App\Models\ServiceGroup;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ServiceGroupResource extends Resource
{
    protected static ?string $model = ServiceGroup::class;

    protected static ?string $navigationIcon = 'heroicon-o-home-modern';
    protected static ?string $navigationGroup = 'Congregație';
    protected static ?string $modelLabel = 'grupă de serviciu';
    protected static ?string $pluralModelLabel = 'Grupe de serviciu';
    protected static ?int $navigationSort = 0;

    protected static function brothers(?ServiceGroup $record): array
    {
        return Publisher::active()->where('gender', Gender::Frate->value)
            ->orderByRaw('service_group_id = ? desc', [$record?->id ?? 0])
            ->orderBy('last_name')->get()
            ->mapWithKeys(fn (Publisher $p) => [$p->id => $p->full_name.($p->service_group_id === $record?->id ? '' : ' (altă grupă)')])
            ->all();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(3)->schema([
                Forms\Components\TextInput::make('name')->label('Nume')->required()->placeholder('Grupa 1')
                    ->disabled(fn () => ! \App\Support\Access::isCoordinator()),
                Forms\Components\Select::make('overseer_id')->label('Supraveghetor de grupă')
                    ->options(fn (?ServiceGroup $record) => static::brothers($record))->searchable()
                    ->disabled(fn () => ! \App\Support\Access::isCoordinator()),
                Forms\Components\Select::make('assistant_id')->label('Asistent')
                    ->options(fn (?ServiceGroup $record) => static::brothers($record))->searchable()
                    ->disabled(fn () => ! \App\Support\Access::isCoordinator()),
                Forms\Components\Select::make('neighbor_ids')->label('Grupe vecine (aproape geografic)')
                    ->options(fn (?ServiceGroup $record) => ServiceGroup::when($record, fn ($q) => $q->whereKeyNot($record->id))
                        ->orderBy('sort')->pluck('name', 'id')->all())
                    ->multiple()
                    ->afterStateHydrated(fn ($component, ?ServiceGroup $record) => $component->state($record?->neighbors()->pluck('service_groups.id')->all() ?? []))
                    ->dehydrated(false)
                    ->disabled(fn () => ! \App\Support\Access::isCoordinator())
                    ->helperText('La repartizare: întâi echipe din grupă, apoi din grupele vecine, apoi din restul congregației.')
                    ->columnSpan(2),
                Forms\Components\TextInput::make('sort')->label('Ordine')->numeric()->default(0),
                Forms\Components\Textarea::make('notes')->label('Observații')->rows(2)->columnSpan(2),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['overseer', 'assistant'])
                ->withCount([
                    'publishers' => fn ($q) => $q->where('active', true),
                    'publishers as visitors_count' => fn ($q) => $q->where('active', true)->where('can_visit', true),
                    'visitees' => fn ($q) => $q->where('active', true),
                    'visitGroups' => fn ($q) => $q->where('active', true),
                    'needs as open_needs_count' => fn ($q) => $q->whereIn('status', \App\Enums\NeedStatus::openValues()),
                    'visitees as not_visited_count' => fn ($q) => $q->where('active', true)
                        ->whereDoesntHave('visits', fn ($v) => $v->where('status', VisitStatus::Efectuata->value)
                            ->where('completed_at', '>=', now()->subDays(30))),
                ]))
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Grupa')->weight('bold')->sortable(),
                Tables\Columns\TextColumn::make('overseer.full_name')->label('Supraveghetor')->placeholder('—')
                    ->description(fn (ServiceGroup $r) => $r->assistant ? 'Asistent: '.$r->assistant->full_name : null),
                Tables\Columns\TextColumn::make('neighbors.name')->label('Vecine')->badge()->color('gray')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('publishers_count')->label('Vestitori')->alignCenter(),
                Tables\Columns\TextColumn::make('visitees_count')->label('Vizitați')->alignCenter()
                    ->tooltip('Frați, surori și familii care primesc vizite'),
                Tables\Columns\TextColumn::make('not_visited_count')->label('Nevizitați 30 zile')->alignCenter()
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success')->weight('bold')
                    ->visible(fn () => ! \App\Support\Features::simple()),
                Tables\Columns\TextColumn::make('open_needs_count')->label('Nevoi')->alignCenter(),
                Tables\Columns\TextColumn::make('visit_groups_count')->label('Echipe')->alignCenter(),
                Tables\Columns\TextColumn::make('visitors_count')->label('Vizitatori')->alignCenter(),
                Tables\Columns\TextColumn::make('balance')->label('Acoperire')
                    ->state(function (ServiceGroup $r) {
                        $capacity = $r->visitGroups()->where('active', true)->sum('max_visits_per_campaign');

                        return $r->visitees_count === 0 ? '—' : ($capacity >= $r->visitees_count ? 'Suficient' : 'Au nevoie de ajutor');
                    })
                    ->badge()
                    ->color(fn ($state) => match ($state) { 'Suficient' => 'success', 'Au nevoie de ajutor' => 'warning', default => 'gray' })
                    ->tooltip('Compară vizitele lunare posibile ale echipelor grupei cu numărul celor vizitați')
                    ->visible(fn () => ! \App\Support\Features::simple()),
            ])
            ->recordUrl(fn (ServiceGroup $r) => static::getUrl('view', ['record' => $r]))
            ->recordClasses(fn (ServiceGroup $r) => \App\Support\Access::isLimited() && \App\Support\Access::ownsGroup($r->id) ? 'bg-primary-50 dark:bg-primary-950' : null)
            ->actions([
                Tables\Actions\ViewAction::make()->label('Deschide')->url(fn (ServiceGroup $r) => static::getUrl('view', ['record' => $r])),
            ])
            ->defaultSort('sort');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\VisiteesRelationManager::class,
            \App\Filament\RelationManagers\NeedsRelationManager::class,
            RelationManagers\VisitGroupsRelationManager::class,
            RelationManagers\PublishersRelationManager::class,
        ];
    }

    /** Toți supraveghetorii văd tot; modifică doar în grupa lor (coordonatorul oriunde). */
    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return \App\Support\Access::ownsGroup($record->id);
    }

    public static function canCreate(): bool
    {
        return \App\Support\Access::isCoordinator();
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return \App\Support\Access::isCoordinator();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListServiceGroups::route('/'),
            'create' => Pages\CreateServiceGroup::route('/create'),
            'view' => Pages\ViewServiceGroup::route('/{record}'),
            'edit' => Pages\EditServiceGroup::route('/{record}/edit'),
        ];
    }
}

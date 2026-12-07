<?php

namespace App\Filament\Pages;

use App\Enums\Privilege;
use App\Filament\Resources\ShepherdingVisitResource;
use App\Models\Household;
use App\Models\Publisher;
use App\Models\ShepherdingContact;
use App\Services\HouseholdBuilder;
use App\Support\Access;
use Carbon\Carbon;
use Filament\Actions\Action as PageAction;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Pentru bătrâni: legătura cu fiecare FAMILIE din congregație – ultimul contact de păstorire
 * (vizită, discuție la întrunire, în predicare, telefon) și bătrânul care se îngrijește de ea.
 */
class SituatiaPastoririi extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-home';
    protected static ?string $navigationGroup = 'Păstorire';
    protected static ?string $navigationLabel = 'Familiile congregației';
    protected static ?string $title = 'Legătura cu fiecare familie';
    protected static ?string $slug = 'familii';
    protected static ?int $navigationSort = 0;
    protected static string $view = 'filament.pages.situatia-pastoririi';

    public static function canAccess(): bool
    {
        return \App\Support\Features::on('pastorire') && Access::isElder();
    }

    protected static function elderOptions(): array
    {
        return Publisher::where('active', true)->where('privilege', Privilege::Batran->value)->with('serviceGroup')
            ->orderBy('last_name')->get()
            ->mapWithKeys(fn ($p) => [$p->id => $p->full_name.($p->serviceGroup ? ' · '.$p->serviceGroup->name : '')])->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            PageAction::make('build')->label('Formează familiile')->icon('heroicon-o-user-group')->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Vestitorii fără familie sunt grupați automat: soții și cei cu aceeași adresă și același nume împreună, ceilalți separat. Poți corecta apoi din fișa vestitorului → „Familia”.')
                ->action(fn (HouseholdBuilder $b) => Notification::make()->title('Familii noi: '.$b->build())->success()->send()),
            PageAction::make('distribute')->label('Împarte familiile între bătrâni')->icon('heroicon-o-arrows-right-left')
                ->modalDescription('Familiile fără bătrân responsabil se împart echilibrat între bătrânii din aceeași grupă de serviciu (niciun bătrân nu primește propria familie).')
                ->form([
                    Forms\Components\Select::make('groups')->label('Doar pentru grupele')->placeholder('Toate grupele')
                        ->options(fn () => \App\Models\ServiceGroup::orderBy('sort')->pluck('name', 'id')->all())->multiple(),
                ])
                ->action(fn (array $data, HouseholdBuilder $b) => Notification::make()
                    ->title('Familii atribuite: '.$b->distributeAmongElders($data['groups'] ?: null))->success()->send()),
        ];
    }

    public function table(Table $table): Table
    {
        $months = (int) config('vizite.shepherding_months', 12);
        $me = Access::myPublisherId();

        return $table
            ->query(Household::query()->with(['members', 'serviceGroup', 'elder'])
                ->whereHas('members', fn ($q) => $q->where('active', true))
                ->addSelect([
                    'last_contact' => ShepherdingContact::select('contacted_on')->whereColumn('household_id', 'households.id')
                        ->orderByDesc('contacted_on')->limit(1),
                    'last_kind' => ShepherdingContact::select('kind')->whereColumn('household_id', 'households.id')
                        ->orderByDesc('contacted_on')->orderByDesc('id')->limit(1),
                ]))
            ->defaultSort('last_contact')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Familia')->weight('bold')->searchable()->sortable()
                    ->description(fn (Household $r) => $r->members->count() > 1 ? $r->membersLabel() : null),
                Tables\Columns\TextColumn::make('serviceGroup.name')->label('Grupa')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('elder.full_name')->label('Bătrân responsabil')->placeholder('— nimeni încă')
                    ->color(fn (Household $r) => $r->elder_id === $me && $me ? 'primary' : null),
                Tables\Columns\TextColumn::make('last_contact')->label('Ultimul contact')->sortable()
                    ->formatStateUsing(fn ($state) => $state ? Carbon::parse($state)->format('d.m.Y') : null)
                    ->placeholder('niciunul notat')
                    ->description(fn (Household $r) => $r->last_kind ? (ShepherdingContact::KINDS[$r->last_kind] ?? null) : null)
                    ->color(fn ($state) => ! $state || Carbon::parse($state)->lt(now()->subMonths($months)) ? 'danger' : 'success'),
            ])
            ->filters([
                Tables\Filters\Filter::make('mine')->label('Familiile mele')
                    ->default((bool) ($me && Household::where('elder_id', $me)->exists()))
                    ->query(fn (Builder $query) => $query->where('elder_id', $me ?? 0)),
                Tables\Filters\SelectFilter::make('service_group_id')->label('Grupa de serviciu')->relationship('serviceGroup', 'name'),
                Tables\Filters\Filter::make('due')->label("Fără contact de peste {$months} luni")
                    ->query(fn (Builder $query) => $query->whereDoesntHave('contacts', fn ($q) => $q
                        ->where('contacted_on', '>=', now()->subMonths($months)))),
                Tables\Filters\Filter::make('no_elder')->label('Fără bătrân responsabil')
                    ->query(fn (Builder $query) => $query->whereNull('elder_id')),
            ])
            ->actions([
                Tables\Actions\Action::make('contact')->label('Am stat de vorbă')->icon('heroicon-o-chat-bubble-left-right')->button()
                    ->modalHeading(fn (Household $r) => 'Contact cu '.$r->name)
                    ->modalDescription('Se notează doar data și ocazia – nimic din discuție.')
                    ->form([
                        Forms\Components\Radio::make('kind')->label('Unde / cum')
                            ->options(collect(ShepherdingContact::KINDS)->except('vizita')->all())->default('intrunire')->required(),
                        Forms\Components\DatePicker::make('contacted_on')->label('Data')->native(false)->displayFormat('d.m.Y')
                            ->default(now())->maxDate(now())->required(),
                    ])
                    ->action(function (Household $record, array $data) {
                        $record->contacts()->create($data + ['elder_id' => Access::myPublisherId()]);
                        Notification::make()->title('Notat. Mulțumim pentru grijă! 🙂')->success()->send();
                    }),
                Tables\Actions\Action::make('plan')->label('Planifică vizită')->icon('heroicon-o-calendar-days')->color('gray')
                    ->url(fn (Household $r) => ShepherdingVisitResource::getUrl('create', [
                        'publisher' => $r->members->where('active', true)->sortByDesc(fn ($m) => $m->age ?? 0)->first()?->id,
                    ])),
                Tables\Actions\Action::make('elder')->label('Bătrân responsabil')->icon('heroicon-o-user')->color('gray')
                    ->fillForm(fn (Household $r) => ['elder_id' => $r->elder_id])
                    ->form([Forms\Components\Select::make('elder_id')->label('Bătrânul care se îngrijește în primul rând')
                        ->options(static::elderOptions())->searchable()])
                    ->action(fn (Household $record, array $data) => $record->update(['elder_id' => $data['elder_id']])),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('assign')->label('Atribuie unui bătrân')->icon('heroicon-o-user')
                    ->form([Forms\Components\Select::make('elder_id')->label('Bătrân')->options(static::elderOptions())->searchable()->required()])
                    ->action(fn (Collection $records, array $data) => Household::whereIn('id', $records->pluck('id'))->update(['elder_id' => $data['elder_id']]))
                    ->deselectRecordsAfterCompletion(),
            ]);
    }
}

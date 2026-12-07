<?php

namespace App\Filament\Widgets;

use App\Enums\VisitStatus;
use App\Filament\Resources\ServiceGroupResource;
use App\Models\ServiceGroup;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

/** Pe pagina principală: situația pe fiecare grupă de serviciu. */
class ServiceGroupsOverview extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Pe grupe de serviciu';

    public static function canView(): bool
    {
        return ! \App\Support\Features::simple();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(ServiceGroup::query()->with('overseer')->withCount([
                'visitees' => fn ($q) => $q->where('active', true),
                'visitGroups' => fn ($q) => $q->where('active', true),
                'visitees as not_visited_count' => fn ($q) => $q->where('active', true)
                    ->whereDoesntHave('visits', fn ($v) => $v->where('status', VisitStatus::Efectuata->value)
                        ->where('completed_at', '>=', now()->subDays(30))),
            ]))
            ->paginated(false)
            ->defaultSort('sort')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Grupa')->weight('bold'),
                Tables\Columns\TextColumn::make('overseer.full_name')->label('Supraveghetor')->placeholder('—'),
                Tables\Columns\TextColumn::make('visitees_count')->label('Vizitați')->alignCenter(),
                Tables\Columns\TextColumn::make('not_visited_count')->label('Nevizitați 30 zile')->alignCenter()
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success')->weight('bold'),
                Tables\Columns\TextColumn::make('visit_groups_count')->label('Echipe')->alignCenter(),
            ])
            ->recordUrl(fn (ServiceGroup $r) => ServiceGroupResource::getUrl('view', ['record' => $r]));
    }
}

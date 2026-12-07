<?php

namespace App\Filament\Resources\ServiceGroupResource\RelationManagers;

use App\Enums\VisitStatus;
use App\Filament\Resources\VisiteeResource;
use App\Models\Visit;
use App\Models\Visitee;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Cei vizitați din grupă: când au fost vizitați și ce nevoi s-au raportat. */
class VisiteesRelationManager extends RelationManager
{
    protected static string $relationship = 'visitees';

    protected static ?string $title = 'Frați și familii vizitate';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->where('active', true)->with(['lastCompletedVisit.visitGroup']))
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nume')->searchable()
                    ->description(fn (Visitee $r) => collect([$r->address, $r->city])->filter()->implode(', ')),
                Tables\Columns\TextColumn::make('type')->label('Tip')->badge(),
                Tables\Columns\TextColumn::make('lastCompletedVisit.completed_at')->label('Ultima vizită')
                    ->date('d.m.Y')->placeholder('niciodată')
                    ->description(fn (Visitee $r) => $r->lastCompletedVisit?->visitGroup?->name)
                    ->color(fn (Visitee $r) => ($r->daysSinceLastVisit() ?? 9999) > $r->visit_frequency_days ? 'danger' : 'success'),
                Tables\Columns\TextColumn::make('next')->label('Următoarea')
                    ->state(fn (Visitee $r) => $r->visits()->whereIn('status', [VisitStatus::Programata->value, VisitStatus::Reprogramata->value])
                        ->orderBy('scheduled_at')->first()?->scheduled_at?->format('d.m.Y'))
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('open_needs')->label('Nevoi deschise')
                    ->state(fn (Visitee $r) => $r->needs()->open()->get()->map(fn ($n) => $n->type->getLabel())->implode(', ') ?: null)
                    ->badge()->color('warning')->placeholder('—')
                    ->tooltip(fn (Visitee $r) => $r->lastCompletedVisit?->report),
            ])
            ->actions([
                Tables\Actions\Action::make('open')->label('Fișa')->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Visitee $r) => VisiteeResource::getUrl('edit', ['record' => $r])),
            ])
            ->defaultSort('name');
    }
}

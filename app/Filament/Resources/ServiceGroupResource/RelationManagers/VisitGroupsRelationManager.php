<?php

namespace App\Filament\Resources\ServiceGroupResource\RelationManagers;

use App\Filament\Resources\VisitGroupResource;
use App\Models\VisitGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class VisitGroupsRelationManager extends RelationManager
{
    protected static string $relationship = 'visitGroups';

    protected static ?string $title = 'Echipe de vizitare';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->where('active', true)->with('members'))
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Echipă')->description(fn (VisitGroup $r) => $r->membersLabel()),
                Tables\Columns\TextColumn::make('type')->label('Tip')->badge(),
                Tables\Columns\IconColumn::make('car')->label('Mașină')->boolean()->state(fn (VisitGroup $r) => $r->hasCar()),
                Tables\Columns\TextColumn::make('max_visits_per_campaign')->label('Max/lună')->alignCenter(),
            ])
            ->actions([
                Tables\Actions\Action::make('open')->label('Deschide')->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (VisitGroup $r) => VisitGroupResource::getUrl('edit', ['record' => $r])),
            ]);
    }
}

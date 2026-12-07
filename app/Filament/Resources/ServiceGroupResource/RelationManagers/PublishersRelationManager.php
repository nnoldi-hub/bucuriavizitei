<?php

namespace App\Filament\Resources\ServiceGroupResource\RelationManagers;

use App\Filament\Resources\PublisherResource;
use App\Models\Publisher;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class PublishersRelationManager extends RelationManager
{
    protected static string $relationship = 'publishers';

    protected static ?string $title = 'Vestitori';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->where('active', true)->with('visitGroups'))
            ->columns([
                Tables\Columns\TextColumn::make('last_name')->label('Nume')->searchable()->sortable()
                    ->formatStateUsing(fn (Publisher $r) => $r->full_name),
                Tables\Columns\TextColumn::make('birth_date')->label('Vârsta')->sortable()
                    ->formatStateUsing(fn ($state) => $state ? \Carbon\Carbon::parse($state)->age.' ani' : null)->placeholder('—'),
                Tables\Columns\TextColumn::make('phone')->label('Telefon'),
                Tables\Columns\ToggleColumn::make('can_visit')->label('S-a oferit')
                    ->disabled(fn (Publisher $record) => ! \App\Support\Access::ownsGroup($record->service_group_id)),
                Tables\Columns\TextColumn::make('visitGroups.name')->label('Echipă')->badge()->color('gray')->placeholder('—'),
                Tables\Columns\IconColumn::make('is_elderly')->label('Primește vizite')->boolean()
                    ->trueIcon('heroicon-o-heart')->trueColor('danger')->falseIcon('heroicon-o-minus')->falseColor('gray'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('can_visit')->label('S-a oferit'),
                Tables\Filters\TernaryFilter::make('is_elderly')->label('Primește vizite'),
            ])
            ->actions([
                Tables\Actions\Action::make('open')->label('Fișa')->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Publisher $r) => PublisherResource::getUrl('edit', ['record' => $r])),
            ])
            ->defaultSort('last_name');
    }
}

<?php

namespace App\Filament\RelationManagers;

use App\Enums\NeedStatus;
use App\Filament\Resources\NeedResource;
use App\Models\Need;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Nevoile deschise – folosit pe pagina grupei de serviciu și pe fișa celui vizitat. */
class NeedsRelationManager extends RelationManager
{
    protected static string $relationship = 'needs';

    protected static ?string $title = 'Ajutor practic';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['visitee', 'assignee']))
            ->columns([
                Tables\Columns\TextColumn::make('type')->label('Nevoie')->badge()->color('gray')
                    ->description(fn (Need $r) => \Illuminate\Support\Str::limit((string) $r->description, 50)),
                Tables\Columns\TextColumn::make('visitee.name')->label('Pentru'),
                Tables\Columns\TextColumn::make('assignee.full_name')->label('Cine se ocupă')->placeholder('⚠ nimeni'),
                Tables\Columns\TextColumn::make('due_on')->label('Termen')->date('d.m.Y')
                    ->color(fn (Need $r) => $r->isOverdue() ? 'danger' : null),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('Status')->options(NeedStatus::class)
                    ->multiple()->default(NeedStatus::openValues()),
            ])
            ->actions([
                Tables\Actions\Action::make('open')->label('Deschide')->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Need $r) => NeedResource::getUrl('edit', ['record' => $r])),
            ])
            ->defaultSort('due_on');
    }
}

<?php

namespace App\Filament\Resources\TrainingPlanResource\RelationManagers;

use App\Models\TrainingActivity;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Ce a făcut fratele și ce i s-a spus (apreciere + sugestii). */
class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $title = 'Activități și încurajări';

    public function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            Forms\Components\DatePicker::make('done_on')->label('Data')->native(false)->displayFormat('d.m.Y')->default(now())->required(),
            Forms\Components\Select::make('area')->label('Domeniu')->options(config('vizite.training_areas'))->required(),
            Forms\Components\TextInput::make('description')->label('Ce a făcut')->required()->columnSpanFull()
                ->placeholder('ex. a pregătit și a prezentat o idee biblică la vizita la Sr. Ana'),
            Forms\Components\Textarea::make('feedback')->label('Apreciere și sugestii')->rows(3)->columnSpanFull()
                ->placeholder("Ce a făcut bine…\nCe poate îmbunătăți data viitoare…"),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('done_on')->label('Data')->date('d.m.Y')->sortable(),
                Tables\Columns\TextColumn::make('area')->label('Domeniu')->badge()->color('gray')
                    ->formatStateUsing(fn (TrainingActivity $r) => \Illuminate\Support\Str::before($r->areaLabel(), ' (')),
                Tables\Columns\TextColumn::make('description')->label('Ce a făcut')->wrap()
                    ->description(fn (TrainingActivity $r) => $r->source !== 'manual' ? '↺ '.(TrainingActivity::SOURCES[$r->source] ?? $r->source).' (automat)' : null),
                Tables\Columns\TextColumn::make('feedback')->label('Apreciere / sugestii')->wrap()->limit(120)
                    ->placeholder('— adaugă o încurajare')
                    ->color(fn ($state) => $state ? null : 'warning'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('area')->label('Domeniu')->options(config('vizite.training_areas')),
                Tables\Filters\Filter::make('no_feedback')->label('Fără apreciere încă')
                    ->query(fn ($query) => $query->whereNull('feedback')),
            ])
            ->headerActions([Tables\Actions\CreateAction::make()->label('Adaugă activitate')])
            ->actions([
                Tables\Actions\EditAction::make()->label(fn (TrainingActivity $r) => $r->feedback ? 'Modifică' : 'Adaugă apreciere'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('done_on', 'desc');
    }
}

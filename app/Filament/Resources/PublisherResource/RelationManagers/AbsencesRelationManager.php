<?php

namespace App\Filament\Resources\PublisherResource\RelationManagers;

use App\Models\Absence;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Perioadele în care vestitorul nu poate face vizite. */
class AbsencesRelationManager extends RelationManager
{
    protected static string $relationship = 'absences';

    protected static ?string $title = 'Absențe (plecat, bolnav…)';

    public static function absenceForm(): array
    {
        return [
            Forms\Components\DatePicker::make('starts_on')->label('De la')->required()
                ->native(false)->displayFormat('d.m.Y')->default(now()),
            Forms\Components\DatePicker::make('ends_on')->label('Până la (inclusiv)')->required()
                ->native(false)->displayFormat('d.m.Y')->afterOrEqual('starts_on'),
            Forms\Components\TextInput::make('reason')->label('Motiv (opțional)')
                ->placeholder('ex. concediu, plecat la copii, spital')->columnSpanFull(),
        ];
    }

    public function form(Form $form): Form
    {
        return $form->columns(2)->schema(static::absenceForm());
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('starts_on')->label('De la')->date('d.m.Y')->sortable(),
                Tables\Columns\TextColumn::make('ends_on')->label('Până la')->date('d.m.Y'),
                Tables\Columns\TextColumn::make('reason')->label('Motiv')->placeholder('—'),
                Tables\Columns\TextColumn::make('state')->label('')
                    ->state(fn (Absence $r) => $r->covers(now()) ? 'acum' : ($r->ends_on->isPast() ? 'trecută' : 'viitoare'))
                    ->badge()->color(fn ($state) => match ($state) { 'acum' => 'warning', 'viitoare' => 'info', default => 'gray' }),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Adaugă absență')
                    ->after(fn () => Notification::make()
                        ->title('Absență salvată')
                        ->body('Repartizarea va ocoli această perioadă. Vizitele deja programate în perioada asta apar la „Necesită atenție”.')
                        ->success()->send()),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->defaultSort('starts_on', 'desc');
    }
}

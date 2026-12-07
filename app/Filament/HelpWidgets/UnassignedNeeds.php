<?php

namespace App\Filament\HelpWidgets;

use App\Enums\NeedStatus;
use App\Models\Need;
use App\Services\HelpBoard;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Nevoi (transport, cumpărături…) pentru care încă nu s-a oferit nimeni. */
class UnassignedNeeds extends TableWidget
{
    protected int | string | array $columnSpan = 'full';

    /** Se încarcă odată cu pagina (fără cereri separate în fundal). */
    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    public static function query()
    {
        return Need::query()->open()->whereNull('assigned_publisher_id');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Cine ar putea ajuta?')
            ->description('Lucruri practice de care au nevoie frații în vârstă: transport la întruniri, cumpărături, un drum la farmacie.')
            ->query(static::query()->with(['visitee', 'serviceGroup']))
            ->emptyStateHeading('Fiecare nevoie are pe cineva 🙂')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->defaultSort('due_on')
            ->paginated([10, 25])
            ->columns([
                Tables\Columns\TextColumn::make('type')->label('Nevoie')->badge()->color('warning')
                    ->description(fn (Need $r) => \Illuminate\Support\Str::limit((string) $r->description, 60)),
                Tables\Columns\TextColumn::make('visitee.name')->label('Pentru')->weight('bold')
                    ->description(fn (Need $r) => collect([$r->visitee?->address, $r->visitee?->city])->filter()->implode(', ')),
                Tables\Columns\TextColumn::make('serviceGroup.name')->label('Grupa')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('created_at')->label('Din')->since(),
            ])
            ->actions([
                Tables\Actions\Action::make('me')->label('Mă ocup eu')->icon('heroicon-o-hand-raised')->button()
                    ->visible(fn () => (bool) auth()->user()?->publisher)
                    ->requiresConfirmation()
                    ->action(function (Need $record) {
                        $record->update(['assigned_publisher_id' => auth()->user()->publisher->id, 'status' => NeedStatus::InLucru]);
                        Notification::make()->title('Mulțumim! Nevoia e acum la tine.')->success()->send();
                    }),
                Tables\Actions\Action::make('assign')->label('Desemnează un frate')->icon('heroicon-o-user-plus')->color('gray')
                    ->form(fn (Need $record) => [
                        Forms\Components\Select::make('who')->label('Cine se ocupă')
                            ->options(HelpBoard::helperOptions($record->service_group_id))->required()->searchable(),
                    ])
                    ->action(function (Need $record, array $data) {
                        $record->update(['assigned_publisher_id' => (int) $data['who'], 'status' => NeedStatus::InLucru]);
                        Notification::make()->title('Atribuit – îi poți trimite detaliile pe WhatsApp din „Ajutor practic”.')->success()->send();
                    }),
            ]);
    }
}

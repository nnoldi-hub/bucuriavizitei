<?php

namespace App\Filament\HelpWidgets;

use App\Enums\VisitStatus;
use App\Models\Visit;
use App\Services\HelpBoard;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Vizite la care echipa nu mai poate ajunge. */
class UnableVisits extends TableWidget
{
    protected int | string | array $columnSpan = 'full';

    /** Se încarcă odată cu pagina (fără cereri separate în fundal). */
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    public static function query()
    {
        return Visit::query()->where('status', VisitStatus::NuPotAjunge->value);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('N-au mai putut ajunge – poate merge altcineva?')
            ->description('Uneori intervine ceva (o boală, o plecare). Dacă grupa ta are pe cineva liber, poate prelua.')
            ->query(static::query()->with(['visitee.serviceGroup', 'visitGroup']))
            ->emptyStateHeading('Nicio vizită rămasă fără echipă')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->paginated([10, 25])
            ->columns([
                Tables\Columns\TextColumn::make('visitee.name')->label('Cine')->weight('bold')
                    ->description(fn (Visit $r) => collect([$r->visitee?->address, $r->visitee?->city])->filter()->implode(', ')),
                Tables\Columns\TextColumn::make('visitee.serviceGroup.name')->label('Grupa')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('visitGroup.name')->label('Trebuia să meargă')->placeholder('—')
                    ->description(fn (Visit $r) => $r->unable_reason),
                Tables\Columns\TextColumn::make('scheduled_at')->label('Era propusă')->dateTime('d.m.Y H:i')->placeholder('—'),
            ])
            ->actions([
                Tables\Actions\Action::make('take')->label('Preia cu o echipă')->icon('heroicon-o-hand-raised')->button()
                    ->form(fn (Visit $record) => [
                        Forms\Components\Select::make('team')->label('Echipa')
                            ->options(HelpBoard::teamOptions($record->visitee, $record->visit_group_id))->required()->searchable(),
                        Forms\Components\DateTimePicker::make('when')->label('Data propusă')
                            ->seconds(false)->native(false)->displayFormat('d.m.Y H:i')
                            ->default($record->scheduled_at?->isFuture() ? $record->scheduled_at : null),
                    ])
                    ->action(function (Visit $record, array $data) {
                        $record->update([
                            'visit_group_id' => (int) $data['team'],
                            'scheduled_at' => $data['when'] ?? null,
                            'status' => VisitStatus::Programata,
                            'unable_reason' => null, 'whatsapp_sent_at' => null, 'notified_at' => null, 'reminded_at' => null,
                        ]);
                        Notification::make()->title('Mulțumim! 🙂')->body('Trimite-le o invitație pe WhatsApp:')
                            ->success()->persistent()->actions(HelpBoard::whatsappActions($record->fresh()))->send();
                    }),
            ]);
    }
}

<?php

namespace App\Filament\Resources\PublisherResource\Pages;

use App\Filament\Resources\PublisherResource;
use App\Services\PublisherImportService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class ListPublishers extends ListRecords
{
    protected static string $resource = PublisherResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('import')
                ->label('Importă din Excel (CSV)')
                ->visible(fn () => \App\Support\Access::isCoordinator())
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->modalHeading('Import vestitori')
                ->modalSubmitActionLabel('Importă')
                ->form([
                    Forms\Components\Placeholder::make('help')->hiddenLabel()->content(new HtmlString(
                        '1. <a href="'.asset('sablon-vestitori.csv').'" class="text-primary-600 underline" download>Descarcă șablonul</a> și deschide-l în Excel.<br>'.
                        '2. Câte un vestitor pe rând. <b>gen</b>: frate / sora. <b>data_nasterii</b>: 15.03.1950 sau doar 1950 (sau coloana <b>varsta</b>: 74). '.
                        '<b>sot_sotie</b>: numele complet al soțului/soției. <b>poate_vizita</b>: da = s-a oferit să facă vizite. '.
                        '<b>primeste_vizite</b>: gol = automat de la '.config('vizite.elderly_age', 70).' ani; da = oricum; nu = niciodată. <b>masina</b>: da / nu.<br>'.
                        '3. În Excel: <i>Fișier → Salvare ca → CSV UTF-8 (delimitat prin virgulă)</i>.<br>'.
                        'Vestitorii existenți (același nume și prenume) sunt actualizați, nu dublați.'
                    )),
                    Forms\Components\FileUpload::make('file')
                        ->label('Fișier CSV')
                        ->disk('local')
                        ->directory('imports')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel', 'text/x-csv'])
                        ->required(),
                    Forms\Components\Toggle::make('create_visitees')
                        ->label('Creează automat fișe de vizitare pentru cei de peste '.config('vizite.elderly_age', 70).' de ani (căsătoriți → fișă pe familie)')
                        ->default(true),
                ])
                ->action(function (array $data, PublisherImportService $service) {
                    $path = Storage::disk('local')->path($data['file']);

                    try {
                        $r = $service->importFile($path, (bool) $data['create_visitees']);
                    } finally {
                        Storage::disk('local')->delete($data['file']);
                    }

                    $body = "Adăugați: {$r['created']}, actualizați: {$r['updated']}, cupluri legate: {$r['spouses']}, fișe vizitare create: {$r['visitees']}.";
                    if ($r['errors']) {
                        $body .= '<br><br><b>Atenție:</b><br>'.implode('<br>', array_map('e', array_slice($r['errors'], 0, 15)));
                        if (count($r['errors']) > 15) {
                            $body .= '<br>… și încă '.(count($r['errors']) - 15);
                        }
                    }

                    Notification::make()
                        ->title('Import finalizat')
                        ->body(new HtmlString($body))
                        ->status($r['errors'] ? 'warning' : 'success')
                        ->persistent()
                        ->send();
                }),
            Actions\CreateAction::make()->label('Adaugă vestitor'),
        ];
    }
}

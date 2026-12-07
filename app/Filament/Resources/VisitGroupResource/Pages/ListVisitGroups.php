<?php

namespace App\Filament\Resources\VisitGroupResource\Pages;

use App\Filament\Resources\VisitGroupResource;
use App\Models\Publisher;
use App\Models\VisitGroup;
use App\Services\VisitGroupBuilder;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListVisitGroups extends ListRecords
{
    protected static string $resource = VisitGroupResource::class;

    /** Cuplurile active care nu au încă o grupă împreună: ["idA-idB" => "Familia X (Cornel și Laura) · Grupa 4"] */
    protected function availableCouples(): array
    {
        $existing = VisitGroup::with('members:publishers.id')->get()
            ->map(fn (VisitGroup $g) => $g->members->pluck('id')->sort()->implode('-'))
            ->flip();

        $options = [];
        \App\Support\Access::scopeByGroup(Publisher::query())->where('active', true)->whereNotNull('spouse_id')->with(['spouse', 'serviceGroup'])->orderBy('last_name')->get()
            ->each(function (Publisher $p) use (&$options, $existing) {
                $s = $p->spouse;
                if (! $s || ! $s->active || $p->id > $s->id) {
                    return; // fiecare cuplu o singură dată
                }
                $key = collect([$p->id, $s->id])->sort()->implode('-');
                if (isset($existing[$key])) {
                    return;
                }

                $ages = collect([$p->age, $s->age])->filter()->implode(' și ');
                $elderly = $p->is_elderly || $s->is_elderly ? ' · ❤ primește vizite' : '';
                $options[$key] = "Familia {$p->last_name} ({$p->first_name} și {$s->first_name})"
                    .($ages ? " · {$ages} ani" : '')
                    .($p->serviceGroup ? " · {$p->serviceGroup->name}" : '')
                    .$elderly;
            });

        return $options;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('fromCouples')
                ->label('Creează echipe din cupluri')
                ->icon('heroicon-o-heart')
                ->color('gray')
                ->modalHeading('Ce cupluri fac vizite?')
                ->modalDescription('Bifează cuplurile care s-au oferit. Amândoi vor fi marcați „S-a oferit” și vor forma o echipă „Cuplu”, în grupa lor de serviciu.')
                ->modalWidth('2xl')
                ->form(fn () => [
                    Forms\Components\CheckboxList::make('couples')
                        ->hiddenLabel()
                        ->options($this->availableCouples())
                        ->bulkToggleable()
                        ->searchable()
                        ->noSearchResultsMessage('Niciun cuplu găsit')
                        ->helperText(empty($this->availableCouples())
                            ? 'Nu există cupluri fără echipă. Leagă soții din Vestitori → câmpul „Soț / soție”.'
                            : null),
                ])
                ->modalSubmitActionLabel('Creează echipele')
                ->action(function (array $data, VisitGroupBuilder $builder) {
                    $n = 0;
                    foreach ($data['couples'] ?? [] as $key) {
                        $ids = array_map('intval', explode('-', $key));
                        Publisher::whereIn('id', $ids)->update(['can_visit' => true]);
                        $builder->create($ids, ['zone' => Publisher::find($ids[0])?->zone]);
                        $n++;
                    }
                    Notification::make()->title("Echipe create: {$n}")->success()->send();
                }),
            Actions\CreateAction::make()->label('Echipă nouă'),
        ];
    }
}

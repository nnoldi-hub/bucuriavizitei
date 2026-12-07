<?php

namespace App\Filament\Resources\TrainingPlanResource\Pages;

use App\Filament\Resources\TrainingPlanResource;
use App\Models\TrainingPlan;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\HtmlString;

class EditTrainingPlan extends EditRecord
{
    protected static string $resource = TrainingPlanResource::class;

    public function getTitle(): string
    {
        return 'Instruire: '.$this->record->publisher?->full_name;
    }

    /** Progresul pe domenii (ultimele 12 luni), afișat sub titlu. */
    public function getSubheading(): ?HtmlString
    {
        /** @var TrainingPlan $plan */
        $plan = $this->record;
        $progress = $plan->progress();
        $areas = $plan->areas ?: array_keys($progress);
        if (! $areas) {
            return null;
        }

        $chips = collect($areas)->map(function ($a) use ($progress) {
            $n = $progress[$a] ?? 0;
            $label = e(\Illuminate\Support\Str::before(config("vizite.training_areas.$a", $a), ' ('));
            $bg = $n >= 3 ? '#dcfce7' : ($n > 0 ? '#fef3c7' : 'rgba(127,127,127,.12)');

            return "<span style=\"display:inline-block;margin:2px 4px 2px 0;padding:3px 10px;border-radius:99px;background:{$bg};color:#1c1917;font-size:13px\">{$label}: <b>{$n}</b></span>";
        })->implode('');

        return new HtmlString('<div style="margin-top:6px">Ultimele 12 luni: '.$chips.'</div>');
    }

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()->visible(fn () => TrainingPlanResource::canDelete($this->record))];
    }
}

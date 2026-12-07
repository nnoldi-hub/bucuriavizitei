<?php

namespace App\Services;

use App\Models\Need;
use App\Models\Publisher;
use App\Models\ShepherdingVisit;
use App\Models\TrainingActivity;
use App\Models\TrainingPlan;
use App\Models\Visit;

/**
 * Trece automat în parcursul de instruire ce face un frate tânăr în aplicație:
 * însoțirea la păstorire, vizitele de încurajare, ajutorul practic.
 * O activitate nu se dublează (sursă + id unic pe plan).
 */
class TrainingLog
{
    protected function plan(?int $publisherId): ?TrainingPlan
    {
        return $publisherId ? TrainingPlan::where('publisher_id', $publisherId)->where('active', true)->latest('id')->first() : null;
    }

    protected function log(?TrainingPlan $plan, string $area, string $description, string $source, int $sourceId, $date = null): void
    {
        if (! $plan) {
            return;
        }

        TrainingActivity::firstOrCreate(
            ['training_plan_id' => $plan->id, 'source' => $source, 'source_id' => $sourceId],
            ['done_on' => $date ?? now(), 'area' => $area, 'description' => $description],
        );
    }

    public function fromShepherding(ShepherdingVisit $v): void
    {
        $tasks = collect([
            $v->companion_prepares_idea ? 'a pregătit o idee biblică / experiență' : null,
            $v->companion_closes_prayer ? 'a încheiat cu rugăciune' : null,
        ])->filter()->implode(', ');

        $this->log($this->plan($v->companion_id), 'pastorire',
            'A însoțit pe '.$v->elder?->full_name.' la o vizită de păstorire'.($tasks ? " ({$tasks})" : ''),
            'pastorire', $v->id, $v->held_at);
    }

    public function fromVisit(Visit $visit): void
    {
        foreach ($visit->visitGroup?->members ?? [] as $member) {
            /** @var Publisher $member */
            $this->log($this->plan($member->id), 'vizite_incurajare',
                'Vizită de încurajare la '.$visit->visitee?->name, 'vizita', $visit->id, $visit->completed_at);
        }
    }

    public function fromNeed(Need $need): void
    {
        $this->log($this->plan($need->assigned_publisher_id), 'ajutor_practic',
            $need->type->getLabel().' pentru '.$need->visitee?->name, 'nevoie', $need->id, $need->resolved_at);
    }
}

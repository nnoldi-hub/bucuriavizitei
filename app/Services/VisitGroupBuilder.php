<?php

namespace App\Services;

use App\Models\Publisher;
use App\Models\VisitGroup;
use Illuminate\Support\Facades\DB;

class VisitGroupBuilder
{
    /**
     * Creează câte o grupă „Cuplu” pentru fiecare pereche de soți care pot face vizite
     * și care nu au deja o grupă împreună.
     */
    public function createFromCouples(): int
    {
        $created = 0;

        $publishers = Publisher::visitors()->whereNotNull('spouse_id')->with(['spouse', 'visitGroups.members'])->get();

        DB::transaction(function () use ($publishers, &$created) {
            $done = [];

            foreach ($publishers as $p) {
                $spouse = $p->spouse;
                if (! $spouse || ! $spouse->active || ! $spouse->can_visit || isset($done[$p->id])) {
                    continue;
                }
                $done[$p->id] = $done[$spouse->id] = true;

                $alreadyTogether = $p->visitGroups->contains(
                    fn (VisitGroup $g) => $g->members->pluck('id')->sort()->values()->all() === collect([$p->id, $spouse->id])->sort()->values()->all()
                );
                if ($alreadyTogether) {
                    continue;
                }

                $group = VisitGroup::create([
                    'zone' => $p->zone,
                    'max_visits_per_campaign' => config('vizite.default_max_visits_per_campaign', 2),
                ]);
                $group->members()->sync([$p->id, $spouse->id]);
                $group->refreshComposition();
                $created++;
            }
        });

        return $created;
    }

    /** Creează o grupă din ID-uri de vestitori. */
    public function create(array $publisherIds, array $attributes = []): VisitGroup
    {
        $group = VisitGroup::create($attributes + [
            'max_visits_per_campaign' => config('vizite.default_max_visits_per_campaign', 2),
        ]);
        $group->members()->sync($publisherIds);
        $group->refreshComposition();

        return $group;
    }
}

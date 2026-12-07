<?php

namespace App\Services;

use App\Enums\PreferredTime;
use App\Enums\VisitStatus;
use App\Models\Campaign;
use App\Models\Visit;
use App\Models\VisitGroup;
use App\Models\Visitee;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Repartizează aleator (cu reguli) grupele de vizitare către frații / surorile / familiile vizitate.
 *
 * Reguli obligatorii:
 *  - compatibilitate (config/vizite.php): ex. două surori nu sunt trimise la un frate singur
 *  - niciun membru al grupei nu e exclus la acel vizitat (rude) și nu face parte din familia vizitată
 *  - grupa nu depășește „max. vizite / campanie”
 * Grupa de serviciu:
 *  - se trimit întâi echipe din aceeași grupă de serviciu (frații locuiesc aproape și au grijă unii de alții)
 *  - doar dacă în grupă nu există echipă potrivită și liberă se caută în alte grupe (sau deloc, cu „doar în grupă”)
 * Preferințe:
 *  - fără aceeași grupă / aceiași vestitori ca la vizita anterioară (dacă există alternativă)
 *  - aceeași zonă; altfel grupe cu mașină
 *  - echilibrare între grupe + o componentă aleatoare
 *  - cei nevizitați de cel mai mult timp primesc grupă primii
 */
class VisitAssignmentService
{
    /** @var array<int, array<int, CarbonImmutable>> */
    protected array $freeDays = [];

    public const DAY_KEYS = [1 => 'luni', 2 => 'marti', 3 => 'miercuri', 4 => 'joi', 5 => 'vineri', 6 => 'sambata', 7 => 'duminica'];

    /** @return array{created: int, unassigned: array<int, string>} */
    /**
     * @param array<int,int> $serviceGroupIds  gol = toate grupele
     */
    public function generate(Campaign $campaign, bool $scheduleDates = true, bool $onlyOwnGroup = false, array $serviceGroupIds = []): array
    {
        return DB::transaction(function () use ($campaign, $scheduleDates, $onlyOwnGroup, $serviceGroupIds) {
            $visitees = $this->visiteesToAssign($campaign)
                ->when($serviceGroupIds, fn ($c) => $c->filter(fn (Visitee $v) => in_array($v->service_group_id, $serviceGroupIds)))
                ->values();
            $groups = VisitGroup::active()->whereNotNull('type')->with('members')->get()
                ->filter(fn (VisitGroup $g) => $g->members->isNotEmpty() && $g->members->every(fn ($m) => $m->active))
                ->keyBy('id');

            if ($visitees->isEmpty() || $groups->isEmpty()) {
                return ['created' => 0, 'unassigned' => $visitees->pluck('name')->all()];
            }

            // Zilele libere ale fiecărei echipe (fără absențele membrilor); echipele plecate toată campania sunt sărite
            $this->freeDays = [];
            foreach ($groups as $g) {
                $this->freeDays[$g->id] = $this->computeFreeDays($campaign, $g);
            }
            $groups = $groups->filter(fn (VisitGroup $g) => ! empty($this->freeDays[$g->id]));

            $load = $this->currentLoad($campaign);
            $previous = $this->previousGroupByVisitee($campaign, $visitees->pluck('id'));

            $created = 0;
            $unassigned = [];

            foreach ($visitees as $visitee) {
                $prevGroup = isset($previous[$visitee->id]) ? $groups->get($previous[$visitee->id]) : null;
                $group = $this->pickGroup($visitee, $groups, $load, $previous[$visitee->id] ?? null, $prevGroup, $onlyOwnGroup);

                if (! $group) {
                    $unassigned[] = $visitee->name;
                    continue;
                }

                Visit::create([
                    'campaign_id' => $campaign->id,
                    'visitee_id' => $visitee->id,
                    'visit_group_id' => $group->id,
                    'scheduled_at' => $scheduleDates ? $this->suggestDate($campaign, $visitee, $group) : null,
                    'status' => VisitStatus::Programata,
                    'objectives' => $visitee->objectives,
                ]);

                $load[$group->id] = ($load[$group->id] ?? 0) + 1;
                $created++;
            }

            return ['created' => $created, 'unassigned' => $unassigned];
        });
    }

    public function resetPending(Campaign $campaign): int
    {
        return $campaign->visits()->where('status', VisitStatus::Programata->value)->delete();
    }

    /** Verifică dacă o grupă poate vizita un vizitat (folosit și la adăugare manuală). */
    public function isCompatible(VisitGroup $group, Visitee $visitee): bool
    {
        $group->loadMissing('members');
        $visitee->loadMissing(['members:publishers.id', 'excludedPublishers:publishers.id']);

        if (! $group->type || ! $group->type->canVisit($visitee->type)) {
            return false;
        }

        $memberIds = $group->members->pluck('id');
        $blocked = $visitee->excludedPublishers->pluck('id')->merge($visitee->members->pluck('id'));

        return $memberIds->intersect($blocked)->isEmpty();
    }

    protected function visiteesToAssign(Campaign $campaign): Collection
    {
        return Visitee::active()
            ->whereDoesntHave('visits', fn ($q) => $q->where('campaign_id', $campaign->id))
            ->with(['excludedPublishers:publishers.id', 'members:publishers.id', 'lastCompletedVisit'])
            ->get()
            ->map(function (Visitee $v) {
                $v->setAttribute('_priority', ($v->daysSinceLastVisit() ?? 9999) + random_int(0, 5));

                return $v;
            })
            ->sortByDesc('_priority')
            ->values();
    }

    protected function currentLoad(Campaign $campaign): array
    {
        return Visit::query()
            ->where('campaign_id', $campaign->id)
            ->whereNotNull('visit_group_id')
            ->selectRaw('visit_group_id, COUNT(*) as total')
            ->groupBy('visit_group_id')
            ->pluck('total', 'visit_group_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    protected function previousGroupByVisitee(Campaign $campaign, Collection $ids): array
    {
        return Visit::query()
            ->whereIn('visitee_id', $ids)
            ->where(fn ($q) => $q->whereNull('campaign_id')->orWhere('campaign_id', '!=', $campaign->id))
            ->where('status', '!=', VisitStatus::Anulata->value)
            ->whereNotNull('visit_group_id')
            ->orderByDesc('created_at')
            ->get(['visitee_id', 'visit_group_id'])
            ->unique('visitee_id')
            ->pluck('visit_group_id', 'visitee_id')
            ->all();
    }

    protected function pickGroup(Visitee $visitee, Collection $groups, array $load, ?int $prevGroupId, ?VisitGroup $prevGroup, bool $onlyOwnGroup = false): ?VisitGroup
    {
        $eligible = $groups->filter(fn (VisitGroup $g) =>
            ($load[$g->id] ?? 0) < $g->max_visits_per_campaign
            && $this->isCompatible($g, $visitee)
        );

        // Întâi echipele din aceeași grupă de serviciu, apoi din grupele vecine, apoi din restul congregației
        if ($visitee->service_group_id) {
            $own = $eligible->where('service_group_id', $visitee->service_group_id);
            if ($own->isNotEmpty() || $onlyOwnGroup) {
                $eligible = $own;
            } else {
                $neighborIds = $this->neighborIds($visitee->service_group_id);
                $near = $eligible->whereIn('service_group_id', $neighborIds);
                $eligible = $near->isNotEmpty() ? $near : $eligible;
            }
        }

        // Evită aceeași grupă sau aceiași vestitori ca data trecută
        $prevMembers = $prevGroup?->members->pluck('id') ?? collect();
        $fresh = $eligible->reject(fn (VisitGroup $g) =>
            $g->id === $prevGroupId || $g->members->pluck('id')->intersect($prevMembers)->isNotEmpty()
        );
        $candidates = $fresh->isNotEmpty() ? $fresh : $eligible;

        if ($candidates->isEmpty()) {
            return null;
        }

        return $candidates
            ->map(fn (VisitGroup $g) => ['group' => $g, 'score' => $this->score($visitee, $g, $load[$g->id] ?? 0)])
            ->sortByDesc('score')
            ->first()['group'];
    }

    /** @var array<int, array<int,int>> */
    protected array $neighborCache = [];

    protected function neighborIds(int $serviceGroupId): array
    {
        return $this->neighborCache[$serviceGroupId] ??= \Illuminate\Support\Facades\DB::table('service_group_neighbors')
            ->where('service_group_id', $serviceGroupId)->pluck('neighbor_id')->all();
    }

    protected function score(Visitee $visitee, VisitGroup $group, int $currentLoad): int
    {
        $score = 0;

        if ($visitee->service_group_id && $group->service_group_id
            && in_array($group->service_group_id, $this->neighborIds($visitee->service_group_id), true)) {
            $score += 8;
        }

        if ($visitee->service_group_id && $visitee->service_group_id === $group->service_group_id) {
            $score += 15;
        }

        $zone = $group->effectiveZone();

        $sameZone = $visitee->zone && $zone
            && mb_strtolower(trim($visitee->zone)) === mb_strtolower(trim($zone));

        if ($sameZone) {
            $score += 6;
        } elseif ($group->hasCar()) {
            $score += 3;
        } else {
            $score -= 5;
        }

        if ($visitee->preferred_time === PreferredTime::Oricand
            || $group->preferred_time === PreferredTime::Oricand
            || $visitee->preferred_time === $group->preferred_time) {
            $score += 2;
        }

        $score -= 3 * $currentLoad;
        $score += random_int(0, 6);

        return $score;
    }

    /** Zilele din campanie în care echipa e disponibilă (zile preferate, fără absențe). */
    protected function computeFreeDays(Campaign $campaign, VisitGroup $group): array
    {
        $start = CarbonImmutable::parse($campaign->starts_on)->max(CarbonImmutable::today()->addDay());
        $end = CarbonImmutable::parse($campaign->ends_on);
        if ($end->lt($start)) {
            $end = $start;
        }

        $availableDays = $group->available_days ?: array_values(self::DAY_KEYS);
        $absences = $group->absencesBetween($start, $end);

        $days = [];
        for ($d = $start; $d->lte($end); $d = $d->addDay()) {
            if (in_array(self::DAY_KEYS[$d->dayOfWeekIso], $availableDays, true)
                && ! $absences->contains(fn ($a) => $a->covers($d))) {
                $days[] = $d;
            }
        }

        // dacă zilele preferate cad toate în absență, încercăm orice zi liberă
        if (! $days && $group->available_days) {
            for ($d = $start; $d->lte($end); $d = $d->addDay()) {
                if (! $absences->contains(fn ($a) => $a->covers($d))) {
                    $days[] = $d;
                }
            }
        }

        return $days;
    }

    protected function suggestDate(Campaign $campaign, Visitee $visitee, VisitGroup $group): CarbonImmutable
    {
        if (! empty($this->freeDays[$group->id])) {
            $days = $this->freeDays[$group->id];
            $hour = ($visitee->preferred_time ?? PreferredTime::Oricand)->suggestedHour();

            return $days[array_rand($days)]->setTime($hour, 0);
        }

        $start = CarbonImmutable::parse($campaign->starts_on)->max(CarbonImmutable::today()->addDay());
        $end = CarbonImmutable::parse($campaign->ends_on);
        if ($end->lt($start)) {
            $end = $start;
        }

        $availableDays = $group->available_days ?: array_values(self::DAY_KEYS);

        $days = [];
        for ($d = $start; $d->lte($end); $d = $d->addDay()) {
            if (in_array(self::DAY_KEYS[$d->dayOfWeekIso], $availableDays, true)) {
                $days[] = $d;
            }
        }

        $day = $days ? $days[array_rand($days)] : $start;
        $hour = ($visitee->preferred_time ?? PreferredTime::Oricand)->suggestedHour();

        return $day->setTime($hour, 0);
    }
}

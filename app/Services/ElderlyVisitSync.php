<?php

namespace App\Services;

use App\Models\Publisher;
use App\Models\Visitee;

/**
 * Ține fișele de vizitare în pas cu vârsta vestitorilor:
 *  - recalculează „vârstnic” (cine a împlinit între timp 70 de ani intră automat)
 *  - creează fișe noi pentru vârstnicii fără fișă
 *  - activează / dezactivează fișele legate de vestitori, după cum mai au sau nu un membru vârstnic
 * Fișele create manual, fără vestitori legați, nu sunt atinse.
 * Rulează automat după import, la salvarea unui vestitor și înainte de generarea vizitelor.
 */
class ElderlyVisitSync
{
    public function __construct(protected PublisherImportService $import) {}

    /** @return array{became_elderly:int, created:int, activated:int, deactivated:int} */
    public function sync(): array
    {
        $became = 0;
        foreach (Publisher::query()->where(fn ($q) => $q->whereNotNull('birth_date')->orWhere('visits_mode', '!=', 'auto'))->get() as $p) {
            $value = $p->computeElderly();
            if ($value !== $p->is_elderly) {
                $became += $value ? 1 : 0;
                $p->forceFill(['is_elderly' => $value])->saveQuietly();
            }
        }

        $created = $this->import->createVisiteesForElderly();

        $activated = $deactivated = 0;
        Visitee::query()->has('members')->with('members')->each(function (Visitee $v) use (&$activated, &$deactivated) {
            // grupa de serviciu a fișei urmează grupa membrilor (ex. după mutarea într-o altă grupă)
            $sg = $v->members->where('active', true)->pluck('service_group_id')->filter()->first();
            if ($sg && $sg !== $v->service_group_id) {
                $v->update(['service_group_id' => $sg]);
            }

            $shouldBeActive = $v->members->contains(fn (Publisher $p) => $p->active && $p->is_elderly);
            if ($shouldBeActive !== $v->active) {
                $v->update(['active' => $shouldBeActive]);
                $shouldBeActive ? $activated++ : $deactivated++;
            }
        });

        return ['became_elderly' => $became, 'created' => $created, 'activated' => $activated, 'deactivated' => $deactivated];
    }
}

<?php

namespace App\Services;

use App\Enums\Privilege;
use App\Models\Household;
use App\Models\Publisher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HouseholdBuilder
{
    protected function addressKey(?string $address): string
    {
        $a = Str::lower(Str::ascii((string) $address));

        return substr(preg_replace('/[^a-z0-9]/', '', $a), 0, 40);
    }

    /**
     * Formează familiile pentru vestitorii activi care nu au încă una:
     * aceeași adresă + același nume de familie (sau soți) → o familie; ceilalți → câte o familie proprie.
     *
     * @return int familii create
     */
    public function build(): int
    {
        return DB::transaction(function () {
            $created = 0;
            $people = Publisher::where('active', true)->whereNull('household_id')->get();

            // soții merg împreună chiar dacă adresa e scrisă diferit
            $buckets = [];
            foreach ($people as $p) {
                $key = $p->spouse_id && $p->spouse && $p->spouse->household_id
                    ? 'h'.$p->spouse->household_id
                    : ($this->addressKey($p->address) !== ''
                        ? 'a'.$this->addressKey($p->address).'|'.Str::lower(Str::ascii(Str::before($p->last_name.' ', ' ')))
                        : 'p'.$p->id);
                $buckets[$key][] = $p;
            }
            // unește soții ajunși în găleți diferite
            foreach ($people as $p) {
                if (! $p->spouse_id) {
                    continue;
                }
                $mine = collect($buckets)->search(fn ($b) => collect($b)->contains('id', $p->id));
                $his = collect($buckets)->search(fn ($b) => collect($b)->contains('id', $p->spouse_id));
                if ($mine !== false && $his !== false && $mine !== $his) {
                    $buckets[$mine] = array_merge($buckets[$mine], $buckets[$his]);
                    unset($buckets[$his]);
                }
            }

            foreach ($buckets as $key => $members) {
                if (str_starts_with($key, 'h')) {
                    Publisher::whereIn('id', collect($members)->pluck('id'))->update(['household_id' => (int) substr($key, 1)]);

                    continue;
                }
                $first = collect($members)->sortByDesc(fn ($m) => $m->age ?? 0)->first();
                $household = Household::create([
                    'name' => count($members) > 1 ? 'Familia '.$first->last_name : $first->full_name,
                    'service_group_id' => collect($members)->pluck('service_group_id')->filter()->countBy()->sortDesc()->keys()->first(),
                    'address' => $first->address,
                ]);
                Publisher::whereIn('id', collect($members)->pluck('id'))->update(['household_id' => $household->id]);
                $created++;
            }

            // familii rămase fără membri (după mutări) – le ștergem
            Household::doesntHave('members')->delete();

            return $created;
        });
    }

    /**
     * Împarte familiile fără bătrân responsabil între bătrânii fiecărei grupe, echilibrat.
     * Un bătrân nu primește propria familie.
     *
     * @return int familii atribuite
     */
    public function distributeAmongElders(?array $serviceGroupIds = null): int
    {
        $n = 0;
        $households = Household::whereNull('elder_id')->with('members')
            ->when($serviceGroupIds, fn ($q) => $q->whereIn('service_group_id', $serviceGroupIds))
            ->get()->groupBy('service_group_id');

        foreach ($households as $groupId => $list) {
            $elders = Publisher::where('active', true)->where('privilege', Privilege::Batran->value)
                ->where('service_group_id', $groupId)->get();
            if ($elders->isEmpty()) {
                continue;
            }
            $load = Household::whereIn('elder_id', $elders->pluck('id'))->selectRaw('elder_id, count(*) c')
                ->groupBy('elder_id')->pluck('c', 'elder_id')->all();

            foreach ($list->shuffle() as $h) {
                $candidates = $elders->reject(fn ($e) => $e->household_id === $h->id);
                if ($candidates->isEmpty()) {
                    continue;
                }
                $elder = $candidates->sortBy(fn ($e) => $load[$e->id] ?? 0)->first();
                $h->update(['elder_id' => $elder->id]);
                $load[$elder->id] = ($load[$elder->id] ?? 0) + 1;
                $n++;
            }
        }

        return $n;
    }
}

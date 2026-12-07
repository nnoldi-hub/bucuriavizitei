<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\Publisher;
use App\Models\Visit;
use App\Models\VisitGroup;
use App\Models\Visitee;
use App\Support\Access;
use Illuminate\Support\Facades\DB;

/** Logica panoului „Unde e nevoie de ajutor”. */
class HelpBoard
{
    /**
     * Echipele pe care utilizatorul le poate trimite la un vârstnic:
     * coordonatorul / supraveghetorul grupei vârstnicului → orice echipă compatibilă;
     * supraveghetorul altei grupe → doar echipele grupei lui.
     * Ordinea: aceeași grupă, grupe vecine, restul.
     */
    public static function teamOptions(Visitee $visitee, ?int $exceptTeamId = null): array
    {
        $assign = app(VisitAssignmentService::class);
        $neighbors = $visitee->service_group_id
            ? DB::table('service_group_neighbors')->where('service_group_id', $visitee->service_group_id)->pluck('neighbor_id')->all()
            : [];
        $mayUseAny = Access::ownsGroup($visitee->service_group_id);

        return VisitGroup::where('active', true)->with(['members', 'serviceGroup'])->get()
            ->filter(fn (VisitGroup $g) => $g->id !== $exceptTeamId
                && $g->members->isNotEmpty() && $g->members->every(fn ($m) => $m->active)
                && ($mayUseAny || Access::ownsGroup($g->service_group_id))
                && $assign->isCompatible($g, $visitee))
            ->sortBy(fn (VisitGroup $g) => match (true) {
                $g->service_group_id === $visitee->service_group_id => 0,
                in_array($g->service_group_id, $neighbors, true) => 1,
                default => 2,
            })
            ->mapWithKeys(function (VisitGroup $g) use ($visitee, $neighbors) {
                $away = $g->absencesBetween(now(), now()->addDays(30));
                $tag = $g->service_group_id === $visitee->service_group_id ? ' ✓ aceeași grupă'
                    : (in_array($g->service_group_id, $neighbors, true) ? ' · grupă vecină' : '');

                return [$g->id => $g->name.' ('.$g->type?->getLabel().')'
                    .($g->serviceGroup ? ' · '.$g->serviceGroup->name : '')
                    .$tag
                    .($g->hasCar() ? ' 🚗' : '')
                    .($away->isNotEmpty() ? ' ⚠ plecați: '.$away->map->label()->implode(', ') : '')];
            })
            ->all();
    }

    /**
     * Programează o vizită cu echipa aleasă. Dacă există deja o vizită deschisă (neefectuată) la acel frate,
     * o actualizează; altfel creează una nouă (în campania lunii, dacă există una care cuprinde ziua de azi).
     */
    public static function sendTeam(Visitee $visitee, int $teamId, $when = null): Visit
    {
        $open = [\App\Enums\VisitStatus::Programata->value, \App\Enums\VisitStatus::Reprogramata->value, \App\Enums\VisitStatus::NuPotAjunge->value];
        $data = [
            'visit_group_id' => $teamId,
            'scheduled_at' => $when,
            'status' => \App\Enums\VisitStatus::Programata,
            'objectives' => $visitee->objectives,
            'whatsapp_sent_at' => null, 'notified_at' => null, 'reminded_at' => null, 'unable_reason' => null,
        ];

        $existing = Visit::where('visitee_id', $visitee->id)->whereIn('status', $open)->latest('id')->first();
        if ($existing) {
            $existing->update($data);

            return $existing;
        }

        $campaign = Campaign::whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())->first();
        // o singură vizită pe campanie per frate: dacă a fost deja vizitat în campanie, vizita nouă e în afara ei
        $campaignId = $campaign && ! Visit::where('campaign_id', $campaign->id)->where('visitee_id', $visitee->id)->exists()
            ? $campaign->id : null;

        return Visit::create($data + ['campaign_id' => $campaignId, 'visitee_id' => $visitee->id]);
    }

    /** Butoane WhatsApp (câte unul pe membru) cu invitația gata scrisă. */
    public static function whatsappActions(Visit $visit): array
    {
        $builder = app(VisitMessageBuilder::class);
        $visit->load(['visitGroup.members', 'visitee', 'campaign']);
        $text = $builder->forVisit($visit);

        return collect($builder->whatsappLinks($visit->visitGroup, $text))
            ->filter(fn ($l) => $l['url'])
            ->map(fn ($l, $i) => \Filament\Notifications\Actions\Action::make('wa'.$i)
                ->label('WhatsApp → '.\Illuminate\Support\Str::before($l['name'], ' '))
                ->button()->url($l['url'], shouldOpenInNewTab: true))
            ->values()->all();
    }

    /** Frații pe care îi poate desemna pentru o nevoie (din grupele lui; coordonatorul: toți). */
    public static function helperOptions(?int $preferGroupId): array
    {
        return Access::scopeByGroup(Publisher::query())->where('active', true)->where('is_elderly', false)
            ->orderByRaw('service_group_id = ? desc', [$preferGroupId ?? 0])
            ->orderByDesc('can_visit')->orderBy('last_name')->with('serviceGroup')->get()
            ->mapWithKeys(fn (Publisher $p) => [$p->id => $p->full_name.($p->has_car ? ' 🚗' : '')
                .($p->serviceGroup ? ' · '.$p->serviceGroup->name : '')])
            ->all();
    }
}

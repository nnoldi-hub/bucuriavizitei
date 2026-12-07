<?php

namespace App\Services;

use App\Enums\NeedStatus;
use App\Enums\VisitStatus;
use App\Models\Need;
use App\Models\ServiceGroup;
use App\Models\Visit;
use App\Models\VisitGroup;
use App\Models\Visitee;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Raportul lunar al vizitelor: pe congregație și pe grupe de serviciu.
 * $groupIds = null → toată congregația; altfel doar grupele date (supraveghetori).
 */
class MonthlyReport
{
    public function build(CarbonImmutable $month, ?array $groupIds = null): array
    {
        $from = $month->startOfMonth();
        $to = $month->endOfMonth();

        $groups = ServiceGroup::with(['overseer', 'assistant'])
            ->when($groupIds !== null, fn ($q) => $q->whereIn('id', $groupIds ?: [0]))
            ->orderBy('sort')->get();

        $visitees = Visitee::where('active', true)
            ->when($groupIds !== null, fn ($q) => $q->whereIn('service_group_id', $groupIds ?: [0]))
            ->with(['lastCompletedVisit'])
            ->orderBy('name')->get();

        // Vizitele programate sau făcute în lună
        $visits = Visit::with(['visitee', 'visitGroup'])
            ->whereIn('visitee_id', $visitees->pluck('id'))
            ->where(fn ($q) => $q->whereBetween('scheduled_at', [$from, $to])->orWhereBetween('completed_at', [$from, $to]))
            ->get();

        $done = $visits->filter(fn (Visit $v) => $v->status === VisitStatus::Efectuata
            && $v->completed_at && $v->completed_at->between($from, $to));
        $visitedIds = $done->pluck('visitee_id')->unique();

        $notVisited = $visitees->reject(fn (Visitee $v) => $visitedIds->contains($v->id))->values();

        $needs = Need::with(['visitee', 'assignee'])
            ->when($groupIds !== null, fn ($q) => $q->whereIn('service_group_id', $groupIds ?: [0]))
            ->where(fn ($q) => $q->whereBetween('created_at', [$from, $to])
                ->orWhereBetween('resolved_at', [$from, $to])
                ->orWhereIn('status', NeedStatus::openValues()))
            ->get();

        $teams = VisitGroup::with('members')
            ->whereIn('id', $done->pluck('visit_group_id')->filter()->unique())
            ->get()
            ->map(fn (VisitGroup $g) => ['team' => $g, 'count' => $done->where('visit_group_id', $g->id)->count()])
            ->sortByDesc('count')->values();

        $perGroup = $groups->map(function (ServiceGroup $g) use ($visitees, $visits, $done, $visitedIds, $needs) {
            $vs = $visitees->where('service_group_id', $g->id);
            $ids = $vs->pluck('id');

            return [
                'group' => $g,
                'visitees' => $vs->count(),
                'visited' => $vs->filter(fn ($v) => $visitedIds->contains($v->id))->count(),
                'planned' => $visits->whereIn('visitee_id', $ids)->count(),
                'done' => $done->whereIn('visitee_id', $ids)->count(),
                'not_home' => $visits->whereIn('visitee_id', $ids)->where('status', VisitStatus::NuAFostAcasa)->count(),
                'unable' => $visits->whereIn('visitee_id', $ids)->where('status', VisitStatus::NuPotAjunge)->count(),
                'needs_open' => $needs->where('service_group_id', $g->id)->filter(fn ($n) => in_array($n->status, [NeedStatus::Deschisa, NeedStatus::InLucru], true))->count(),
            ];
        });

        // nevoi rezolvate în lună
        $resolvedInMonth = $needs->filter(fn ($n) => $n->status === NeedStatus::Rezolvata && $n->resolved_at && $n->resolved_at->between($from, $to));
        $perGroup = $perGroup->map(fn ($row) => array_merge($row, [
            'needs_resolved' => $resolvedInMonth->where('service_group_id', $row['group']->id)->count(),
        ]));

        $total = max(1, $visitees->count());

        return [
            'month' => $month,
            'from' => $from,
            'to' => $to,
            'scope' => $groupIds === null ? 'Toată congregația' : $groups->pluck('name')->implode(', '),
            'totals' => [
                'visitees' => $visitees->count(),
                'visited' => $visitedIds->count(),
                'coverage' => (int) round($visitedIds->count() / $total * 100),
                'planned' => $visits->count(),
                'done' => $done->count(),
                'not_home' => $visits->where('status', VisitStatus::NuAFostAcasa)->count(),
                'unable' => $visits->where('status', VisitStatus::NuPotAjunge)->count(),
                'needs_new' => $needs->filter(fn ($n) => $n->created_at->between($from, $to))->count(),
                'needs_resolved' => $resolvedInMonth->count(),
                'needs_open' => $needs->filter(fn ($n) => in_array($n->status, [NeedStatus::Deschisa, NeedStatus::InLucru], true))->count(),
                'teams_active' => $teams->count(),
            ],
            'perGroup' => $perGroup,
            'notVisited' => $notVisited,
            'openNeeds' => $needs->filter(fn ($n) => in_array($n->status, [NeedStatus::Deschisa, NeedStatus::InLucru], true))->sortBy('due_on')->values(),
            'teams' => $teams,
            'groupNames' => $groups->pluck('name', 'id'),
        ];
    }

    /** Lunile disponibile pentru alegere (ultimele 12). */
    public static function monthOptions(): array
    {
        $out = [];
        for ($i = 0; $i < 12; $i++) {
            $m = CarbonImmutable::now()->startOfMonth()->subMonths($i);
            $out[$m->format('Y-m')] = ucfirst($m->locale('ro')->translatedFormat('F Y'));
        }

        return $out;
    }
}

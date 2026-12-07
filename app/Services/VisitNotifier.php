<?php

namespace App\Services;

use App\Enums\VisitStatus;
use App\Models\Campaign;
use App\Models\Publisher;
use App\Models\Visit;
use App\Notifications\VisitAssigned;
use Illuminate\Support\Collection;

/** Trimite emailurile (repartizare + memento). WhatsApp se trimite manual, din aplicație. */
class VisitNotifier
{
    /** @return array{emails:int, without_email:array<int,string>} */
    public function notifyCampaign(Campaign $campaign, bool $onlyNew = true): array
    {
        $visits = $campaign->visits()
            ->with(['visitee', 'visitGroup.members', 'campaign'])
            ->whereNotNull('visit_group_id')
            ->whereIn('status', [VisitStatus::Programata->value, VisitStatus::Reprogramata->value])
            ->when($onlyNew, fn ($q) => $q->whereNull('notified_at'))
            ->get();

        $result = $this->sendPerPublisher($visits, reminder: false);
        Visit::whereIn('id', $visits->pluck('id'))->update(['notified_at' => now()]);

        return $result;
    }

    /** Memento pentru vizitele programate mâine. */
    public function sendReminders(): array
    {
        $visits = Visit::with(['visitee', 'visitGroup.members', 'campaign'])
            ->where('status', VisitStatus::Programata->value)
            ->whereNull('reminded_at')
            ->whereNotNull('visit_group_id')
            ->whereBetween('scheduled_at', [now()->addDay()->startOfDay(), now()->addDay()->endOfDay()])
            ->get();

        $result = $this->sendPerPublisher($visits, reminder: true);
        Visit::whereIn('id', $visits->pluck('id'))->update(['reminded_at' => now()]);

        return $result + ['visits' => $visits->count()];
    }

    protected function sendPerPublisher(Collection $visits, bool $reminder): array
    {
        $byPublisher = [];
        foreach ($visits as $visit) {
            foreach ($visit->visitGroup->members as $member) {
                $byPublisher[$member->id]['publisher'] = $member;
                $byPublisher[$member->id]['visits'][] = $visit;
            }
        }

        $sent = 0;
        $without = [];
        foreach ($byPublisher as $item) {
            /** @var Publisher $p */
            $p = $item['publisher'];
            if (! $p->email) {
                $without[$p->id] = $p->full_name;
                continue;
            }
            $p->notify(new VisitAssigned(collect($item['visits']), $reminder));
            $sent++;
        }

        return ['emails' => $sent, 'without_email' => array_values($without)];
    }
}

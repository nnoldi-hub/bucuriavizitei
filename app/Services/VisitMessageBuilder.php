<?php

namespace App\Services;

use App\Enums\VisitStatus;
use App\Models\Campaign;
use App\Models\Publisher;
use App\Models\Visit;
use App\Models\VisitGroup;
use App\Support\Phone;
use Illuminate\Support\Collection;

/** Construiește mesajele WhatsApp pentru grupele de vizitare. */
class VisitMessageBuilder
{
    public function __construct(protected VisitLinks $links) {}

    /** Mesajul pentru o grupă, cu toate vizitele ei dintr-o campanie (sau o listă dată). */
    public function forGroup(VisitGroup $group, Collection $visits, ?Campaign $campaign = null): string
    {
        $group->loadMissing('members');
        $names = $group->members->map(fn (Publisher $p) => $p->first_name)->implode(' și ');
        $period = $campaign ? ' pentru '.mb_strtolower($campaign->name) : '';

        $text = "Bună, {$names}! 🙂\n";
        $text .= $visits->count() > 1
            ? "Vă mulțumim că v-ați oferit! Iată vizitele de încurajare{$period}:\n"
            : "Vă mulțumim că v-ați oferit! Iată vizita de încurajare{$period}:\n";

        foreach ($visits->values() as $i => $visit) {
            $text .= "\n".($visits->count() > 1 ? ($i + 1).'. ' : '').$this->visitBlock($visit);
        }

        $text .= "\nData e orientativă – sunați înainte și stabiliți împreună. Din link puteți schimba data, adăuga în calendar și confirma vizita. Mulțumim! 🙏";

        return $text;
    }

    public function forVisit(Visit $visit): string
    {
        $visit->loadMissing(['visitGroup.members', 'visitee', 'campaign']);

        return $visit->visitGroup
            ? $this->forGroup($visit->visitGroup, collect([$visit]), $visit->campaign)
            : $this->visitBlock($visit);
    }

    public function visitBlock(Visit $visit): string
    {
        $v = $visit->visitee;
        $lines = ['*'.$v?->name.'*'];

        if ($visit->scheduled_at) {
            $lines[] = '🗓 '.ucfirst($visit->scheduled_at->locale('ro')->translatedFormat('l, j F, \o\r\a H:i')).' (propus)';
        }
        if ($v?->address) {
            $lines[] = '📍 '.collect([$v->address, $v->city])->filter()->implode(', ');
        }
        if ($v?->phone) {
            $lines[] = '📞 '.$v->phone;
        }
        if ($visit->objectives) {
            $lines[] = '🎯 '.str_replace("\n", "\n    ", trim($visit->objectives));
        }
        if ($waze = $this->links->waze($visit)) {
            $lines[] = '🚗 Waze: '.$waze;
        }
        $lines[] = '✅ Detalii și confirmare: '.$this->links->page($visit);

        return implode("\n", $lines)."\n";
    }

    /** @return array<int, array{name: string, url: ?string}> link wa.me pentru fiecare membru */
    public function whatsappLinks(VisitGroup $group, string $text): array
    {
        return $group->members->map(fn (Publisher $p) => [
            'name' => $p->full_name,
            'url' => ($n = Phone::forWhatsApp($p->phone)) ? "https://wa.me/{$n}?text=".rawurlencode($text) : null,
        ])->all();
    }

    /**
     * Toate mesajele unei campanii, grupate pe grupă.
     *
     * @return Collection<int, array{group: VisitGroup, visits: Collection, text: string, links: array}>
     */
    public function forCampaign(Campaign $campaign, bool $onlyNotSent = false): Collection
    {
        return $campaign->visits()
            ->with(['visitee', 'visitGroup.members', 'campaign'])
            ->whereNotNull('visit_group_id')
            ->whereIn('status', [VisitStatus::Programata->value, VisitStatus::Reprogramata->value])
            ->when($onlyNotSent, fn ($q) => $q->whereNull('whatsapp_sent_at'))
            ->orderBy('scheduled_at')
            ->get()
            ->groupBy('visit_group_id')
            ->map(function (Collection $visits) use ($campaign) {
                $group = $visits->first()->visitGroup;
                $text = $this->forGroup($group, $visits, $campaign);

                return ['group' => $group, 'visits' => $visits, 'text' => $text, 'links' => $this->whatsappLinks($group, $text)];
            })
            ->values();
    }
}

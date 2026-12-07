<?php

namespace App\Services;

use App\Models\Visit;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\URL;

/** Linkurile unei vizite: pagina publică (semnată), calendar .ics, Google Calendar, Waze. */
class VisitLinks
{
    /** Linkurile semnate sunt valabile până la 45 de zile după sfârșitul campaniei. */
    protected function expiresAt(Visit $visit): CarbonInterface
    {
        $end = $visit->campaign?->ends_on ?? $visit->scheduled_at ?? now();

        return $end->copy()->endOfDay()->addDays(45);
    }

    public function page(Visit $visit): string
    {
        return URL::temporarySignedRoute('vizita.show', $this->expiresAt($visit), ['visit' => $visit->id]);
    }

    public function ics(Visit $visit): string
    {
        return URL::temporarySignedRoute('vizita.ics', $this->expiresAt($visit), ['visit' => $visit->id]);
    }

    public function waze(Visit $visit): ?string
    {
        return $visit->visitee?->wazeUrl();
    }

    public function title(Visit $visit): string
    {
        return 'Vizită de încurajare: '.$visit->visitee?->name;
    }

    public function description(Visit $visit): string
    {
        $v = $visit->visitee;

        return collect([
            $v?->phone ? "Telefon: {$v->phone}" : null,
            $visit->objectives ? "Obiective:\n{$visit->objectives}" : null,
            $visit->visitGroup ? 'Grupa: '.$visit->visitGroup->membersLabel() : null,
            'Detalii și confirmare: '.$this->page($visit),
        ])->filter()->implode("\n\n");
    }

    public function googleCalendar(Visit $visit): ?string
    {
        if (! $visit->scheduled_at) {
            return null;
        }

        $start = $visit->scheduled_at->copy()->utc();
        $end = $start->copy()->addHour();

        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $this->title($visit),
            'dates' => $start->format('Ymd\THis\Z').'/'.$end->format('Ymd\THis\Z'),
            'details' => $this->description($visit),
            'location' => $visit->visitee?->fullAddress(),
        ], '', '&', PHP_QUERY_RFC3986);
    }
}

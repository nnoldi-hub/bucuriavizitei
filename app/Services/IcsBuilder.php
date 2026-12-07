<?php

namespace App\Services;

use App\Models\Visit;

/** Generează fișierul de calendar (.ics) – merge în Google, Apple, Outlook, Samsung Calendar. */
class IcsBuilder
{
    public function __construct(protected VisitLinks $links) {}

    public function forVisit(Visit $visit): string
    {
        $start = ($visit->scheduled_at ?? now()->addDay()->setTime(11, 0))->copy()->utc();
        $end = $start->copy()->addHour();
        $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'vizite.local';

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Vizite incurajare//RO',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:vizita-'.$visit->id.'@'.$host,
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$start->format('Ymd\THis\Z'),
            'DTEND:'.$end->format('Ymd\THis\Z'),
            'SUMMARY:'.$this->escape($this->links->title($visit)),
            'LOCATION:'.$this->escape((string) $visit->visitee?->fullAddress()),
            'DESCRIPTION:'.$this->escape($this->links->description($visit)),
            'URL:'.$this->links->page($visit),
            // mementouri: cu o zi înainte și cu 2 ore înainte
            'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:Mâine: vizită de încurajare', 'TRIGGER:-P1D', 'END:VALARM',
            'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:Vizită de încurajare în 2 ore', 'TRIGGER:-PT2H', 'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", array_map([$this, 'fold'], $lines))."\r\n";
    }

    protected function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $text);
    }

    /** Liniile .ics nu au voie să depășească 75 de octeți. */
    protected function fold(string $line): string
    {
        $out = '';
        $current = '';
        foreach (mb_str_split($line) as $char) {
            if (strlen($current.$char) > 74) {
                $out .= $current."\r\n ";
                $current = '';
            }
            $current .= $char;
        }

        return $out.$current;
    }
}

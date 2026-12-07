<?php

namespace App\Notifications;

use App\Models\Visit;
use App\Services\IcsBuilder;
use App\Services\VisitLinks;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/** Email către un membru al grupei: vizitele repartizate + fișiere de calendar atașate. */
class VisitAssigned extends Notification
{
    use Queueable;

    /** @param Collection<int, Visit> $visits */
    public function __construct(public Collection $visits, public bool $reminder = false) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $links = app(VisitLinks::class);
        $ics = app(IcsBuilder::class);

        $mail = (new MailMessage)
            ->subject($this->reminder
                ? 'Memento: mâine aveți o vizită de încurajare'
                : 'Vizite de încurajare repartizate')
            ->greeting('Bună, '.$notifiable->first_name.'!')
            ->line($this->reminder
                ? 'Vă reamintim de vizita de mâine:'
                : 'Vă mulțumim că v-ați oferit! Ați fost repartizați la următoarele vizite:');

        foreach ($this->visits as $visit) {
            $v = $visit->visitee;
            $mail->line('**'.$v?->name.'**'
                .($visit->scheduled_at ? ' – '.$visit->scheduled_at->locale('ro')->translatedFormat('l, j F, H:i').' (propus)' : ''))
                ->line(collect([$v?->address, $v?->city])->filter()->implode(', ').($v?->phone ? ' · tel. '.$v->phone : ''));

            if ($visit->objectives) {
                $mail->line('Obiective: '.str_replace("\n", ' ', $visit->objectives));
            }

            $mail->line('[➜ Detalii, Waze și confirmare]('.$links->page($visit).')')
                ->attachData($ics->forVisit($visit), 'vizita-'.$visit->id.'.ics', ['mime' => 'text/calendar']);
        }

        return $mail
            ->line('Fișierul atașat (.ics) adaugă vizita în calendarul telefonului, cu memento.')
            ->salutation('Cu drag, '.config('vizite.congregation'));
    }
}

<?php

namespace App\Console\Commands;

use App\Services\VisitNotifier;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'vizite:mementouri';

    protected $description = 'Trimite pe email memento pentru vizitele programate mâine';

    public function handle(VisitNotifier $notifier): int
    {
        $r = $notifier->sendReminders();
        $this->info("Vizite mâine: {$r['visits']}, emailuri trimise: {$r['emails']}");
        if ($r['without_email']) {
            $this->warn('Fără email (anunțați pe WhatsApp): '.implode(', ', $r['without_email']));
        }

        return self::SUCCESS;
    }
}

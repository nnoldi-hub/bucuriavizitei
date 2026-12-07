<?php

namespace App\Console\Commands;

use App\Services\ElderlyVisitSync;
use Illuminate\Console\Command;

class SyncElderly extends Command
{
    protected $signature = 'vizite:sync-varstnici';

    protected $description = 'Actualizează fișele de vizitare după vârsta vestitorilor (peste 70 de ani)';

    public function handle(ElderlyVisitSync $sync): int
    {
        $r = $sync->sync();
        $this->info("Au împlinit vârsta: {$r['became_elderly']}, fișe noi: {$r['created']}, reactivate: {$r['activated']}, dezactivate: {$r['deactivated']}");

        return self::SUCCESS;
    }
}

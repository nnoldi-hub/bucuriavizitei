<?php

namespace App\Services;

use App\Enums\Gender;
use App\Enums\VisiteeType;
use App\Enums\VisitStatus;
use App\Models\Publisher;
use App\Models\Visit;
use App\Models\VisitGroup;
use App\Models\Visitee;
use Illuminate\Support\Facades\DB;

/**
 * Scoate un vestitor din evidență (s-a mutat, a decedat…) păstrând istoricul:
 *  - devine inactiv, cu motivul trecut la observații
 *  - fișa lui de vizitare: dezactivată (sau, la familie, rămâne pe soțul/soția rămas(ă))
 *  - grupele din care făcea parte: dezactivate; vizitele lor neefectuate → „Grupa nu poate ajunge”
 */
class PublisherRemoval
{
    public const REASONS = [
        'mutat' => 'S-a mutat',
        'decedat' => 'A decedat',
        'inactiv' => 'Nu mai participă',
        'altul' => 'Alt motiv',
    ];

    public const OPEN = [VisitStatus::Programata->value, VisitStatus::Reprogramata->value, VisitStatus::NuAFostAcasa->value];

    /** @return array{visitees_closed:int, visits_cancelled:int, groups_closed:int, visits_to_reassign:int} */
    public function remove(Publisher $p, string $reason, ?string $details = null): array
    {
        return DB::transaction(function () use ($p, $reason, $details) {
            $stats = ['visitees_closed' => 0, 'visits_cancelled' => 0, 'groups_closed' => 0, 'visits_to_reassign' => 0];
            $label = self::REASONS[$reason] ?? $reason;
            $note = '['.now()->format('d.m.Y').'] Scos din evidență: '.$label.($details ? " – {$details}" : '');

            $p->forceFill([
                'active' => false,
                'can_visit' => false,
                'notes' => trim($note."\n".$p->notes),
            ])->saveQuietly();

            // Văduv(ă): rupem legătura de soț doar la deces
            if ($reason === 'decedat' && $p->spouse_id) {
                Publisher::whereKey($p->spouse_id)->update(['spouse_id' => null]);
                $p->forceFill(['spouse_id' => null])->saveQuietly();
            }

            // Fișele de vizitare în care apare
            foreach ($p->visitees()->with('members')->get() as $visitee) {
                $remaining = $visitee->members->where('id', '!=', $p->id)->where('active', true);

                if ($remaining->isEmpty()) {
                    $visitee->update(['active' => false]);
                    $stats['visitees_closed']++;
                    $stats['visits_cancelled'] += $visitee->visits()->whereIn('status', self::OPEN)
                        ->update(['status' => VisitStatus::Anulata->value, 'report' => $note]);
                } elseif ($visitee->type === VisiteeType::Familie && $remaining->count() === 1) {
                    // familia rămâne o singură persoană → fișa devine „Frate/Soră”
                    $left = $remaining->first();
                    $visitee->update([
                        'type' => $left->gender === Gender::Sora ? VisiteeType::Sora : VisiteeType::Frate,
                        'name' => $left->titled_name,
                    ]);
                    // dacă rămâne o soră, grupele de frați nu mai sunt potrivite → coordonatorul verifică
                    $stats['visits_to_reassign'] += $visitee->visits()->whereIn('status', self::OPEN)
                        ->update(['status' => VisitStatus::NuPotAjunge->value, 'unable_reason' => 'Verifică echipa: '.$note]);
                }
            }

            // Grupele de vizitare din care făcea parte
            foreach ($p->visitGroups()->where('active', true)->get() as $group) {
                /** @var VisitGroup $group */
                $group->update(['active' => false, 'notes' => trim($note."\n".$group->notes)]);
                $stats['groups_closed']++;
                $stats['visits_to_reassign'] += Visit::where('visit_group_id', $group->id)
                    ->whereIn('status', [VisitStatus::Programata->value, VisitStatus::Reprogramata->value])
                    ->update(['status' => VisitStatus::NuPotAjunge->value, 'unable_reason' => "{$p->full_name}: {$label}"]);
            }

            return $stats;
        });
    }

    /** Readuce în evidență (ex. s-a întors). Grupele și fișele se refac din aplicație. */
    public function restore(Publisher $p): void
    {
        $p->update(['active' => true]); // „saving” recalculează vârstnic; fișa se reactivează la sincronizare
        app(ElderlyVisitSync::class)->sync();
    }
}

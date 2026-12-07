<?php

namespace App\Http\Controllers;

use App\Enums\VisitStatus;
use App\Models\Visit;
use App\Services\IcsBuilder;
use App\Services\VisitLinks;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Pagina vizitei pentru grupa de vizitare – se deschide din linkul primit pe WhatsApp,
 * fără cont și fără parolă (linkul e semnat și expiră după campanie).
 */
class PublicVisitController extends Controller
{
    public function show(Visit $visit, VisitLinks $links)
    {
        $visit->load(['visitee', 'visitGroup.members', 'campaign']);

        return view('vizita.show', [
            'visit' => $visit,
            'links' => $links,
            'formUrl' => request()->fullUrl(),
        ]);
    }

    public function update(Request $request, Visit $visit)
    {
        $data = $request->validate([
            'action' => 'required|in:done,not_home,unable,reschedule',
            'scheduled_at' => 'nullable|date',
            'objective_met' => 'nullable|in:0,1',
            'needs_help' => 'nullable|boolean',
            'needs_transport' => 'nullable|boolean',
            'report' => 'nullable|string|max:2000',
            'unable_reason' => 'nullable|string|max:500',
            'help_type' => 'nullable|in:cumparaturi,treburi,medical,altul',
            'help_details' => 'nullable|string|max:500',
        ]);

        $message = match ($data['action']) {
            'done' => tap('Mulțumim! Vizita a fost confirmată. 🙏', fn () => $visit->markCompleted([
                'objective_met' => isset($data['objective_met']) ? (bool) $data['objective_met'] : null,
                'needs_help' => $request->boolean('needs_help'),
                'needs_transport' => $request->boolean('needs_transport'),
                'report' => $data['report'] ?? null,
                'help_type' => $data['help_type'] ?? null,
                'help_details' => $data['help_details'] ?? null,
            ])),
            'not_home' => tap('Am notat că nu a fost acasă. Încercați altă dată, vă rugăm.', fn () => $visit->update([
                'status' => VisitStatus::NuAFostAcasa,
                'report' => $data['report'] ?? $visit->report,
            ])),
            'unable' => tap('Am anunțat coordonatorul, va găsi altă echipă. Mulțumim că ne-ați spus!', fn () => $visit->update([
                'status' => VisitStatus::NuPotAjunge,
                'unable_reason' => $data['unable_reason'] ?? null,
            ])),
            'reschedule' => tap('Data a fost actualizată. Puteți adăuga vizita în calendar.', function () use ($visit, $data) {
                if (! empty($data['scheduled_at'])) {
                    $visit->update([
                        'scheduled_at' => Carbon::parse($data['scheduled_at'], config('app.timezone')),
                        'status' => $visit->status === VisitStatus::NuAFostAcasa ? VisitStatus::Programata : $visit->status,
                        'reminded_at' => null,
                    ]);
                }
            }),
        };

        return redirect()->to($request->fullUrl())->with('status', $message);
    }

    public function ics(Visit $visit, IcsBuilder $ics)
    {
        $visit->load(['visitee', 'visitGroup.members', 'campaign']);

        return response($ics->forVisit($visit), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="vizita-'.$visit->id.'.ics"',
        ]);
    }
}

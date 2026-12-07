@php
    use App\Enums\VisitStatus;
    $v = $visit->visitee;
    $done = $visit->status === VisitStatus::Efectuata;
    $google = $links->googleCalendar($visit);
@endphp
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Vizită: {{ $v?->name }}</title>
    <style>
        :root { --p:#0d9488; --pd:#0f766e; --bg:#f5f5f4; --card:#fff; --t:#1c1917; --m:#78716c; --b:#e7e5e4; --ok:#16a34a; --warn:#d97706; --bad:#dc2626; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background:var(--bg); color:var(--t); font-size:17px; line-height:1.45; }
        .wrap { max-width:560px; margin:0 auto; padding:16px; }
        .brand { color:var(--m); font-size:14px; margin:4px 0 12px; }
        .card { background:var(--card); border:1px solid var(--b); border-radius:16px; padding:18px; margin-bottom:14px; }
        h1 { font-size:24px; margin:0 0 4px; }
        h2 { font-size:17px; margin:0 0 10px; }
        .muted { color:var(--m); font-size:15px; }
        .row { display:flex; gap:10px; align-items:flex-start; margin:10px 0; }
        .row .i { width:26px; flex:none; text-align:center; }
        .btns { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:12px; }
        .btn { display:flex; align-items:center; justify-content:center; gap:6px; padding:14px 12px; border-radius:12px; font-weight:600; text-decoration:none; border:0; font-size:16px; cursor:pointer; width:100%; }
        .btn-p { background:var(--p); color:#fff; } .btn-p:active { background:var(--pd); }
        .btn-l { background:#f0fdfa; color:var(--pd); border:1px solid #99f6e4; }
        .btn-ok { background:var(--ok); color:#fff; }
        .btn-g { background:#f5f5f4; color:var(--t); border:1px solid var(--b); }
        .full { grid-column:1 / -1; }
        .badge { display:inline-block; padding:3px 10px; border-radius:99px; font-size:13px; font-weight:600; background:#e0f2fe; color:#075985; }
        .badge.ok { background:#dcfce7; color:#166534; } .badge.bad { background:#fee2e2; color:#991b1b; } .badge.warn { background:#fef3c7; color:#92400e; }
        .flash { background:#dcfce7; border:1px solid #86efac; color:#14532d; padding:14px; border-radius:12px; margin-bottom:14px; font-weight:600; }
        details { border:1px solid var(--b); border-radius:12px; margin-top:10px; }
        summary { padding:14px; font-weight:600; cursor:pointer; list-style:none; }
        summary::-webkit-details-marker { display:none; }
        details form { padding:0 14px 14px; }
        label { display:block; margin:10px 0 4px; font-size:15px; }
        input[type=datetime-local], textarea { width:100%; padding:12px; border:1px solid var(--b); border-radius:10px; font:inherit; }
        .check { display:flex; gap:10px; align-items:center; margin:8px 0; }
        .check input { width:22px; height:22px; }
        .obj { white-space:pre-line; background:#fafaf9; border-radius:10px; padding:10px 12px; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="brand">{{ config('vizite.congregation') }} · Vizite de încurajare</div>

    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif

    <div class="card">
        <span class="badge {{ match($visit->status) { VisitStatus::Efectuata => 'ok', VisitStatus::NuPotAjunge, VisitStatus::Anulata => 'bad', VisitStatus::NuAFostAcasa => 'warn', default => '' } }}">
            {{ $visit->status->getLabel() }}
        </span>
        <h1 style="margin-top:10px">{{ $v?->name }}</h1>
        @if ($visit->visitGroup)
            <div class="muted">Vizitează: {{ $visit->visitGroup->membersLabel() }}</div>
        @endif

        @if ($visit->scheduled_at)
            <div class="row"><span class="i">🗓</span><div><b>{{ ucfirst($visit->scheduled_at->locale('ro')->translatedFormat('l, j F Y')) }}</b>, ora {{ $visit->scheduled_at->format('H:i') }}<div class="muted">propus – stabiliți ora la telefon</div></div></div>
        @endif
        @if ($v?->address)
            <div class="row"><span class="i">📍</span><div>{{ collect([$v->address, $v->city])->filter()->implode(', ') }}</div></div>
        @endif
        @if ($v?->phone)
            <div class="row"><span class="i">📞</span><div>{{ $v->phone }}</div></div>
        @endif

        <div class="btns">
            @if ($v?->phone && ($tel = \App\Support\Phone::forTel($v->phone)))
                <a class="btn btn-p" href="tel:{{ $tel }}">📞 Sună</a>
            @endif
            @if ($v?->wazeUrl())
                <a class="btn btn-p" href="{{ $v->wazeUrl() }}">🚗 Waze</a>
            @endif
            @if ($v?->mapsUrl())
                <a class="btn btn-l" href="{{ $v->mapsUrl() }}">🗺 Google Maps</a>
            @endif
            <a class="btn btn-l" href="{{ $links->ics($visit) }}">📅 Adaugă în calendar</a>
            @if ($google)
                <a class="btn btn-g full" href="{{ $google }}" target="_blank">Adaugă în Google Calendar</a>
            @endif
        </div>
    </div>

    @if ($visit->objectives)
        <div class="card">
            <h2>🎯 Obiectivele vizitei</h2>
            <div class="obj">{{ $visit->objectives }}</div>
        </div>
    @endif

    @if ($v?->notes)
        <div class="card"><h2>ℹ️ De știut</h2><div class="muted">{{ $v->notes }}</div></div>
    @endif

    @unless ($done)
        <div class="card">
            <h2>După vizită</h2>

            <details open>
                <summary>✅ Am făcut vizita</summary>
                <form method="post" action="{{ $formUrl }}">
                    @csrf
                    <input type="hidden" name="action" value="done">
                    @if ($visit->objectives)
                        <label>Obiectivele au fost atinse?</label>
                        <div class="check"><input type="radio" name="objective_met" value="1" id="om1"><label for="om1" style="margin:0">Da</label></div>
                        <div class="check"><input type="radio" name="objective_met" value="0" id="om0"><label for="om0" style="margin:0">Parțial / Nu</label></div>
                    @endif
                    <div class="check"><input type="checkbox" name="needs_help" value="1" id="nh" onchange="document.getElementById('helpbox').style.display=this.checked?'block':'none'"><label for="nh" style="margin:0">Are nevoie de ajutor</label></div>
                    <div id="helpbox" style="display:none;margin:4px 0 8px 32px">
                        <select name="help_type" style="width:100%;padding:12px;border:1px solid var(--b);border-radius:10px;font:inherit;background:#fff">
                            <option value="cumparaturi">Cumpărături</option>
                            <option value="treburi">Treburi în casă</option>
                            <option value="medical">Medic / farmacie</option>
                            <option value="altul">Alt ajutor</option>
                        </select>
                        <input type="text" name="help_details" placeholder="Detalii (ex. medicamente, joi)" style="width:100%;margin-top:8px;padding:12px;border:1px solid var(--b);border-radius:10px;font:inherit">
                    </div>
                    <div class="check"><input type="checkbox" name="needs_transport" value="1" id="nt"><label for="nt" style="margin:0">Are nevoie de transport la întruniri</label></div>
                    <label for="rep">Câteva cuvinte (opțional)</label>
                    <textarea name="report" id="rep" rows="3" placeholder="Cum a fost, ce ar trebui să știe bătrânii…"></textarea>
                    <button class="btn btn-ok" style="margin-top:12px">Confirmă vizita</button>
                </form>
            </details>

            <details>
                <summary>🗓 Am stabilit altă dată / oră</summary>
                <form method="post" action="{{ $formUrl }}">
                    @csrf
                    <input type="hidden" name="action" value="reschedule">
                    <label for="dt">Data și ora</label>
                    <input type="datetime-local" name="scheduled_at" id="dt" required
                           value="{{ $visit->scheduled_at?->format('Y-m-d\TH:i') }}">
                    <button class="btn btn-p" style="margin-top:12px">Salvează data</button>
                </form>
            </details>

            <details>
                <summary>🏠 Nu a fost acasă</summary>
                <form method="post" action="{{ $formUrl }}">
                    @csrf
                    <input type="hidden" name="action" value="not_home">
                    <textarea name="report" rows="2" placeholder="Observații (opțional)"></textarea>
                    <button class="btn btn-g" style="margin-top:12px">Notează</button>
                </form>
            </details>

            <details>
                <summary>🙁 Nu putem ajunge luna aceasta</summary>
                <form method="post" action="{{ $formUrl }}">
                    @csrf
                    <input type="hidden" name="action" value="unable">
                    <textarea name="unable_reason" rows="2" placeholder="Motivul (opțional) – coordonatorul va găsi altă echipă"></textarea>
                    <button class="btn btn-g" style="margin-top:12px">Anunță coordonatorul</button>
                </form>
            </details>
        </div>
    @else
        <div class="card"><h2>✅ Vizita a fost făcută</h2><div class="muted">{{ $visit->completed_at?->format('d.m.Y H:i') }}. Mulțumim pentru dragostea arătată! 🙏</div></div>
    @endunless
</div>
</body>
</html>

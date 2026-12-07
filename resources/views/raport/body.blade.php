{{-- Conținutul raportului lunar. Folosit în admin și în versiunea de tipărit. $r = MonthlyReport::build() --}}
@php
    $t = $r['totals'];
    $box = 'border:1px solid rgba(127,127,127,.25);border-radius:12px;padding:14px 16px';
    $th = 'text-align:left;padding:8px 10px;border-bottom:2px solid rgba(127,127,127,.3);font-size:13px;white-space:nowrap';
    $td = 'padding:8px 10px;border-bottom:1px solid rgba(127,127,127,.18);font-size:14px;vertical-align:top';
    $num = $td.';text-align:center';
    $h2 = 'font-size:18px;font-weight:700;margin:26px 0 10px';
@endphp
<div class="raport" style="font-size:15px;line-height:1.45">
    <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:8px;margin-bottom:16px">
        <div>
            <div style="font-size:13px;text-transform:uppercase;letter-spacing:.08em;opacity:.7">{{ config('vizite.congregation') }} · Vizite de încurajare</div>
            <div style="font-size:26px;font-weight:800">Raport {{ mb_strtolower($r['month']->locale('ro')->translatedFormat('F Y')) }}</div>
        </div>
        <div style="font-size:13px;opacity:.7">{{ $r['scope'] }} · generat {{ now()->format('d.m.Y H:i') }}</div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px">
        <div style="{{ $box }}"><div style="font-size:13px;opacity:.7">Vizitați luna aceasta</div>
            <div style="font-size:28px;font-weight:800">{{ $t['visited'] }} <span style="font-size:16px;font-weight:600;opacity:.6">/ {{ $t['visitees'] }}</span></div>
            <div style="height:6px;border-radius:3px;background:rgba(127,127,127,.2);margin-top:6px"><div style="height:6px;border-radius:3px;width:{{ $t['coverage'] }}%;background:#0d9488"></div></div>
            <div style="font-size:13px;margin-top:4px">{{ $t['coverage'] }}% acoperire</div></div>
        <div style="{{ $box }}"><div style="font-size:13px;opacity:.7">Vizite efectuate</div>
            <div style="font-size:28px;font-weight:800">{{ $t['done'] }}</div>
            <div style="font-size:13px">din {{ $t['planned'] }} programate</div></div>
        <div style="{{ $box }}"><div style="font-size:13px;opacity:.7">Nu a fost acasă / nu au putut</div>
            <div style="font-size:28px;font-weight:800">{{ $t['not_home'] }} / {{ $t['unable'] }}</div>
            <div style="font-size:13px">de reprogramat</div></div>
        <div style="{{ $box }}"><div style="font-size:13px;opacity:.7">Nevoi</div>
            <div style="font-size:28px;font-weight:800">{{ $t['needs_resolved'] }} <span style="font-size:16px;font-weight:600;opacity:.6">rezolvate</span></div>
            <div style="font-size:13px">{{ $t['needs_new'] }} noi · <b style="color:{{ $t['needs_open'] ? '#d97706' : 'inherit' }}">{{ $t['needs_open'] }} deschise</b></div></div>
        <div style="{{ $box }}"><div style="font-size:13px;opacity:.7">Echipe care au vizitat</div>
            <div style="font-size:28px;font-weight:800">{{ $t['teams_active'] }}</div></div>
    </div>

    <div style="{{ $h2 }}">Pe grupe de serviciu</div>
    <div style="overflow-x:auto">
    <table style="width:100%;border-collapse:collapse">
        <thead><tr>
            <th style="{{ $th }}">Grupa</th><th style="{{ $th }}">Supraveghetor</th>
            <th style="{{ $th }};text-align:center">Vizitați</th><th style="{{ $th }};text-align:center">Acoperire</th>
            <th style="{{ $th }};text-align:center">Efectuate / programate</th><th style="{{ $th }};text-align:center">Nu acasă</th>
            <th style="{{ $th }};text-align:center">Nu au putut</th><th style="{{ $th }};text-align:center">Nevoi rezolvate / deschise</th>
        </tr></thead>
        <tbody>
        @foreach ($r['perGroup'] as $g)
            @php $cov = $g['visitees'] ? (int) round($g['visited'] / $g['visitees'] * 100) : null; @endphp
            <tr>
                <td style="{{ $td }};font-weight:700">{{ $g['group']->name }}</td>
                <td style="{{ $td }}">{{ $g['group']->overseer?->full_name ?? '—' }}</td>
                <td style="{{ $num }}">{{ $g['visited'] }} / {{ $g['visitees'] }}</td>
                <td style="{{ $num }};font-weight:700;color:{{ $cov === null ? 'inherit' : ($cov >= 80 ? '#16a34a' : ($cov >= 50 ? '#d97706' : '#dc2626')) }}">{{ $cov === null ? '—' : $cov.'%' }}</td>
                <td style="{{ $num }}">{{ $g['done'] }} / {{ $g['planned'] }}</td>
                <td style="{{ $num }}">{{ $g['not_home'] ?: '—' }}</td>
                <td style="{{ $num }}">{{ $g['unable'] ?: '—' }}</td>
                <td style="{{ $num }}">{{ $g['needs_resolved'] }} / {{ $g['needs_open'] }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>

    <div style="{{ $h2 }}">Nevizitați în {{ mb_strtolower($r['month']->locale('ro')->translatedFormat('F')) }} ({{ $r['notVisited']->count() }})</div>
    @if ($r['notVisited']->isEmpty())
        <div style="{{ $box }}">✓ Toți frații și familiile au fost vizitați luna aceasta. Mulțumim tuturor!</div>
    @else
        <table style="width:100%;border-collapse:collapse">
            <thead><tr><th style="{{ $th }}">Nume</th><th style="{{ $th }}">Grupa</th><th style="{{ $th }}">Adresă</th><th style="{{ $th }}">Ultima vizită</th></tr></thead>
            <tbody>
            @foreach ($r['notVisited'] as $v)
                @php $days = $v->daysSinceLastVisit(); @endphp
                <tr>
                    <td style="{{ $td }};font-weight:600">{{ $v->name }}</td>
                    <td style="{{ $td }}">{{ $r['groupNames'][$v->service_group_id] ?? '—' }}</td>
                    <td style="{{ $td }}">{{ collect([$v->address, $v->city])->filter()->implode(', ') ?: '—' }}</td>
                    <td style="{{ $td }};color:{{ $days === null || $days > 60 ? '#dc2626' : 'inherit' }}">
                        {{ $v->lastCompletedVisit?->completed_at?->format('d.m.Y') ?? 'niciodată' }}{{ $days !== null ? " ({$days} zile)" : '' }}
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    @if ($r['openNeeds']->isNotEmpty())
        <div style="{{ $h2 }}">Nevoi încă deschise ({{ $r['openNeeds']->count() }})</div>
        <table style="width:100%;border-collapse:collapse">
            <thead><tr><th style="{{ $th }}">Nevoie</th><th style="{{ $th }}">Pentru</th><th style="{{ $th }}">Cine se ocupă</th><th style="{{ $th }}">Termen</th></tr></thead>
            <tbody>
            @foreach ($r['openNeeds'] as $n)
                <tr>
                    <td style="{{ $td }}"><b>{{ $n->type->getLabel() }}</b>@if ($n->description)<br><span style="opacity:.75;font-size:13px">{{ \Illuminate\Support\Str::limit($n->description, 80) }}</span>@endif</td>
                    <td style="{{ $td }}">{{ $n->visitee?->name }}</td>
                    <td style="{{ $td }};color:{{ $n->assignee ? 'inherit' : '#dc2626' }}">{{ $n->assignee?->full_name ?? 'nimeni încă' }}</td>
                    <td style="{{ $td }};color:{{ $n->isOverdue() ? '#dc2626' : 'inherit' }}">{{ $n->due_on?->format('d.m.Y') ?? '—' }}{{ $n->isOverdue() ? ' (depășit)' : '' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    @if ($r['teams']->isNotEmpty())
        <div style="{{ $h2 }}">Echipe care au vizitat</div>
        <div style="display:flex;flex-wrap:wrap;gap:8px">
            @foreach ($r['teams'] as $row)
                <span style="border:1px solid rgba(127,127,127,.3);border-radius:99px;padding:5px 12px;font-size:14px">
                    {{ $row['team']->membersLabel() }} · <b>{{ $row['count'] }}</b>
                </span>
            @endforeach
        </div>
    @endif

</div>

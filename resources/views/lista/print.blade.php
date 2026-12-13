<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $l['options']['title'] }} – {{ config('vizite.congregation') }}</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color:#1c1917; background:#f5f5f4; margin:0; }
        .sheet { max-width: 1000px; margin: 20px auto; background:#fff; padding: 28px 32px; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,.06); }
        .bar { max-width: 1000px; margin: 14px auto 0; display:flex; gap:10px; justify-content:flex-end; }
        .bar button, .bar a { font: inherit; font-weight:600; padding:9px 16px; border-radius:10px; border:1px solid #d6d3d1; background:#fff; color:#1c1917; cursor:pointer; text-decoration:none; }
        .bar .primary { background:#0d9488; color:#fff; border-color:#0d9488; }
        h1 { font-size:20px; margin:0; }
        .meta { font-size:12px; color:#78716c; margin:2px 0 16px; }
        .foot { margin-top:18px; font-size:11px; color:#a8a29e; }
        @page { size: A4 {{ count($l['headers']) > 5 ? 'landscape' : 'portrait' }}; margin: 12mm; }
        @media print {
            body { background:#fff; }
            .bar { display:none; }
            .sheet { box-shadow:none; margin:0; padding:0; max-width:none; }
            tr { page-break-inside: avoid; }
            thead { display: table-header-group; }
            @if ($l['options']['split_groups'])
            .sectiune + .sectiune { page-break-before: always; margin-top:0 !important; }
            @endif
        }
    </style>
</head>
<body>
    <div class="bar">
        <a href="{{ url('/admin/liste') }}">← Înapoi</a>
        <button class="primary" onclick="window.print()">🖨 Tipărește / Salvează PDF</button>
    </div>
    <div class="sheet">
        <h1>{{ $l['options']['title'] }}</h1>
        <div class="meta">{{ config('vizite.congregation') }} · {{ $l['count'] }} persoane · {{ \App\Services\PublisherList::SORTS[$l['options']['sort']] }} · {{ now()->format('d.m.Y') }}</div>
        @include('lista.table', ['l' => $l, 'preview' => false])
        <div class="foot">Document pentru uz intern în congregație – conține date personale. Vă rugăm nu-l distribuiți și distrugeți-l când nu mai este necesar.</div>
    </div>
</body>
</html>

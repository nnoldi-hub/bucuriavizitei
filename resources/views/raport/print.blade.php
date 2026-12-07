<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Raport vizite {{ $r['month']->format('m.Y') }} – {{ config('vizite.congregation') }}</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color:#1c1917; background:#f5f5f4; margin:0; }
        .sheet { max-width: 980px; margin: 24px auto; background:#fff; padding: 32px 36px; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,.06); }
        .bar { max-width: 980px; margin: 16px auto 0; display:flex; gap:10px; justify-content:flex-end; }
        .bar a, .bar button { font: inherit; font-weight:600; padding:10px 18px; border-radius:10px; border:1px solid #d6d3d1; background:#fff; color:#1c1917; text-decoration:none; cursor:pointer; }
        .bar button.primary { background:#0d9488; color:#fff; border-color:#0d9488; }
        @page { size: A4; margin: 14mm; }
        @media print {
            body { background:#fff; }
            .bar { display:none; }
            .sheet { box-shadow:none; margin:0; padding:0; max-width:none; border-radius:0; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="bar">
        <a href="{{ url('/admin/raport-lunar') }}">← Înapoi</a>
        <button class="primary" onclick="window.print()">🖨 Tipărește / Salvează PDF</button>
    </div>
    <div class="sheet">
        @include('raport.body', ['r' => $r])
    </div>
</body>
</html>

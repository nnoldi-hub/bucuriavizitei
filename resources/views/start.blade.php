<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Vizite de încurajare · {{ config('vizite.congregation') }}</title>
    <style>
        :root { --p:#0d9488; --pd:#0f766e; --t:#1c1917; --m:#57534e; }
        * { box-sizing: border-box; }
        body { margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center;
               font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color:var(--t);
               background: linear-gradient(160deg, #f0fdfa 0%, #fafaf9 55%, #fff7ed 100%); padding:24px; }
        main { max-width:520px; width:100%; text-align:center; }
        .icon { width:72px; height:72px; border-radius:22px; margin:0 auto 22px; display:flex; align-items:center; justify-content:center;
                background:var(--p); color:#fff; font-size:36px; box-shadow:0 10px 30px rgba(13,148,136,.25); }
        .cong { text-transform:uppercase; letter-spacing:.12em; font-size:13px; color:var(--m); font-weight:600; }
        h1 { font-size:32px; line-height:1.15; margin:8px 0 14px; }
        p { color:var(--m); font-size:17px; line-height:1.55; margin:0 auto 26px; max-width:440px; }
        .btn { display:inline-block; background:var(--p); color:#fff; text-decoration:none; font-weight:700;
               padding:15px 34px; border-radius:14px; font-size:17px; }
        .btn:hover { background:var(--pd); }
        .points { display:grid; gap:10px; margin:34px auto 0; max-width:420px; text-align:left; }
        .pt { background:#fff; border:1px solid #e7e5e4; border-radius:14px; padding:12px 14px; font-size:15px; color:var(--m); }
        .pt b { color:var(--t); }
        footer { margin-top:30px; font-size:13px; color:#a8a29e; }
    </style>
</head>
<body>
<main>
    <div class="icon">♥</div>
    <div class="cong">{{ config('vizite.congregation') }}</div>
    <h1>Vizite de încurajare</h1>
    <p>Ne îngrijim unii de alții ca o familie. Aplicația ajută grupele de serviciu să organizeze vizitele la frații și surorile în vârstă, ca nimeni să nu fie uitat.</p>
    <a class="btn" href="{{ url('/admin') }}">Intră în aplicație</a>

    <div class="points">
        <div class="pt"><b>Echipe de vizitare</b> – cupluri, frați și surori care s-au oferit</div>
        <div class="pt"><b>Pe grupe de serviciu</b> – vizitele rămân între cei care locuiesc aproape</div>
        <div class="pt"><b>Simplu pe telefon</b> – mesaj pe WhatsApp, Waze, confirmarea vizitei</div>
    </div>

    <footer>Acces doar pentru frații care au primit cont de la coordonator.</footer>
</main>
</body>
</html>

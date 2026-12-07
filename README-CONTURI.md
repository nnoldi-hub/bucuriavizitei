# Actualizare: conturi pentru supraveghetori + pagina de intrare

## Conturi
- Rol nou **Supraveghetor / asistent de grupă**: vede **doar grupa (grupele) în care e trecut** ca supraveghetor
  sau asistent – vestitorii, vârstnicii, echipele și vizitele ei. Poate marca „S-a oferit”, forma echipe,
  trimite mesaje WhatsApp, confirma vizite, schimba echipa unei vizite.
  Nu vede campaniile, nu poate importa și nu poate șterge definitiv vestitori.
- Coordonatorul și administratorul văd tot.
- Dacă schimbi supraveghetorul unei grupe, accesul se schimbă automat (contul e legat de fișa de vestitor).

### Cum creezi un cont
- **Vestitori → deschizi fratele → butonul „Cont” → „Creează cont în aplicație”** (email + rol), sau
- **Grupe de serviciu → deschizi grupa → „Conturi pentru supraveghetor și asistent”** (folosește emailul din fișă).
După creare apar emailul și parola + butonul **„Trimite pe WhatsApp”** (mesaj gata scris cu linkul și datele de intrare).
Parola e afișată o singură dată; la nevoie: „Cont” → „Parolă nouă”.
Fiecare își poate schimba parola: dreapta sus → **Profil**.
- **Congregație → Conturi de acces**: lista tuturor conturilor, ce grupe vede fiecare, parolă nouă, ștergere.

## Pagina de intrare
`/` arată o pagină simplă (numele congregației, scopul aplicației, butonul „Intră în aplicație”).
Fără date personale și ascunsă de motoarele de căutare (noindex).

## Instalare
```powershell
Expand-Archive -Path "$HOME\Downloads\vizite-conturi.zip" -DestinationPath . -Force
php artisan optimize:clear
```
Nu e nevoie de `migrate`.

## Test local
1. Grupe de serviciu → Grupa 4 → alege supraveghetorul (să aibă email în fișă) → Salvează →
   „Conturi pentru supraveghetor și asistent”. Notează parola.
2. Deschide o fereastră **Incognito** (Ctrl+Shift+N) → http://vizite.test/admin → intră cu contul lui.
   Trebuie să vezi doar Grupa 4 (vestitori, vizitați, echipe, vizite) și să nu vezi Campanii / Conturi.

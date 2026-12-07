# Actualizare: modul simplu – încredere în loc de liste

Arhiva conține aplicația completă.

## Instalare
```powershell
Expand-Archive -Path "$HOME\Downloads\vizite-mod-simplu.zip" -DestinationPath . -Force
php artisan optimize:clear
php artisan migrate
```

## Ce s-a schimbat
Aplicația e din nou un ajutor discret pentru cei care oricum se îngrijesc de frații în vârstă.

- **Puține conturi**: doar cei 3–5 frați care se ocupă de vizite (rol *Coordonator* – văd tot).
  Ceilalți nu au cont: primesc o invitație pe WhatsApp și, dacă vor, un link simplu cu adresa, Waze și „am fost”.
- **„Cine s-ar bucura de o vizită”** (primul în meniu): frații și surorile fără vizită planificată, cei la care n-a mai
  trecut nimeni de mai mult timp primii („Ultima vizită: acum 2 luni”). Butonul **„Cine merge?”** → alegi echipa →
  apar butoanele **WhatsApp** cu invitația gata scrisă. Ei stabilesc ziua cu cel vizitat.
- **Ajutor practic** (fost „Nevoi de urmărit”): fără termene și fără „depășit” – doar „cine ar putea ajuta?”.
- **Pagina principală**: recunoștință – vizite făcute luna aceasta, ajutor practic dat, vizite planificate,
  câți s-ar bucura de o vizită. Fără roșu, fără procente.
- **Repartizarea lunară automată** rămâne, opțional, jos în meniu („Repartizare lunară (opțional)”).

## Ascunse (nu șterse)
Păstorire (vizite, familii, contacte), Instruirea fraților, Raportul lunar detaliat, Absențele,
conturile pentru fiecare supraveghetor/bătrân, coloanele cu alarme din Grupe de serviciu.

Dacă bătrânii hotărăsc vreodată altfel, se pornesc din `.env`, fără cod nou:
```env
VIZITE_MOD_SIMPLU=false            # tot ce era înainte
# sau doar unele:
VIZITE_MODUL_PASTORIRE=true
VIZITE_MODUL_INSTRUIRE=true
VIZITE_MODUL_RAPORT=true
VIZITE_MODUL_ABSENTE=true
VIZITE_MODUL_CONTURI_GRUPE=true
```
(apoi `php artisan optimize:clear`)

## Test
1. Pagina principală → cele 4 carduri calde.
2. „Cine s-ar bucura de o vizită” → „Cine merge?” la o soră → alege echipa → apasă „WhatsApp → nume”.
3. Vizite → acea vizită → „Pagina vizitei” → „Am făcut vizita” cu „are nevoie de ajutor → cumpărături”.
4. „Cine s-ar bucura…” → secțiunea „Cine ar putea ajuta?” → „Mă ocup eu”.
5. Verifică că meniul nu mai are Păstorire / Instruire / Raport.

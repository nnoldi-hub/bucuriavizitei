# Etapa 3 – WhatsApp, calendar, pagina vizitei, email

## Ce e nou
- **Mesaje WhatsApp gata scrise**, câte unul pe grupă: pe cine vizitează, data propusă, adresa, telefonul,
  obiectivele, linkul Waze și linkul paginii vizitei.
  - din campanie: butonul **„Mesaje WhatsApp”** (toate grupele odată)
  - din fiecare vizită: butonul **WhatsApp**
  - „WhatsApp → nume” deschide conversația cu mesajul completat; sau „Copiază mesajul” pentru grupul vostru de WhatsApp
  - „Am trimis” marchează vizitele ca anunțate (coloana „Anunțat”)
- **Pagina vizitei** (pe telefon, fără cont/parolă – link semnat, expiră la 45 de zile după campanie). Grupa poate:
  - suna, deschide Waze / Google Maps
  - adăuga vizita în calendar (cu memento cu o zi și cu 2 ore înainte)
  - schimba data stabilită la telefon
  - confirma vizita cu un mini-raport, nota „nu a fost acasă” sau „nu putem ajunge”
- **„Nu putem ajunge”** → vizita apare roșu, cu motivul, și în filtrul „Necesită atenție” (plus numărul din meniu).
  Acțiunea **„Schimbă grupa”** arată doar grupele compatibile.
- **Email** (opțional, pentru cine are adresă): butonul „Trimite email” din campanie, cu fișier calendar atașat.
- **Memento pe email** cu o zi înainte: comanda `php artisan vizite:mementouri` (pe server rulează automat zilnic la 18:00).

## Instalare
```powershell
Expand-Archive -Path "$HOME\Downloads\vizite-etapa-3.zip" -DestinationPath . -Force
php artisan optimize:clear
php artisan migrate
```
`migrate` (fără fresh) – păstrează datele; doar adaugă 3 câmpuri la vizite.
Se suprascriu `routes/web.php` și `routes/console.php` (pagina de start duce acum direct la /admin).

În `.env` verifică:
```env
APP_URL=http://vizite.test
```

## Test local
1. Campanie → **Generează vizitele** (dacă nu ai deja) → **Mesaje WhatsApp**.
2. La o grupă apasă **WhatsApp → nume**: se deschide WhatsApp Web cu mesajul. *(Nu-l trimite încă unor frați reali – vezi mai jos.)*
3. Lista de vizite → meniul „⋮” al unei vizite → **Pagina vizitei (pentru grupă)**.
   Micșorează fereastra sau apasă F12 → iconița de telefon, ca să vezi cum arată pe mobil.
   Încearcă: „Am stabilit altă dată”, „Adaugă în calendar”, apoi „Nu putem ajunge”.
4. Înapoi în admin: vizita apare „Grupa nu poate ajunge”, cu numărul roșu în meniu → **Schimbă grupa**.
5. Email: trece un email la un vestitor din grupă → campanie → **Trimite email**.
   Local, emailul NU pleacă – e scris în `storage\logs\laravel.log` (MAIL_MAILER=log). Așa poți verifica conținutul.

## Important
Linkurile din mesaje (pagina vizitei, calendar) arată acum spre `vizite.test`, care există doar pe calculatorul tău.
**Pe telefoanele fraților vor funcționa după ce publicăm aplicația online (Etapa 5).**
Până atunci, testează totul local; Waze și Google Maps din mesaj funcționează deja oriunde.

# Vizite de încurajare – Etapa 1 (fundația)

Ce conține această etapă:
- Frați în vârstă (adresă, zonă, preferință oră, frecvență dorită, excluderi/rude)
- Voluntari (zonă, mașină, max. vizite pe lună, zile disponibile)
- Campanii lunare + butonul **„Generează vizitele”** (repartizare aleatoare cu reguli)
- Vizite: status, „Efectuată” cu mini-raport, „Nu a fost acasă”, restante
- Dashboard: vizite luna aceasta, restante, nevizitați > 30 zile, au nevoie de ajutor
- Roluri: admin / coordonator (au acces la /admin), voluntar (panou propriu în Etapa 4)

---

## 1. Creează proiectul în Laragon (o singură dată)

Verifică în Laragon: **PHP ≥ 8.2** și extensiile **intl** și **zip** activate
(Meniu Laragon → PHP → Extensions → bifează `intl` și `zip`).

Deschide **Terminal** din Laragon:

```bash
cd C:\laragon\www
composer create-project laravel/laravel:^12.0 vizite
cd vizite
composer require filament/filament:"^3.3" -W
php artisan filament:install --panels
```
La întrebarea pentru ID-ul panoului, lasă **admin** (Enter).

## 2. Baza de date (MySQL din Laragon)

Creează baza `vizite` (Laragon → Database → HeidiSQL → click dreapta → Create new → Database, `utf8mb4_unicode_ci`).

În fișierul `.env` modifică:

```env
APP_NAME="Vizite încurajare"
APP_URL=http://vizite.test
APP_LOCALE=ro
APP_FALLBACK_LOCALE=ro

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=vizite
DB_USERNAME=root
DB_PASSWORD=
```

În `config/app.php` setează fusul orar:

```php
'timezone' => 'Europe/Bucharest',
```

## 3. Aplică arhiva Etapei 1

Dezarhivează `vizite-etapa-1.zip` **în rădăcina proiectului** (`C:\laragon\www\vizite`)
și acceptă suprascrierea (`app/Models/User.php` și `database/seeders/DatabaseSeeder.php`).

Apoi:

```bash
php artisan migrate:fresh --seed
php artisan optimize:clear
```

> `migrate:fresh` șterge tot din bază. E OK acum, la început. În etapele următoare vom folosi doar `php artisan migrate`.

## 4. Testează

Repornește Laragon (Stop/Start All) ca să apară domeniul `vizite.test`, apoi deschide:

**http://vizite.test/admin** → `admin@vizite.test` / `password`

Scenariu de test:
1. **Frați în vârstă** – vei vedea 20 de frați demo. Deschide „Ion Popescu”: are exclus voluntarul „Noldi Pop” (rudă).
2. **Voluntari** – 10 voluntari demo, unii cu mașină, unii disponibili doar în weekend.
3. **Campanii vizite** → „Vizite Decembrie 2026” → **Generează vizitele**.
   Verifică: fiecare frate are un voluntar, Ion Popescu NU e la Noldi Pop, niciun voluntar nu depășește maximul.
4. Apasă din nou „Generează” cu opțiunea **„Șterge mai întâi vizitele programate”** – repartizarea se schimbă (e aleatoare).
5. La o vizită apasă **Efectuată**, bifează „Are nevoie de transport”, scrie un raport. Uită-te apoi pe Dashboard.
6. Creează o campanie pentru ianuarie și generează: sistemul evită să pună același voluntar ca în decembrie.

## Reguli de repartizare (app/Services/VisitAssignmentService.php)

| Regulă | Tip |
|---|---|
| Nu repartiza perechi excluse (rude) | obligatoriu |
| Nu depăși „max. vizite pe lună” al voluntarului | obligatoriu |
| Evită același voluntar ca la vizita anterioară | preferință (se încalcă doar dacă nu există alt voluntar) |
| Aceeași zonă +10 puncte; altă zonă cu mașină +3; fără mașină −5 | preferință |
| Echilibrare: −3 puncte pentru fiecare vizită deja primită | preferință |
| Frații nevizitați de cel mai mult timp sunt repartizați primii | ordine |
| Componentă aleatoare (0–6 puncte) | variație lunară |

Data propusă: o zi aleatoare din campanie în care voluntarul e disponibil, la ora preferată de frate
(dimineața 10:00, după-amiaza 15:00, seara 18:00, oricând 11:00).

---

## Plan etape următoare

- **Etapa 2** – Utilizatori și roluri din interfață, cont de voluntar legat de fișa lui, import frați/voluntari din Excel/CSV, hartă (OpenStreetMap).
- **Etapa 3** – Notificări: email + fișier calendar `.ics` (se adaugă direct în Google/Apple/Outlook Calendar), memento cu o zi înainte, link „Adaugă în Google Calendar”.
- **Etapa 4** – Panoul voluntarului (mobil) ca PWA instalabil pe telefon + notificări push: „Vizitele mele”, confirmare, reprogramare, raport.
- **Etapa 5** – WhatsApp (link-uri wa.me pre-completate gratuit, apoi opțional WhatsApp Cloud API) și publicarea online (hosting, HTTPS, cron, backup).

## Notă despre datele personale

Aplicația păstrează nume, adrese și telefoane ale unor persoane vârstnice. Păstrează doar ce e necesar,
cere acordul lor, folosește o parolă puternică pentru admin și, la publicare, doar HTTPS.

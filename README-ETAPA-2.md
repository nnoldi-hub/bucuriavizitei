# Vizite de încurajare – Etapa 2 (congregație, vestitori, grupe)

## Ce e nou
- **Vestitori**: gen, soț/soție, familie, zonă, „poate face vizite”, „vârstnic”, mașină
- **Import din Excel (CSV)** cu șablon descărcabil; vestitorii existenți sunt actualizați, nu dublați
- **Grupe de vizitare**: tipul se stabilește automat din membri
  - Cuplu (soți) → frate, soră, familie
  - Doi frați → frate, soră, familie
  - Două surori → soră, familie
  - Regulile se pot schimba în `config/vizite.php`
- Buton **„Creează grupe din cupluri”** și acțiunea în masă **„Formează grupă din selecție”** (bifezi 2 vestitori)
- **Frați și familii vizitate**: fișe create automat din vestitorii vârstnici (soții vârstnici → „Familia X”)
- **Obiective** pe fișă (se copiază la fiecare vizită) + „Obiective atinse?” la raport
- **Waze / Google Maps** din fișă și din fiecare vizită; buton „Află coordonatele din adresă” (OpenStreetMap, gratuit)
- Repartizarea respectă: compatibilitate, rude excluse, membrii familiei vizitate, max. vizite, zonă, fără aceeași grupă/aceiași vestitori ca data trecută

---

## Instalare (în terminalul VS Code, în folderul `vizite`)

### 1. Șterge fișierele Etapei 1 care au fost înlocuite
```powershell
Remove-Item app\Filament\Resources -Recurse -Force
Remove-Item app\Models\Elder.php, app\Models\Volunteer.php
Remove-Item database\migrations\2026_11_28_000002_*, database\migrations\2026_11_28_000003_*, database\migrations\2026_11_28_000004_*
```

### 2. Dezarhivează Etapa 2
```powershell
Expand-Archive -Path "$HOME\Downloads\vizite-etapa-2.zip" -DestinationPath . -Force
```
(suprascrie și `app/Providers/Filament/AdminPanelProvider.php` – adaugă numele congregației și meniul grupat)

### 3. Numele congregației – adaugă în `.env`
```env
CONGREGATION_NAME="Congregația Oradea Nord"
```

### 4. Recreează baza (datele de test se refac)
```powershell
php artisan optimize:clear
php artisan migrate:fresh --seed
```

Intră pe http://vizite.test/admin → `admin@vizite.test` / `password`

---

## Test (10 minute)

1. **Vestitori** – ~40 vestitori demo. Filtrează „Vârstnic”. Deschide „Ion Popescu”: soția e „Maria Popescu”.
2. **Grupe de vizitare** – 6 cupluri, 3 perechi de frați, 4 de surori. Coloana „Tip” e completată automat.
   Încearcă: în Vestitori bifează 2 surori → Acțiuni în masă → „Formează grupă din selecție”.
3. **Frați și familii vizitate** – 11 fișe (3 familii, 5 surori, 3 frați). Deschide „Sr. Ana Stan”:
   are obiective și coordonate → butonul „Testează în Waze”. La altă fișă apasă „Află coordonatele din adresă”.
4. **Campanii vizite** → „Vizite Decembrie 2026” → **Generează vizitele**. Verifică:
   - la frații în vârstă (Fr. …) nu sunt trimise două surori
   - la „Familia Ionescu” nu e grupa lui Ion Popescu (rudă exclusă)
   - butonul **Waze** pe fiecare vizită
5. La o vizită → **Efectuată** → vezi obiectivele, bifează „Obiective atinse”.
6. **Import**: Vestitori → „Importă din Excel (CSV)” → descarcă șablonul, completează 2–3 rânduri, salvează ca *CSV UTF-8*, importă.

## Șablon CSV

| coloană | exemplu | obs. |
|---|---|---|
| nume | Popescu | obligatoriu |
| prenume | Ion | obligatoriu (sau „nume” = „Popescu Ion”) |
| gen | frate / sora | obligatoriu (merge și M/F) |
| telefon, email, adresa, localitate, zona | | opțional |
| familie | Popescu | aceeași valoare la membrii familiei |
| sot_sotie | Maria Popescu | numele complet al soțului/soției |
| masina, poate_vizita, varstnic | da / nu | |
| observatii | | |

## Dacă „Află coordonatele” dă eroare
Pe Windows, PHP din Laragon poate refuza conexiunile HTTPS (eroare cURL 60).
Laragon → Menu → PHP → php.ini, caută `curl.cainfo` și setează calea către `cacert.pem` din Laragon
(ex. `curl.cainfo = "C:\n\laragon\etc\ssl\cacert.pem"`), apoi Restart. Waze funcționează și fără coordonate (după adresă).

## Următoarea etapă (propunere)
Notificări (email + eveniment în calendar .ics, memento cu o zi înainte), mesaj WhatsApp gata scris pentru fiecare grupă,
apoi panoul de pe telefon pentru vestitori (PWA) unde își văd vizitele, deschid Waze și confirmă vizita.

# Etapa 2.1 – vârstă (peste 70 ani) și cine s-a oferit să viziteze

## Ce e nou
- **Data nașterii** la fiecare vestitor; în listă apare coloana **Vârsta** (roșu de la 70 de ani).
- **Cine primește vizite** se stabilește automat: de la **70 de ani** în sus.
  Câmpul „Primește vizite” are 3 variante:
  - *Automat (după vârstă)* – implicit
  - *Da, indiferent de vârstă* – pentru cineva mai tânăr bolnav / singur
  - *Nu* – pentru cineva care nu dorește vizite
- Cine **împlinește 70 de ani** intră automat la vizite: la salvare, la import, la „Generează vizitele”
  și cu butonul **„Actualizează după vârstă”** din „Frați și familii vizitate”.
- Dacă vârstnicul e căsătorit, fișa e pe **familie** (soțul/soția sunt incluși).
- **S-a oferit să viziteze**: de acum implicit **nu**. Îi marchezi:
  - direct din listă, cu comutatorul din coloana „S-a oferit”, sau
  - bifezi mai mulți → Acțiuni în masă → „Marchează: s-au oferit să viziteze”.
  Doar ei pot fi puși în grupe de vizitare.
- Import: coloane noi `data_nasterii` (15.03.1950 sau doar 1950), `varsta` (ex. 74), `primeste_vizite`.
  Șablonul descărcabil a fost actualizat.
- Vârsta de la care se intră la vizite se poate schimba în `.env`: `VIZITE_VARSTA=70`.

## Instalare
```powershell
Expand-Archive -Path "$HOME\Downloads\vizite-etapa-2.1.zip" -DestinationPath . -Force
php artisan optimize:clear
php artisan migrate:fresh --seed
```
`migrate:fresh` reface datele de test (cu date de naștere). Dacă ai introdus deja date reale și vrei să le păstrezi,
folosește în loc `php artisan migrate`.

## Test
1. **Vestitori** → coloana Vârsta. Filtrează „Primește vizite”: apar cei de peste 70 + Sr. Elisabeta Costea (64 ani, „Da”).
2. Deschide un vestitor de 60 de ani → schimbă data nașterii în 1950 → Salvează.
   În „Frați și familii vizitate” apare automat fișa lui (sau a familiei).
3. Pune-i înapoi „Primește vizite: Nu” → fișa devine inactivă.
4. În listă, apasă comutatorul „S-a oferit” la câțiva vestitori; filtrează „Pot vizita, dar nu au grupă”,
   bifează doi → „Formează grupă de vizitare din selecție”.
5. Campanie → **Generează vizitele**.

## Comandă utilă (pentru server, mai târziu, rulată zilnic)
```powershell
php artisan vizite:sync-varstnici
```

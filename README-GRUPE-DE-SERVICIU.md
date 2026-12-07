# Actualizare: Grupe de serviciu + Echipe de vizitare

## Ce e nou
- **Grupe de serviciu** (meniu Congregație): cele 6 grupe, cu **supraveghetor** și **asistent**.
  La migrare, „Grupa 1…6” din câmpul Zonă devin automat grupe de serviciu (nu pierzi nimic).
- Fiecare vestitor, fiecare fișă de vizitare și fiecare echipă aparțin unei grupe de serviciu
  (echipa primește automat grupa membrilor). Filtre pe grupă în toate listele.
- **„Grupe de vizitare” se numesc acum „Echipe de vizitare”**, ca să nu se confunde cu grupele de serviciu.
- **Repartizarea rămâne în familia grupei**: întâi echipe din aceeași grupă de serviciu; doar dacă grupa
  nu are echipă potrivită și liberă, ajută echipe din alte grupe (de preferință cu mașină).
- La **Generează vizitele**: opțiunile „Doar în interiorul grupei de serviciu” și „Doar pentru grupele…”.
- **Pagina grupei**: vârstnicii grupei (ultima vizită, următoarea, nevoi raportate), echipele, vestitorii
  (cu comutatorul „S-a oferit”). În listă: „Acoperire” – dacă echipele grupei ajung pentru vizitații ei.
- Pe pagina principală: tabel **„Pe grupe de serviciu”** (vizitați, nevizitați în 30 de zile, echipe).
- „Schimbă echipa” arată întâi echipele din aceeași grupă (✓ aceeași grupă).
- Importul citește coloana `grupa_de_serviciu` (sau „Grupa 4” scris la zonă, ca în fișierul tău).

## Instalare
Arhiva conține aplicația completă (toate etapele până acum) – suprascrie tot.
```powershell
Expand-Archive -Path "$HOME\Downloads\vizite-grupe-serviciu.zip" -DestinationPath . -Force
php artisan optimize:clear
php artisan migrate
```
`migrate` păstrează datele și mută „Grupa X” din Zonă în grupele de serviciu.

## După instalare
1. **Congregație → Grupe de serviciu** → deschide fiecare grupă → alege supraveghetorul și asistentul.
2. Uită-te la coloana **Acoperire**: unde scrie „Au nevoie de ajutor”, formează echipe noi în acea grupă
   (din pagina grupei → Vestitori → comutatorul „S-a oferit”, apoi Vestitori → „Formează echipă din selecție”).
3. Campanie → **Generează vizitele** (bifează „Șterge mai întâi vizitele programate” ca să refaci repartizarea pe grupe).

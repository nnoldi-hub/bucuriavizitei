# Actualizare: ajutor între grupe

Arhiva conține aplicația completă (cu tot ce s-a făcut până acum, inclusiv nevoi / absențe / raport).

## Instalare
```powershell
Expand-Archive -Path "$HOME\Downloads\vizite-ajutor-grupe.zip" -DestinationPath . -Force
php artisan optimize:clear
php artisan migrate
```

## Ce s-a schimbat

### „Vezi tot, ai grijă de ai tăi”
- **Fiecare supraveghetor/asistent vede toată congregația**: toate grupele, vârstnicii, echipele, vizitele, nevoile.
  Listele pornesc filtrate pe „grupa mea” (filtrul se poate scoate cu un click).
- **Modifică doar în grupa lui.** La celelalte grupe vede detaliile (butonul „Vezi”), fără să poată schimba.
  Grupele de serviciu au acum o pagină de vizualizare pentru toți; grupa ta e evidențiată în listă.
- **Vizitele făcute de echipele lui** (chiar la vârstnici din altă grupă) le vede și le poate gestiona:
  WhatsApp, confirmare, schimbare de dată. Filtrul „Ale grupei mele” le include.
- Coordonatorul vede și modifică tot, ca până acum.

### Panou „Unde e nevoie de ajutor” (meniu Vizite, primul)
Comun pentru toți supraveghetorii, pe toată congregația:
1. **Fără echipă** în campania curentă → „Trimite o echipă” (din grupa ta; ✓ aceeași grupă, „grupă vecină”, 🚗, ⚠ plecați).
2. **Echipa nu mai poate ajunge** → „Preia cu o echipă”.
3. **Nevoi fără cineva care să se ocupe** → „Mă ocup eu” sau „Desemnează un frate” din grupa ta.
Supraveghetorul grupei respective vede imediat cine a preluat. Numărul apare în meniu și pe pagina principală.

### Grupe vecine
- Grupe de serviciu → Modifică → **„Grupe vecine”** (doar coordonatorul). Relația se salvează în ambele sensuri.
- Repartizarea automată: **întâi echipe din aceeași grupă → apoi din grupele vecine → apoi din restul congregației**.

### Raport lunar
Supraveghetorii pot alege „Grupa mea” sau „Toată congregația”.

## Test
1. Ca admin: Grupe de serviciu → setează vecinii (ex. grupele din Pantelimon între ele) și supraveghetorii.
2. Campanie → Generează vizitele (cu „Șterge mai întâi…”) → într-o grupă cu multe vârstnici, o parte primesc echipe din grupa vecină.
3. Intră Incognito cu contul supraveghetorului altei grupe → „Unde e nevoie de ajutor” → „Trimite o echipă” la un vârstnic din altă grupă.
4. Verifică: el vede vizita (filtrul „Ale grupei mele”), iar supraveghetorul grupei vârstnicului o vede și el.
5. Încearcă să modifici un vestitor din altă grupă: apare doar „Vezi”, nu „Modifică”.

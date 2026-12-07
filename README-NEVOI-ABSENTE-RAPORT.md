# Actualizare: Nevoi de urmărit · Absențe · Raport lunar

Arhiva conține aplicația completă (cu tot ce s-a făcut până acum).

## Instalare
```powershell
Expand-Archive -Path "$HOME\Downloads\vizite-nevoi-absente-raport.zip" -DestinationPath . -Force
php artisan optimize:clear
php artisan migrate
```
`migrate` adaugă 2 tabele noi (nevoi, absențe); datele existente rămân.

---

## 1. Nevoi de urmărit (meniu Vizite → Nevoi de urmărit)
- Când o vizită e confirmată cu „are nevoie de transport” sau „are nevoie de ajutor”, se creează automat o **nevoie**.
  La „ajutor” se alege și felul: cumpărături, treburi în casă, medic/farmacie, alt ajutor (în admin și pe pagina vizitei de pe telefon).
- Fiecare nevoie are: **cine se ocupă** (întâi frații din aceeași grupă, 🚗 = are mașină), **termen** (implicit 7 zile), **status**.
- Butoane: **Atribuie**, **WhatsApp** (mesaj gata scris către cel care se ocupă: ce, pentru cine, adresa, Waze, termen), **Rezolvată**.
- Filtre: deschise, fără responsabil, termen depășit, pe grupă. Numărul din meniu = nevoi deschise.
- Apar și pe pagina grupei de serviciu, pe fișa celui vizitat și pe pagina principală („Nevoi deschise – X fără responsabil”).
- Se pot adăuga și manual („Nevoie nouă”), de ex. când cineva sună.

### Test
Vizite → o vizită → „Efectuată” → bifează „Are nevoie de ajutor” → Cumpărături → „medicamente joi” → Confirmă.
Meniu Nevoi de urmărit → nevoia e acolo → Atribuie unui frate → WhatsApp → Rezolvată.

## 2. Absențe (Vestitori → fișa vestitorului → jos „Absențe”)
- Treci perioada în care cineva e plecat (concediu, spital, la copii…).
- **Repartizarea** ține cont: dacă echipa e plecată toată luna, nu primește vizite; dacă e plecată doar o parte,
  data propusă cade în zilele în care e acasă.
- Vizitele **deja programate** în perioada absenței sunt mutate automat la „Necesită atenție”
  (cu motivul „X e plecat 10.12–20.12”), ca să le dai altei echipe cu „Schimbă echipa”.
- Mai mulți odată: Vestitori → bifezi → Acțiuni → **„Adaugă absență (plecați)”** (ex. un cuplu).
- În liste: coloana **„Plecat”** la vestitori, filtrul „Plecați acum”, coloana „Absențe (30 zile)” la echipe.

### Test
Fișa unui frate dintr-o echipă care are o vizită programată → Absențe → Adaugă (perioada care include data vizitei)
→ vizita apare roșu la „Necesită atenție”. Apoi o campanie nouă → Generează: echipa lui nu primește zile din absență.

## 3. Raport lunar (meniu Vizite → Raport lunar)
- Alegi luna. Vezi: câți au fost vizitați din total (acoperire %), vizite efectuate/programate, „nu a fost acasă”,
  „nu au putut”, nevoi noi/rezolvate/deschise, echipele care au vizitat.
- **Tabel pe grupe de serviciu** (acoperirea colorată: verde ≥80%, portocaliu ≥50%, roșu sub 50%).
- **Lista celor nevizitați în lună**, cu data ultimei vizite (roșu dacă au trecut peste 60 de zile sau niciodată).
- **Nevoile încă deschise**, cu responsabil și termen.
- **„Tipărește / PDF”** deschide o pagină curată, A4 → în fereastra de tipărire alegi „Salvează ca PDF”.
- Supraveghetorii văd raportul doar pentru grupa lor.

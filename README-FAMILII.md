# Actualizare: păstorirea pe familii

Arhiva conține aplicația completă.

## Instalare
```powershell
Expand-Archive -Path "$HOME\Downloads\vizite-familii.zip" -DestinationPath . -Force
php artisan optimize:clear
php artisan migrate
```
Apoi, o singură dată: **Păstorire → Familiile congregației → „Formează familiile”**.

## Ce e nou (după principiile pentru bătrâni)
1. **Pe familii** – „comunicare regulată cu fiecare familie”: soții și cei care locuiesc împreună sunt o familie;
   o persoană singură e tot o „familie”. Se formează automat (buton + după fiecare import); se corectează din fișa
   vestitorului → „Familia (pentru păstorire)”.
2. **Contacte scurte** – păstorirea nu e doar prin vizite: butonul **„Am stat de vorbă”** (la întrunire, în predicare,
   telefon/mesaj). Se notează **doar data și ocazia**. Vizitele de păstorire care au avut loc intră automat.
3. **„Familiile mele”** – fiecare bătrân are familiile de care se îngrijește în primul rând:
   „Împarte familiile între bătrâni” (echilibrat, pe grupe, nimeni nu-și primește propria familie) sau manual
   („Bătrân responsabil”, ori bifezi mai multe → „Atribuie unui bătrân”). Filtrul „Familiile mele” e implicit.
4. **Scopul vizitei** apare sus când planifici o vizită de păstorire (laude, încurajări, dar spiritual, ascultare,
   Cuvântul lui Dumnezeu, rugăciune, confidențialitate) – doar ca amintire, nu se salvează nimic.

Roșu = fără contact notat de peste 12 luni (`.env`: `VIZITE_PASTORIRE_LUNI`). Vizibil doar bătrânilor.

## Test
1. Vestitori: marchează bătrânii (Responsabilitate = Bătrân).
2. Păstorire → Familiile congregației → „Formează familiile” → verifică câteva (ex. Familia Andrei = Cornel + Laura).
3. „Împarte familiile între bătrâni” → filtrul „Familiile mele” (dacă ești bătrân cu cont legat de fișă).
4. La o familie: „Am stat de vorbă” → La întrunire → devine verde.
5. „Planifică vizită” → vezi amintirea scopului sus → după „A avut loc”, familia arată contactul „Vizită de păstorire”.

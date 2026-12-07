# Actualizare: Responsabilități · Păstorire · Instruirea fraților

Arhiva conține aplicația completă (toate etapele de până acum).

## Instalare
```powershell
Expand-Archive -Path "$HOME\Downloads\vizite-pastorire-instruire.zip" -DestinationPath . -Force
php artisan optimize:clear
php artisan migrate
```

## 1. Responsabilitate (Vestitori → fișa unui frate)
- Câmp nou **Responsabilitate**: Bătrân / Slujitor auxiliar (îl setează coordonatorul).
- Bătrânii și slujitorii auxiliari **cu cont** primesc aceleași drepturi ca supraveghetorul **în grupa lor**
  („ceilalți bătrâni și slujitori auxiliari din grupă trebuie să fie gata să-i ajute”).
- Contul se face ca la supraveghetori: fișa fratelui → „Cont” → „Creează cont”.

## 2. Păstorire (meniu nou „Păstorire”)
🔒 Se notează **doar cine, când și cu cine** – niciodată conținutul discuției.
- **Vizite de păstorire**: vestitorul (sau familia), bătrânul care conduce, însoțitorul (bătrân sau slujitor auxiliar),
  data și **durata stabilită**. La alegerea însoțitorului apare îndrumarea: subiecte confidențiale / probleme serioase → doi bătrâni.
- Dacă însoțitorul e slujitor auxiliar: bifezi ce îi ceri (o idee biblică / experiență, rugăciunea de încheiere)
  și amintirea „discută înainte cu el cum vă așteptați să decurgă vizita”.
- **WhatsApp însoțitor**: data, durata, adresa, Waze și ce are de pregătit – fără subiectul vizitei.
- **„A avut loc”**: „Mai e nevoie de o vizită” (se planifică automat) și „Am discutat cu slujitorul auxiliar cum a decurs vizita”.
  Filtrul „De discutat cu slujitorul auxiliar” arată ce a rămas.
- **Situația pe vestitori**: data ultimei vizite de păstorire pentru fiecare; roșu peste 12 luni
  (se schimbă în `.env`: `VIZITE_PASTORIRE_LUNI=12`); buton „Planifică”.
- Acces: **bătrânii** văd tot modulul; **slujitorii auxiliari** văd doar vizitele la care sunt însoțitori;
  ceilalți nu văd modulul deloc. (Administratorul are acces ca un bătrân.)

## 3. Instruirea fraților (Păstorire → Instruirea fraților)
- **Parcurs** pentru un frate tânăr: îndrumător (bătrân sau slujitor), domenii urmărite, obiective formulate pozitiv.
- **Activități și încurajări**: ce a făcut + „Apreciere și sugestii”. Filtrul „Fără apreciere încă” amintește cui îi datorăm o încurajare.
- **Se completează automat** când fratele:
  - însoțește un bătrân la o vizită de păstorire (cu ce a pregătit),
  - face o vizită de încurajare la vârstnici (cu echipa lui),
  - rezolvă o nevoie (transport, cumpărături…).
- Sus pe pagina parcursului: progresul pe domenii în ultimele 12 luni (verde ≥3, galben 1–2).
- Domeniile se pot schimba în `config/vizite.php` → `training_areas`, după cum hotărăsc bătrânii.
- Acces: bătrânii văd toate parcursurile; un îndrumător (ex. slujitor auxiliar) doar pe fratele pe care îl îndrumă.

## Test
1. Vestitori → marchează câțiva frați ca Bătrân / Slujitor auxiliar (și pe tine, dacă ești bătrân).
2. Păstorire → Vizite de păstorire → Planifică (bătrân + slujitor) → bifează „pregătește o idee biblică” → WhatsApp însoțitor.
3. Păstorire → Instruirea fraților → începe un parcurs pentru slujitorul de la pasul 2.
4. Vizita de la pasul 2 → „A avut loc” → bifează discuția cu SA → în parcursul lui apare activitatea automat → adaugă o apreciere.
5. Situația pe vestitori → filtrează pe grupă → „Planifică”.

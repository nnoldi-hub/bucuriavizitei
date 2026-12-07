<?php

return [

    /*
    | MOD SIMPLU (implicit pornit): aplicația rămâne un ajutor discret pentru vizitele la frații în vârstă
    | și pentru nevoile lor practice – fără liste de păstorire, evaluări, procente sau alarme.
    | Modulele de mai jos sunt doar ascunse (nu șterse); se pot porni individual dacă bătrânii hotărăsc.
    */
    'simple_mode' => (bool) env('VIZITE_MOD_SIMPLU', true),

    'modules' => [
        'pastorire' => (bool) env('VIZITE_MODUL_PASTORIRE', false),   // vizite de păstorire, familii, contacte
        'instruire' => (bool) env('VIZITE_MODUL_INSTRUIRE', false),   // parcursuri de instruire
        'raport' => (bool) env('VIZITE_MODUL_RAPORT', false),         // raportul lunar detaliat (procente, tabele)
        'absente' => (bool) env('VIZITE_MODUL_ABSENTE', false),       // absențele vizitatorilor
        'conturi_grupe' => (bool) env('VIZITE_MODUL_CONTURI_GRUPE', false), // conturi pentru toți supraveghetorii / bătrânii
    ],

    // Numele congregației (apare în colțul aplicației)
    'congregation' => env('CONGREGATION_NAME', 'Congregația mea'),

    /*
    | Cine pe cine poate vizita.
    | Cheia = tipul grupei de vizitare, valorile = tipurile de persoane vizitate permise.
    | Tipuri vizitați: frate, sora, familie
    | Modifică aici dacă vrei alte reguli.
    */
    'compatibility' => [
        'cuplu' => ['frate', 'sora', 'familie'],
        'doi_frati' => ['frate', 'sora', 'familie'],
        'doua_surori' => ['sora', 'familie'],
        'frate' => ['frate', 'familie'],   // un singur frate
        'sora' => ['sora'],                // o singură soră
        'mixt' => ['familie'],             // frate + soră care nu sunt căsătoriți
    ],

    // De la ce vârstă un vestitor intră automat la vizite
    'elderly_age' => (int) env('VIZITE_VARSTA', 70),

    // Păstorire: după câte luni fără vizită de păstorire e evidențiat un vestitor
    'shepherding_months' => (int) env('VIZITE_PASTORIRE_LUNI', 12),

    /*
    | Domenii de instruire pentru frații tineri. Lista se poate adapta după cum hotărăsc bătrânii.
    */
    'training_areas' => [
        'pastorire' => 'Însoțește un bătrân la vizite de păstorire',
        'vizite_incurajare' => 'Vizite de încurajare la vârstnici',
        'ajutor_practic' => 'Ajutor practic (transport, cumpărături, treburi)',
        'serviciu_teren' => 'Organizare și sprijin în serviciul de teren',
        'intruniri' => 'Pregătirea și prezentarea părților la întruniri',
        'sarcini' => 'Sarcini încredințate de bătrâni în congregație',
        'altele' => 'Altele',
    ],

    // Valori implicite pentru grupele noi
    'default_max_visits_per_campaign' => 2,
];

<?php

namespace App\Services;

use App\Enums\Gender;
use App\Enums\VisiteeType;
use App\Models\Publisher;
use App\Models\Visitee;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Import vestitori din CSV (Excel → „Salvare ca” → „CSV UTF-8” sau CSV simplu, cu ; sau ,).
 *
 * Coloane recunoscute (antet, fără contare la diacritice / majuscule):
 *  nume, prenume, gen, data_nasterii (zz.ll.aaaa sau doar anul), varsta, telefon, email,
 *  adresa, localitate, zona, familie, sot_sotie, masina, poate_vizita, primeste_vizite, observatii
 * „poate_vizita” = s-a oferit să facă vizite (implicit: nu).
 * „primeste_vizite” = da → primește vizite indiferent de vârstă; nu → niciodată; gol → automat (peste 70 ani).
 * Dacă lipsește „prenume”, coloana „nume” e tratată ca „Nume Prenume” (ex. „Popescu Ion”).
 */
class PublisherImportService
{
    protected const ALIASES = [
        'nume' => 'last_name', 'nume_familie' => 'last_name',
        'prenume' => 'first_name',
        'gen' => 'gender', 'sex' => 'gender',
        'telefon' => 'phone', 'tel' => 'phone', 'mobil' => 'phone',
        'email' => 'email', 'e_mail' => 'email',
        'adresa' => 'address',
        'localitate' => 'city', 'oras' => 'city',
        'zona' => 'zone', 'cartier' => 'zone',
        'grupa' => 'service_group', 'grupa_de_serviciu' => 'service_group', 'grupa_serviciu' => 'service_group',
        'familie' => 'family', 'familia' => 'family',
        'sot_sotie' => 'spouse', 'sot' => 'spouse', 'sotie' => 'spouse', 'sotul_sotia' => 'spouse', 'sot_sotia' => 'spouse',
        'data_nasterii' => 'birth_date', 'data_nastere' => 'birth_date', 'data_de_nastere' => 'birth_date',
        'nascut' => 'birth_date', 'birth_date' => 'birth_date', 'anul_nasterii' => 'birth_date',
        'varsta' => 'age', 'ani' => 'age',
        'masina' => 'has_car', 'are_masina' => 'has_car',
        'poate_vizita' => 'can_visit', 'vizitator' => 'can_visit', 's_a_oferit' => 'can_visit', 'oferit' => 'can_visit',
        'varstnic' => 'visits_mode', 'in_varsta' => 'visits_mode', 'primeste_vizite' => 'visits_mode',
        'observatii' => 'notes', 'note' => 'notes',
    ];

    /** @return array{created:int, updated:int, spouses:int, visitees:int, errors:array<int,string>} */
    public function importFile(string $path, bool $createVisitees = true): array
    {
        return $this->importRows($this->readCsv($path), $createVisitees);
    }

    /**
     * @param array<int, array<string, string|null>> $rows rânduri cu chei normalizate (last_name, first_name…)
     */
    public function importRows(array $rows, bool $createVisitees = true): array
    {
        $stats = ['created' => 0, 'updated' => 0, 'spouses' => 0, 'visitees' => 0, 'errors' => []];

        DB::transaction(function () use ($rows, $createVisitees, &$stats) {
            $spouseLinks = [];

            foreach ($rows as $i => $row) {
                $line = $i + 2; // +1 antet, +1 index de la 0
                [$first, $last] = $this->resolveName($row);

                if ($last === '' || $first === '') {
                    $stats['errors'][] = "Rândul {$line}: lipsește numele sau prenumele.";
                    continue;
                }

                $gender = Gender::fromText($row['gender'] ?? null);
                if (! $gender) {
                    $stats['errors'][] = "Rândul {$line} ({$first} {$last}): gen necunoscut „".($row['gender'] ?? '')."” (folosește frate/sora sau M/F).";
                    continue;
                }

                $publisher = $this->findByName($first, $last) ?? new Publisher;
                $isNew = ! $publisher->exists;

                $publisher->fill(array_filter([
                    'first_name' => $first,
                    'last_name' => $last,
                    'gender' => $gender,
                    'phone' => $row['phone'] ?? null,
                    'email' => $row['email'] ?? null,
                    'address' => $row['address'] ?? null,
                    'city' => $row['city'] ?? null,
                    'zone' => $row['zone'] ?? null,
                    'family' => $row['family'] ?? null,
                    'notes' => $row['notes'] ?? null,
                ], fn ($v) => $v !== null && $v !== ''));

                // Grupa de serviciu (coloana „grupa_de_serviciu”, sau „Grupa 4” scris la zonă)
                $sgName = $row['service_group'] ?? null;
                if (! $sgName && preg_match('/^\s*grupa\b/iu', (string) ($row['zone'] ?? ''))) {
                    $sgName = $row['zone'];
                    $publisher->zone = null;
                }
                if ($sgName !== null && trim($sgName) !== '') {
                    $publisher->service_group_id = \App\Models\ServiceGroup::findOrCreateByName($sgName)?->id;
                }

                $birth = $this->parseBirthDate($row['birth_date'] ?? null, $row['age'] ?? null);
                if ($birth) {
                    $publisher->birth_date = $birth;
                }

                if (array_key_exists('visits_mode', $row) && trim((string) $row['visits_mode']) !== '') {
                    $mode = mb_strtolower(trim((string) $row['visits_mode']));
                    $publisher->visits_mode = $this->bool($mode) ? 'da' : (in_array($mode, ['nu', 'n', '0', 'no'], true) ? 'nu' : 'auto');
                } elseif ($isNew) {
                    $publisher->visits_mode = 'auto';
                }

                foreach (['has_car' => false, 'can_visit' => false] as $field => $default) {
                    if (array_key_exists($field, $row) && trim((string) $row[$field]) !== '') {
                        $publisher->{$field} = $this->bool($row[$field]);
                    } elseif ($isNew) {
                        $publisher->{$field} = $default;
                    }
                }

                $publisher->save();
                $isNew ? $stats['created']++ : $stats['updated']++;

                if (! empty($row['spouse'])) {
                    $spouseLinks[$publisher->id] = $row['spouse'];
                }
            }

            // Leagă soții (după ce toți sunt în bază)
            foreach ($spouseLinks as $publisherId => $spouseName) {
                $publisher = Publisher::find($publisherId);
                $spouse = $this->findByFullName($spouseName);

                if (! $spouse || $spouse->id === $publisher->id) {
                    $stats['errors'][] = "{$publisher->full_name}: nu am găsit soțul/soția „{$spouseName}” în listă.";
                    continue;
                }
                if ($publisher->spouse_id !== $spouse->id) {
                    $publisher->marry($spouse);
                    $stats['spouses']++;
                }
            }

            if ($createVisitees) {
                $stats['visitees'] = app(ElderlyVisitSync::class)->sync()['created'];
            }

            app(HouseholdBuilder::class)->build(); // familiile pentru păstorire
        });

        return $stats;
    }

    /** Creează fișe de vizitare pentru vârstnicii care nu au încă una. Soți vârstnici → „Familie”. */
    public function createVisiteesForElderly(): int
    {
        $count = 0;

        $elderly = Publisher::active()->where('is_elderly', true)
            ->whereDoesntHave('visitees')->with('spouse')->get();

        $done = [];
        foreach ($elderly as $p) {
            if (isset($done[$p->id])) {
                continue;
            }

            $members = [$p];
            // soțul/soția (de orice vârstă) e inclus(ă): se vizitează familia
            if ($p->spouse && $p->spouse->active && ! $p->spouse->visitees()->exists()) {
                $members[] = $p->spouse;
                $done[$p->spouse->id] = true;
            }

            $isFamily = count($members) > 1;

            $visitee = Visitee::create([
                'service_group_id' => $p->service_group_id,
                'type' => $isFamily ? VisiteeType::Familie : ($p->gender === Gender::Sora ? VisiteeType::Sora : VisiteeType::Frate),
                'name' => $isFamily ? "Familia {$p->last_name}" : $p->titled_name,
                'phone' => $p->phone,
                'address' => $p->address,
                'city' => $p->city,
                'zone' => $p->zone,
            ]);
            $visitee->members()->sync(collect($members)->pluck('id'));

            $done[$p->id] = true;
            $count++;
        }

        return $count;
    }

    /** Citește CSV-ul și întoarce rânduri cu chei normalizate. */
    public function readCsv(string $path): array
    {
        $content = file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);       // BOM UTF-8

        if (! mb_check_encoding($content, 'UTF-8') && function_exists('iconv')) {
            $content = iconv('Windows-1250', 'UTF-8//TRANSLIT', $content) ?: $content; // CSV vechi din Excel RO
        }

        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $header = null;
        $rows = [];
        while (($data = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
            if ($data === [null] || count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue; // rând gol
            }

            if ($header === null) {
                $header = array_map(fn ($h) => self::ALIASES[$this->normalizeKey((string) $h)] ?? null, $data);
                continue;
            }

            $row = [];
            foreach ($header as $idx => $key) {
                if ($key !== null) {
                    $row[$key] = isset($data[$idx]) ? trim($data[$idx]) : null;
                }
            }
            $rows[] = $row;
        }
        fclose($stream);

        return $rows;
    }

    /** Acceptă 15.03.1950, 15/03/1950, 1950-03-15, 1950 sau o vârstă (ex. 74). */
    protected function parseBirthDate(?string $date, ?string $age): ?\Carbon\Carbon
    {
        $date = trim((string) $date);

        try {
            if (preg_match('/^(\d{1,2})[.\/-](\d{1,2})[.\/-](\d{4})$/', $date, $m)) {
                return \Carbon\Carbon::createFromDate((int) $m[3], (int) $m[2], (int) $m[1])->startOfDay();
            }
            if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $date, $m)) {
                return \Carbon\Carbon::createFromDate((int) $m[1], (int) $m[2], (int) $m[3])->startOfDay();
            }
            if (preg_match('/^(19|20)\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromDate((int) $date, 1, 1)->startOfDay(); // doar anul
            }
        } catch (\Throwable) {
            return null;
        }

        $age = (int) trim((string) $age);
        if ($age >= 10 && $age <= 115) {
            return now()->subYears($age)->startOfDay();
        }

        return null;
    }

    protected function resolveName(array $row): array
    {
        $first = trim((string) ($row['first_name'] ?? ''));
        $last = trim((string) ($row['last_name'] ?? ''));

        if ($first === '' && str_contains($last, ' ')) {
            // „Popescu Ion Vasile” → nume: Popescu, prenume: Ion Vasile
            [$last, $first] = explode(' ', preg_replace('/\s+/', ' ', $last), 2);
        }

        return [Str::title(mb_strtolower($first)), Str::title(mb_strtolower($last))];
    }

    protected function findByName(string $first, string $last): ?Publisher
    {
        return Publisher::query()
            ->whereRaw('LOWER(first_name) = ?', [mb_strtolower($first)])
            ->whereRaw('LOWER(last_name) = ?', [mb_strtolower($last)])
            ->first();
    }

    /** Caută după „Prenume Nume” sau „Nume Prenume”. */
    protected function findByFullName(string $name): ?Publisher
    {
        $name = mb_strtolower(preg_replace('/\s+/', ' ', trim($name)));

        return Publisher::all()->first(function (Publisher $p) use ($name) {
            $a = mb_strtolower("{$p->first_name} {$p->last_name}");
            $b = mb_strtolower("{$p->last_name} {$p->first_name}");

            return $name === $a || $name === $b;
        });
    }

    protected function normalizeKey(string $key): string
    {
        $key = mb_strtolower(trim($key));
        $key = strtr($key, ['ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't']);
        $key = preg_replace('/[^a-z0-9]+/', '_', $key);

        return trim($key, '_');
    }

    protected function bool(mixed $value): bool
    {
        $v = mb_strtolower(trim((string) $value));

        return in_array($v, ['1', 'da', 'd', 'x', 'yes', 'y', 'true', 'adevarat'], true);
    }
}

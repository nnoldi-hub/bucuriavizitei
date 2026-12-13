<?php

namespace App\Services;

use App\Enums\Gender;
use App\Models\Publisher;
use App\Support\Access;
use App\Support\Features;
use Illuminate\Support\Collection;

/**
 * Lista configurabilă de vestitori: ce coloane, ce ordine, ce filtre.
 * Aceleași opțiuni sunt folosite pentru previzualizare, tipărire/PDF, Excel și CSV.
 */
class PublisherList
{
    /** @return array<string,string> coloanele disponibile (cheie => titlu) */
    public static function columns(): array
    {
        $cols = [
            'nume' => 'Nume',
            'gen' => 'Frate / soră',
            'varsta' => 'Vârsta',
            'data_nasterii' => 'Data nașterii',
            'telefon' => 'Telefon',
            'email' => 'Email',
            'adresa' => 'Adresă',
            'localitate' => 'Localitate',
            'grupa' => 'Grupa de serviciu',
            'sot' => 'Soț / soție',
            'echipa' => 'Echipă de vizitare',
            'oferit' => 'S-a oferit să viziteze',
            'primeste' => 'Primește vizite',
            'masina' => 'Are mașină',
        ];

        if (Features::on('pastorire') || Features::on('conturi_grupe')) {
            $cols['responsabilitate'] = 'Responsabilitate';
        }

        return $cols + ['gol' => 'Coloană goală (pentru notițe / semnătură)'];
    }

    public const SORTS = [
        'alfabetic' => 'Alfabetic (după nume)',
        'grupa' => 'Pe grupe de serviciu, apoi alfabetic',
        'localitate' => 'Pe localități, apoi alfabetic',
        'varsta_desc' => 'După vârstă (cei mai în vârstă primii)',
        'varsta_asc' => 'După vârstă (cei mai tineri primii)',
    ];

    public const DEFAULTS = [
        'title' => 'Lista vestitorilor',
        'columns' => ['nume', 'telefon', 'grupa'],
        'name_format' => 'nume_prenume',
        'sort' => 'alfabetic',
        'split_groups' => true,
        'numbered' => true,
        'groups' => [],
        'gender' => '',
        'only' => [],
        'age_min' => null,
        'age_max' => null,
    ];

    /** Curăță opțiunile venite din formular sau din adresă (link). */
    public static function normalize(array $o): array
    {
        $o = array_merge(self::DEFAULTS, array_filter($o, fn ($v) => $v !== null));
        $valid = array_keys(self::columns());

        $o['columns'] = array_values(array_intersect((array) $o['columns'], $valid)) ?: self::DEFAULTS['columns'];
        $o['sort'] = array_key_exists($o['sort'], self::SORTS) ? $o['sort'] : 'alfabetic';
        $o['name_format'] = in_array($o['name_format'], ['nume_prenume', 'prenume_nume'], true) ? $o['name_format'] : 'nume_prenume';
        $o['groups'] = array_map('intval', array_filter((array) $o['groups']));
        $o['only'] = array_values(array_intersect((array) $o['only'], ['elderly', 'visitors', 'car', 'inactive']));
        $o['gender'] = in_array($o['gender'], ['M', 'F'], true) ? $o['gender'] : '';
        $o['split_groups'] = filter_var($o['split_groups'], FILTER_VALIDATE_BOOLEAN);
        $o['numbered'] = filter_var($o['numbered'], FILTER_VALIDATE_BOOLEAN);
        $o['age_min'] = is_numeric($o['age_min']) ? (int) $o['age_min'] : null;
        $o['age_max'] = is_numeric($o['age_max']) ? (int) $o['age_max'] : null;
        $o['title'] = trim(strip_tags((string) $o['title'])) ?: self::DEFAULTS['title'];

        return $o;
    }

    /**
     * @return array{headers: array<string,string>, sections: Collection<int, array{title: ?string, rows: array}>, count: int}
     */
    public function build(array $options): array
    {
        $o = static::normalize($options);

        $people = Access::scopeByGroup(Publisher::query())
            ->with(['serviceGroup', 'spouse', 'visitGroups'])
            ->when(! in_array('inactive', $o['only'], true), fn ($q) => $q->where('active', true))
            ->when($o['groups'], fn ($q) => $q->whereIn('service_group_id', $o['groups']))
            ->when($o['gender'], fn ($q) => $q->where('gender', $o['gender']))
            ->when(in_array('elderly', $o['only'], true), fn ($q) => $q->where('is_elderly', true))
            ->when(in_array('visitors', $o['only'], true), fn ($q) => $q->where('can_visit', true))
            ->when(in_array('car', $o['only'], true), fn ($q) => $q->where('has_car', true))
            ->get()
            ->filter(fn (Publisher $p) => ($o['age_min'] === null || ($p->age !== null && $p->age >= $o['age_min']))
                && ($o['age_max'] === null || ($p->age !== null && $p->age <= $o['age_max'])));

        $name = fn (Publisher $p) => $o['name_format'] === 'prenume_nume'
            ? "{$p->first_name} {$p->last_name}" : "{$p->last_name} {$p->first_name}";
        $alpha = fn (Publisher $p) => mb_strtolower(\Illuminate\Support\Str::ascii($name($p)));

        $people = match ($o['sort']) {
            'grupa' => $people->sortBy([
                fn ($a, $b) => [$a->serviceGroup?->sort ?? 999, $a->serviceGroup?->name ?? 'zzz'] <=> [$b->serviceGroup?->sort ?? 999, $b->serviceGroup?->name ?? 'zzz'],
                fn ($a, $b) => $alpha($a) <=> $alpha($b),
            ]),
            'localitate' => $people->sortBy([
                fn ($a, $b) => mb_strtolower((string) $a->city) <=> mb_strtolower((string) $b->city),
                fn ($a, $b) => $alpha($a) <=> $alpha($b),
            ]),
            // fără dată de naștere → la final; apoi după dată, apoi alfabetic
            'varsta_desc' => $people->sortBy([fn ($a, $b) => [$a->birth_date ? 0 : 1, $a->birth_date?->format('Y-m-d'), $alpha($a)] <=> [$b->birth_date ? 0 : 1, $b->birth_date?->format('Y-m-d'), $alpha($b)]]),
            'varsta_asc' => $people->sortBy([
                fn ($a, $b) => ($a->birth_date ? 0 : 1) <=> ($b->birth_date ? 0 : 1),
                fn ($a, $b) => $b->birth_date?->format('Y-m-d') <=> $a->birth_date?->format('Y-m-d'),
                fn ($a, $b) => $alpha($a) <=> $alpha($b),
            ]),
            default => $people->sortBy(fn ($p) => $alpha($p)),
        };

        $headers = array_intersect_key(self::columns(), array_flip($o['columns']));
        $headers = array_replace(array_flip($o['columns']), $headers); // ordinea aleasă

        $row = fn (Publisher $p) => collect($o['columns'])->mapWithKeys(fn ($c) => [$c => $this->value($c, $p, $name)])->all();

        $splitBy = match (true) {
            $o['sort'] === 'grupa' && $o['split_groups'] => fn ($p) => $p->serviceGroup?->name ?? 'Fără grupă',
            $o['sort'] === 'localitate' && $o['split_groups'] => fn ($p) => $p->city ?: 'Fără localitate',
            default => null,
        };

        $sections = $splitBy
            ? $people->groupBy($splitBy)->map(fn ($g, $title) => ['title' => $title, 'rows' => $g->map($row)->values()->all()])->values()
            : collect([['title' => null, 'rows' => $people->map($row)->values()->all()]]);

        return ['options' => $o, 'headers' => $headers, 'sections' => $sections, 'count' => $people->count()];
    }

    protected function value(string $col, Publisher $p, \Closure $name): string
    {
        return match ($col) {
            'nume' => $name($p),
            'gen' => $p->gender === Gender::Sora ? 'Soră' : 'Frate',
            'varsta' => $p->age !== null ? (string) $p->age : '',
            'data_nasterii' => $p->birth_date?->format('d.m.Y') ?? '',
            'telefon' => (string) $p->phone,
            'email' => (string) $p->email,
            'adresa' => (string) $p->address,
            'localitate' => (string) $p->city,
            'grupa' => (string) $p->serviceGroup?->name,
            'sot' => $p->spouse ? $name($p->spouse) : '',
            'echipa' => $p->visitGroups->pluck('name')->implode(', '),
            'oferit' => $p->can_visit ? 'da' : '',
            'primeste' => $p->is_elderly ? 'da' : '',
            'masina' => $p->has_car ? 'da' : '',
            'responsabilitate' => $p->privilege?->getLabel() ?? '',
            'gol' => '',
            default => '',
        };
    }
}

<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\Publisher;
use App\Models\Visitee;
use App\Services\PublisherImportService;
use App\Services\VisitGroupBuilder;
use Illuminate\Database\Seeder;

/**
 * Date fictive pentru testare: o congregație cu ~40 vestitori,
 * cupluri, frați și surori care vizitează, vârstnici (persoane și familii).
 * Trece prin același cod ca importul CSV, deci testează și importul.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $zones = ['Grupa 1', 'Grupa 2', 'Grupa 3', 'Grupa 4']; // devin grupe de serviciu la import
        $rows = [];
        $z = fn (int $i) => $zones[$i % count($zones)];
        $addr = fn (int $i) => 'Str. Exemplu nr. '.($i + 1);

        // 6 cupluri care vizitează
        $couples = [['Popescu', 'Ion', 'Maria'], ['Rus', 'Daniel', 'Ana'], ['Mureșan', 'Andrei', 'Ioana'],
            ['Bogdan', 'Cristian', 'Elena'], ['Sabău', 'Florin', 'Simona'], ['Oprea', 'Marius', 'Diana']];
        foreach ($couples as $i => [$last, $him, $her]) {
            $rows[] = ['last_name' => $last, 'first_name' => $him, 'gender' => 'frate', 'spouse' => "$her $last",
                'address' => $addr($i), 'city' => 'Oradea', 'zone' => $z($i), 'can_visit' => 'da', 'birth_date' => (1970 + $i * 3).'-05-10', 'has_car' => $i % 2 ? 'nu' : 'da', 'phone' => '07401000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)];
            $rows[] = ['last_name' => $last, 'first_name' => $her, 'gender' => 'sora', 'spouse' => "$him $last",
                'can_visit' => 'da', 'birth_date' => (1972 + $i * 3).'-08-20', 'address' => $addr($i), 'city' => 'Oradea', 'zone' => $z($i), 'phone' => '07402000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)];
        }

        // 6 frați și 8 surori care vizitează
        foreach (['Chiriac Radu', 'Vlad Sorin', 'Lazăr Adrian', 'Pavel Bogdan', 'Tudose Emil', 'Nistor Paul'] as $i => $n) {
            $rows[] = ['last_name' => $n, 'gender' => 'frate', 'can_visit' => 'da', 'zone' => $z($i), 'city' => 'Oradea', 'has_car' => $i < 3 ? 'da' : 'nu'];
        }
        foreach (['Dinu Laura', 'Matei Carmen', 'Lungu Adina', 'Cristea Roxana', 'Neagu Alina', 'Toma Bianca', 'Ilie Corina', 'Barbu Monica'] as $i => $n) {
            $rows[] = ['last_name' => $n, 'gender' => 'sora', 'can_visit' => 'da', 'zone' => $z($i + 1), 'city' => 'Oradea', 'has_car' => $i % 3 ? 'nu' : 'da'];
        }

        // Vârstnici (peste 70 ani, după data nașterii): 3 familii, 5 surori, 3 frați
        // + o soră de 64 de ani care primește vizite pentru că e bolnavă (primeste_vizite = da)
        $rows[] = ['last_name' => 'Costea Elisabeta', 'gender' => 'sora', 'birth_date' => '1962', 'visits_mode' => 'da',
            'address' => 'Str. Nufărului nr. 4', 'city' => 'Oradea', 'zone' => 'Grupa 2', 'notes' => 'Imobilizată temporar'];
        foreach ([['Ionescu', 'Gheorghe', 'Elena'], ['Marin', 'Vasile', 'Florica'], ['Dumitrescu', 'Petre', 'Aurelia']] as $i => [$last, $him, $her]) {
            foreach ([[$him, 'frate', $her], [$her, 'sora', $him]] as [$first, $g, $sp]) {
                $rows[] = ['last_name' => $last, 'first_name' => $first, 'gender' => $g, 'spouse' => "$sp $last",
                    'birth_date' => (1944 + $i).'-03-15', 'address' => 'Bd. Republicii nr. '.(10 + $i), 'city' => 'Oradea', 'zone' => $z($i)];
            }
        }
        foreach (['Stan Ana', 'Georgescu Victoria', 'Petrescu Rodica', 'Pop Lucreția', 'Radu Paraschiva'] as $i => $n) {
            $rows[] = ['last_name' => $n, 'gender' => 'sora', 'birth_date' => '15.06.'.(1940 + $i * 2),
                'address' => 'Str. Primăverii nr. '.($i + 3), 'city' => 'Oradea', 'zone' => $z($i + 2)];
        }
        foreach (['Tudor Constantin', 'Ene Dumitru', 'Moldovan Ștefan'] as $i => $n) {
            $rows[] = ['last_name' => $n, 'gender' => 'frate', 'age' => (string) (75 + $i),
                'address' => 'Str. Avram Iancu nr. '.($i + 7), 'city' => 'Oradea', 'zone' => $z($i + 3)];
        }

        app(PublisherImportService::class)->importRows($rows, createVisitees: true);

        // Grupe: cuplurile automat, apoi perechi de frați și de surori
        $builder = app(VisitGroupBuilder::class);
        $builder->createFromCouples();

        // perechi de frați / surori, de preferință din aceeași grupă de serviciu
        foreach (['M', 'F'] as $gender) {
            $ids = Publisher::visitors()->whereNull('spouse_id')->where('gender', $gender)
                ->orderBy('service_group_id')->orderBy('id')->pluck('id');
            foreach ($ids->chunk(2) as $pair) {
                $builder->create($pair->values()->all());
            }
        }

        // supraveghetor + asistent pentru fiecare grupă (frați care vizitează)
        foreach (\App\Models\ServiceGroup::all() as $sg) {
            $brothers = Publisher::where('service_group_id', $sg->id)->where('gender', 'M')->where('can_visit', true)->pluck('id');
            $sg->update(['overseer_id' => $brothers->get(0), 'assistant_id' => $brothers->get(1)]);
        }

        // Exemple: obiective, coordonate GPS și o rudă exclusă
        Visitee::where('name', 'like', '%Ana Stan%')->first()?->update([
            'objectives' => "• citim împreună textul zilei\n• întrebăm dacă are nevoie de cumpărături",
            'latitude' => 47.0465, 'longitude' => 21.9189,
        ]);
        Visitee::where('name', 'Familia Ionescu')->first()?->excludedPublishers()
            ->syncWithoutDetaching([Publisher::where('last_name', 'Popescu')->where('first_name', 'Ion')->value('id') => ['reason' => 'Rudă']]);

        Campaign::firstOrCreate(['name' => 'Vizite Decembrie 2026'], [
            'starts_on' => '2026-12-01',
            'ends_on' => '2026-12-31',
        ]);
    }
}

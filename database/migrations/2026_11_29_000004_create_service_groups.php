<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Grupele de serviciu ale congregației
        Schema::create('service_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('overseer_id')->nullable()->constrained('publishers')->nullOnDelete();
            $table->foreignId('assistant_id')->nullable()->constrained('publishers')->nullOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        foreach (['publishers', 'visitees', 'visit_groups'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->foreignId('service_group_id')->nullable()->after('id')->constrained()->nullOnDelete();
            });
        }

        // Datele existente: „Grupa 4” din câmpul Zonă devine grupă de serviciu
        $map = [];
        $names = DB::table('publishers')->whereNotNull('zone')->distinct()->pluck('zone')
            ->merge(DB::table('visitees')->whereNotNull('zone')->distinct()->pluck('zone'))
            ->filter(fn ($z) => preg_match('/^\s*grupa\b/iu', $z))
            ->map(fn ($z) => trim(preg_replace('/\s+/', ' ', $z)))
            ->unique()
            ->sort(SORT_NATURAL);

        foreach ($names->values() as $i => $name) {
            $map[mb_strtolower($name)] = DB::table('service_groups')->insertGetId([
                'name' => $name, 'sort' => $i + 1, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach (['publishers', 'visitees'] as $t) {
            foreach (DB::table($t)->whereNotNull('zone')->get(['id', 'zone']) as $row) {
                $key = mb_strtolower(trim(preg_replace('/\s+/', ' ', $row->zone)));
                if (isset($map[$key])) {
                    DB::table($t)->where('id', $row->id)->update(['service_group_id' => $map[$key], 'zone' => null]);
                }
            }
        }

        // Fișele de vizitare fără grupă o primesc de la membri
        foreach (DB::table('visitees')->whereNull('service_group_id')->pluck('id') as $vid) {
            $sg = DB::table('visitee_members')->join('publishers', 'publishers.id', '=', 'visitee_members.publisher_id')
                ->where('visitee_id', $vid)->whereNotNull('publishers.service_group_id')->value('publishers.service_group_id');
            if ($sg) {
                DB::table('visitees')->where('id', $vid)->update(['service_group_id' => $sg]);
            }
        }

        // Echipele primesc grupa membrilor
        foreach (DB::table('visit_groups')->pluck('id') as $gid) {
            $sg = DB::table('visit_group_members')->join('publishers', 'publishers.id', '=', 'visit_group_members.publisher_id')
                ->where('visit_group_id', $gid)->whereNotNull('publishers.service_group_id')->value('publishers.service_group_id');
            if ($sg) {
                DB::table('visit_groups')->where('id', $gid)->update(['service_group_id' => $sg]);
            }
        }
    }

    public function down(): void
    {
        foreach (['publishers', 'visitees', 'visit_groups'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->dropConstrainedForeignId('service_group_id');
            });
        }
        Schema::dropIfExists('service_groups');
    }
};

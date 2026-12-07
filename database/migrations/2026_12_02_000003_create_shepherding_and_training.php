<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Responsabilitate în congregație: batran | slujitor (gol = vestitor)
        Schema::table('publishers', function (Blueprint $table) {
            $table->string('privilege')->nullable()->after('gender');
        });

        // Vizite de păstorire – DOAR date organizatorice, fără conținutul discuției
        Schema::create('shepherding_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publisher_id')->constrained()->cascadeOnDelete();          // cine e vizitat
            $table->boolean('with_family')->default(false);                                // vizită la familie
            $table->foreignId('elder_id')->constrained('publishers')->cascadeOnDelete();   // bătrânul care conduce
            $table->foreignId('companion_id')->nullable()->constrained('publishers')->nullOnDelete();
            $table->dateTime('scheduled_at')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->default(45);
            $table->boolean('companion_prepares_idea')->default(false);   // SA pregătește o idee biblică / experiență
            $table->boolean('companion_closes_prayer')->default(false);   // SA încheie cu rugăciune
            $table->string('status')->default('planificata');            // planificata | efectuata | anulata
            $table->dateTime('held_at')->nullable();
            $table->boolean('follow_up_needed')->default(false);
            $table->date('follow_up_on')->nullable();
            $table->boolean('debrief_done')->default(false);              // discuția bătrân–SA după vizită
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['publisher_id', 'status']);
        });

        // Instruirea fraților tineri
        Schema::create('training_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publisher_id')->constrained()->cascadeOnDelete();           // fratele instruit
            $table->foreignId('mentor_id')->nullable()->constrained('publishers')->nullOnDelete();
            $table->date('started_on');
            $table->json('areas')->nullable();      // domeniile urmărite (config/vizite.php → training_areas)
            $table->text('goals')->nullable();      // obiective, formulate pozitiv
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('training_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_plan_id')->constrained()->cascadeOnDelete();
            $table->date('done_on');
            $table->string('area');
            $table->string('description');
            $table->text('feedback')->nullable();   // apreciere + sugestii
            $table->string('source')->default('manual'); // manual | pastorire | vizita | nevoie
            $table->unsignedBigInteger('source_id')->nullable();
            $table->timestamps();
            $table->unique(['training_plan_id', 'source', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_activities');
        Schema::dropIfExists('training_plans');
        Schema::dropIfExists('shepherding_visits');
        Schema::table('publishers', fn (Blueprint $table) => $table->dropColumn('privilege'));
    }
};

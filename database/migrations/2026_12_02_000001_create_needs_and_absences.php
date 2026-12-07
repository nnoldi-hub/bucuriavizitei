<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nevoi apărute la vizite (transport, cumpărături, ajutor…) – urmărite până se rezolvă
        Schema::create('needs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('visit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_group_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');                       // transport | cumparaturi | treburi | medical | altul
            $table->text('description')->nullable();
            $table->foreignId('assigned_publisher_id')->nullable()->constrained('publishers')->nullOnDelete();
            $table->date('due_on')->nullable();
            $table->string('status')->default('deschisa'); // deschisa | in_lucru | rezolvata | anulata
            $table->dateTime('resolved_at')->nullable();
            $table->text('resolution')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'service_group_id']);
        });

        // Perioade în care un vestitor nu poate face vizite (plecat, bolnav…)
        Schema::create('absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publisher_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->index(['publisher_id', 'starts_on', 'ends_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absences');
        Schema::dropIfExists('needs');
    }
};

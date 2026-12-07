<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Familii (soți, copii care locuiesc împreună; o persoană singură e tot o „familie”)
        Schema::create('households', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('service_group_id')->nullable()->constrained()->nullOnDelete();
            $table->string('address')->nullable();
            $table->foreignId('elder_id')->nullable()->constrained('publishers')->nullOnDelete(); // bătrânul care se îngrijește în primul rând
            $table->timestamps();
        });

        Schema::table('publishers', function (Blueprint $table) {
            $table->foreignId('household_id')->nullable()->after('service_group_id')->constrained()->nullOnDelete();
        });

        // Contacte scurte de păstorire (la întrunire, în predicare, la telefon) – doar data și felul
        Schema::create('shepherding_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->foreignId('elder_id')->nullable()->constrained('publishers')->nullOnDelete();
            $table->date('contacted_on');
            $table->string('kind'); // intrunire | predicare | telefon | vizita | altul
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['household_id', 'contacted_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shepherding_contacts');
        Schema::table('publishers', fn (Blueprint $table) => $table->dropConstrainedForeignId('household_id'));
        Schema::dropIfExists('households');
    }
};

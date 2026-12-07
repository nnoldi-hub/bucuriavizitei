<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Grupe de serviciu apropiate geografic (se ajută întâi între ele)
        Schema::create('service_group_neighbors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('neighbor_id')->constrained('service_groups')->cascadeOnDelete();
            $table->unique(['service_group_id', 'neighbor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_group_neighbors');
    }
};

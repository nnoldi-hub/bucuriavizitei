<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Vestitorii congregației
        Schema::create('publishers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // cont (etapa următoare)
            $table->string('first_name');
            $table->string('last_name');
            $table->char('gender', 1);                       // M = frate, F = soră
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('zone')->nullable();
            $table->string('family')->nullable();             // cheie familie (ex. "Popescu-Str.Florilor")
            $table->foreignId('spouse_id')->nullable()->constrained('publishers')->nullOnDelete();
            $table->boolean('has_car')->default(false);
            $table->boolean('can_visit')->default(true);      // poate face vizite
            $table->boolean('is_elderly')->default(false);    // vârstnic, primește vizite
            $table->boolean('active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['last_name', 'first_name']);
        });

        // Cei vizitați: un frate, o soră sau o familie
        Schema::create('visitees', function (Blueprint $table) {
            $table->id();
            $table->string('type');                           // frate | sora | familie
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('zone')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('preferred_time')->default('oricand');
            $table->unsignedSmallInteger('visit_frequency_days')->default(30);
            $table->text('objectives')->nullable();           // obiective permanente
            $table->boolean('active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('visitee_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('publisher_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['visitee_id', 'publisher_id']);
        });

        // Vestitori care NU trebuie trimiși la un anumit vizitat (rude etc.)
        Schema::create('visitee_exclusions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('publisher_id')->constrained()->cascadeOnDelete();
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->unique(['visitee_id', 'publisher_id']);
        });

        // Grupe de vizitare (cuplu, doi frați, două surori…)
        Schema::create('visit_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('type')->nullable();               // calculat automat din membri
            $table->string('zone')->nullable();
            $table->unsignedTinyInteger('max_visits_per_campaign')->default(2);
            $table->json('available_days')->nullable();
            $table->string('preferred_time')->default('oricand');
            $table->boolean('active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('visit_group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('publisher_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['visit_group_id', 'publisher_id']);
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status')->default('ciorna');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('visitee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('visit_group_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('scheduled_at')->nullable();
            $table->string('status')->default('programata');
            $table->text('objectives')->nullable();           // obiectivele acestei vizite
            $table->boolean('objective_met')->nullable();
            $table->boolean('needs_help')->default(false);
            $table->boolean('needs_transport')->default(false);
            $table->text('report')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('notified_at')->nullable();
            $table->timestamps();

            $table->index(['visitee_id', 'status']);
            $table->unique(['campaign_id', 'visitee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('visit_group_members');
        Schema::dropIfExists('visit_groups');
        Schema::dropIfExists('visitee_exclusions');
        Schema::dropIfExists('visitee_members');
        Schema::dropIfExists('visitees');
        Schema::dropIfExists('publishers');
    }
};

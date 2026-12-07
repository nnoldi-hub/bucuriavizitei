<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publishers', function (Blueprint $table) {
            $table->date('birth_date')->nullable()->after('gender');
            // auto = după vârstă (peste 70 ani) | da = primește vizite oricum | nu = nu primește
            $table->string('visits_mode')->default('auto')->after('is_elderly');
        });

        // De acum, doar cine s-a oferit face vizite
        Schema::table('publishers', function (Blueprint $table) {
            $table->boolean('can_visit')->default(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('publishers', function (Blueprint $table) {
            $table->dropColumn(['birth_date', 'visits_mode']);
        });
    }
};

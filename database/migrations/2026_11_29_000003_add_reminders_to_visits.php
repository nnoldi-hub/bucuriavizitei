<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->dateTime('reminded_at')->nullable()->after('notified_at');
            $table->dateTime('whatsapp_sent_at')->nullable()->after('reminded_at');
            $table->string('unable_reason')->nullable()->after('report'); // motivul „nu putem ajunge”
        });
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->dropColumn(['reminded_at', 'whatsapp_sent_at', 'unable_reason']);
        });
    }
};

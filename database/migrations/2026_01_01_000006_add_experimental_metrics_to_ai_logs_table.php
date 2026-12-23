<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_extraction_logs', function (Blueprint $table) {
            $table->json('fieldMetrics')->nullable()->after('humanVerifiedData');
            $table->decimal('characterErrorRate', 5, 4)->nullable()->after('fieldMatchAccuracy');
        });
    }

    public function down(): void
    {
        Schema::table('ai_extraction_logs', function (Blueprint $table) {
            $table->dropColumn(['fieldMetrics', 'characterErrorRate']);
        });
    }
};

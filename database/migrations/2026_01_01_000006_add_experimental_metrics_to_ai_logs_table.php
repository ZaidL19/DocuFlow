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
            $table->decimal('wordErrorRate', 8, 4)->nullable()->after('characterErrorRate');
            $table->decimal('precision', 8, 4)->nullable()->after('wordErrorRate');
            $table->decimal('recall', 8, 4)->nullable()->after('precision');
            $table->decimal('f1', 8, 4)->nullable()->after('recall');
            $table->json('baselineData')->nullable()->after('rawAiResponse');
            $table->json('baselineFieldMetrics')->nullable()->after('baselineData');
            $table->integer('baselineTimeMs')->nullable()->after('baselineFieldMetrics');
            $table->json('groundTruthData')->nullable()->after('humanVerifiedData');
            $table->string('groundTruthSource', 40)->nullable()->after('groundTruthData');
        });
    }

    public function down(): void
    {
        Schema::table('ai_extraction_logs', function (Blueprint $table) {
            $table->dropColumn([
                'fieldMetrics',
                'characterErrorRate',
                'wordErrorRate',
                'precision',
                'recall',
                'f1',
                'baselineData',
                'baselineFieldMetrics',
                'baselineTimeMs',
                'groundTruthData',
                'groundTruthSource',
            ]);
        });
    }
};

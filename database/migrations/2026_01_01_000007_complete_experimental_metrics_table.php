<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_extraction_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('ai_extraction_logs', 'fieldMetrics')) {
                $table->json('fieldMetrics')->nullable();
            }
            if (! Schema::hasColumn('ai_extraction_logs', 'characterErrorRate')) {
                $table->decimal('characterErrorRate', 5, 4)->nullable();
            }
            if (! Schema::hasColumn('ai_extraction_logs', 'wordErrorRate')) {
                $table->decimal('wordErrorRate', 8, 4)->nullable();
            }
            if (! Schema::hasColumn('ai_extraction_logs', 'precision')) {
                $table->decimal('precision', 8, 4)->nullable();
            }
            if (! Schema::hasColumn('ai_extraction_logs', 'recall')) {
                $table->decimal('recall', 8, 4)->nullable();
            }
            if (! Schema::hasColumn('ai_extraction_logs', 'f1')) {
                $table->decimal('f1', 8, 4)->nullable();
            }
            if (! Schema::hasColumn('ai_extraction_logs', 'baselineData')) {
                $table->json('baselineData')->nullable();
            }
            if (! Schema::hasColumn('ai_extraction_logs', 'baselineFieldMetrics')) {
                $table->json('baselineFieldMetrics')->nullable();
            }
            if (! Schema::hasColumn('ai_extraction_logs', 'baselineTimeMs')) {
                $table->integer('baselineTimeMs')->nullable();
            }
            if (! Schema::hasColumn('ai_extraction_logs', 'groundTruthData')) {
                $table->json('groundTruthData')->nullable();
            }
            if (! Schema::hasColumn('ai_extraction_logs', 'groundTruthSource')) {
                $table->string('groundTruthSource', 40)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('ai_extraction_logs', function (Blueprint $table) {
            $columns = [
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
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('ai_extraction_logs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->json('embedding')->nullable()->after('extractedText');
            $table->string('embeddingModel', 80)->nullable()->after('embedding');
            $table->timestamp('embeddingUpdatedAt')->nullable()->after('embeddingModel');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn(['embedding', 'embeddingModel', 'embeddingUpdatedAt']);
        });
    }
};

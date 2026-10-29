<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_masters', function (Blueprint $table): void {
            $table->foreignId('recommendation_request_id')
                ->nullable()
                ->unique()
                ->constrained('recommendation_requests')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('data_masters', function (Blueprint $table): void {
            $table->dropForeign(['recommendation_request_id']);
            $table->dropUnique('data_masters_recommendation_request_id_unique');
            $table->dropColumn('recommendation_request_id');
        });
    }
};

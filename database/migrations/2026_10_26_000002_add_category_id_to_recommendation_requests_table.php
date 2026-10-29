<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recommendation_requests', function (Blueprint $table): void {
            $table->foreignId('category_id')->nullable()->after('table_name')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('recommendation_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('category_id');
        });
    }
};

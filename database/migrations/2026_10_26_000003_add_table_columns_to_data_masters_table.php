<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_masters', function (Blueprint $table): void {
            $table->json('table_columns')->nullable()->after('column_format');
        });
    }

    public function down(): void
    {
        Schema::table('data_masters', function (Blueprint $table): void {
            $table->dropColumn('table_columns');
        });
    }
};

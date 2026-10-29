<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recommendation_requests', function (Blueprint $table): void {
            $table->text('requested_columns')->nullable()->after('table_name');
            $table->string('requested_schedule')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('recommendation_requests')
            ->whereNull('requested_schedule')
            ->update(['requested_schedule' => 'Belum ditentukan']);

        Schema::table('recommendation_requests', function (Blueprint $table): void {
            $table->string('requested_schedule')->nullable(false)->change();
            $table->dropColumn('requested_columns');
        });
    }
};

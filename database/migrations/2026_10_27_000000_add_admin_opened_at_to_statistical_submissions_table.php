<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('statistical_submissions', function (Blueprint $table): void {
            $table->timestamp('admin_opened_at')->nullable()->after('submitted_at');
        });
    }

    public function down(): void
    {
        Schema::table('statistical_submissions', function (Blueprint $table): void {
            $table->dropColumn('admin_opened_at');
        });
    }
};

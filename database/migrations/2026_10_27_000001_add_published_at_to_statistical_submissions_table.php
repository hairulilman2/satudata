<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('statistical_submissions', function (Blueprint $table): void {
            $table->timestamp('published_at')->nullable()->after('reviewed_at');
        });

        DB::table('statistical_submissions')
            ->where('status', 'approved')
            ->update(['published_at' => DB::raw('COALESCE(reviewed_at, submitted_at)')]);
    }

    public function down(): void
    {
        Schema::table('statistical_submissions', function (Blueprint $table): void {
            $table->dropColumn('published_at');
        });
    }
};

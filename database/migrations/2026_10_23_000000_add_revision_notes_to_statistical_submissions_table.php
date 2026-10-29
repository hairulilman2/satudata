<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('statistical_submissions', function (Blueprint $table): void {
            $table->json('revision_notes')->nullable()->after('review_note');
        });
    }

    public function down(): void
    {
        Schema::table('statistical_submissions', function (Blueprint $table): void {
            $table->dropColumn('revision_notes');
        });
    }
};

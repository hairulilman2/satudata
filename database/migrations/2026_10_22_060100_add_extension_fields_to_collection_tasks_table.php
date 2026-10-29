<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collection_tasks', function (Blueprint $table): void {
            $table->unsignedSmallInteger('extension_hours')->nullable()->after('deadline_at');
            $table->timestamp('extension_granted_at')->nullable()->after('extension_hours');
            $table->text('extension_note')->nullable()->after('extension_granted_at');
        });
    }

    public function down(): void
    {
        Schema::table('collection_tasks', function (Blueprint $table): void {
            $table->dropColumn([
                'extension_hours',
                'extension_granted_at',
                'extension_note',
            ]);
        });
    }
};

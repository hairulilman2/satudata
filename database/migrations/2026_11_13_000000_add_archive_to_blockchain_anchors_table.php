<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blockchain_anchors', function (Blueprint $table): void {
            $table->string('archive_status', 20)->nullable()->after('anchored_at');
            $table->unsignedSmallInteger('archive_parts')->nullable()->after('archive_status');
            $table->unsignedInteger('archive_bytes')->nullable()->after('archive_parts');
            $table->unsignedBigInteger('archive_from_block')->nullable()->after('archive_bytes');
            $table->unsignedBigInteger('archive_to_block')->nullable()->after('archive_from_block');
            $table->text('archive_error')->nullable()->after('archive_to_block');
        });
    }

    public function down(): void
    {
        Schema::table('blockchain_anchors', function (Blueprint $table): void {
            $table->dropColumn([
                'archive_status',
                'archive_parts',
                'archive_bytes',
                'archive_from_block',
                'archive_to_block',
                'archive_error',
            ]);
        });
    }
};

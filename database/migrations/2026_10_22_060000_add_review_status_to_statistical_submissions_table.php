<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('statistical_submissions', function (Blueprint $table): void {
            $table->string('status')->default('pending')->after('submitted_by');
            $table->unsignedInteger('revision_count')->default(0)->after('status');
            $table->text('review_note')->nullable()->after('revision_count');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()->after('review_note');
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            $table->boolean('is_late')->default(false)->after('reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('statistical_submissions', function (Blueprint $table): void {
            $table->dropForeign(['reviewed_by']);
            $table->dropColumn([
                'status',
                'revision_count',
                'review_note',
                'reviewed_by',
                'reviewed_at',
                'is_late',
            ]);
        });
    }
};

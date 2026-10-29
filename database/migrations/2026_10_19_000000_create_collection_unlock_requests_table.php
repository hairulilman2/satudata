<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collection_tasks', function (Blueprint $table): void {
            $table->timestamp('deadline_at')->nullable()->after('issued_at');
        });

        Schema::create('collection_unlock_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('collection_task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason');
            $table->string('letter_number', 100);
            $table->string('status')->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedSmallInteger('extension_hours')->nullable();
            $table->timestamp('granted_until')->nullable();
            $table->timestamps();

            $table->index(['collection_task_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_unlock_requests');

        Schema::table('collection_tasks', function (Blueprint $table): void {
            $table->dropColumn('deadline_at');
        });
    }
};

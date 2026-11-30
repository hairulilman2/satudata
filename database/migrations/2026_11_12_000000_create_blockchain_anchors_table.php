<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blockchain_anchors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('statistical_submission_id')->constrained()->cascadeOnDelete();
            $table->string('action', 20);
            $table->char('data_hash', 64);
            $table->string('status', 20)->default('pending');
            $table->string('tx_hash', 80)->nullable();
            $table->unsignedBigInteger('block_number')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('anchored_at')->nullable();
            $table->timestamps();

            $table->index(['statistical_submission_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blockchain_anchors');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::whenTableDoesntHaveColumn('organizations', 'organization_category', function (Blueprint $table): void {
            $table->string('organization_category', 100)->nullable();
        });

        Schema::whenTableDoesntHaveColumn('organizations', 'organization_type', function (Blueprint $table): void {
            $table->string('organization_type', 100)->nullable();
        });

        Schema::whenTableDoesntHaveColumn('organizations', 'head_name', function (Blueprint $table): void {
            $table->string('head_name')->nullable();
        });

        Schema::whenTableDoesntHaveColumn('organizations', 'address', function (Blueprint $table): void {
            $table->text('address')->nullable();
        });

        Schema::whenTableDoesntHaveColumn('organizations', 'website', function (Blueprint $table): void {
            $table->string('website')->nullable();
        });

        Schema::whenTableDoesntHaveColumn('organizations', 'organization_email', function (Blueprint $table): void {
            $table->string('organization_email')->nullable();
        });

        Schema::whenTableDoesntHaveColumn('organizations', 'phone', function (Blueprint $table): void {
            $table->string('phone', 50)->nullable();
        });
    }

    public function down(): void
    {
        // Keep website because it may predate this migration on existing installations.
        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropColumn([
                'organization_category',
                'organization_type',
                'head_name',
                'address',
                'organization_email',
                'phone',
            ]);
        });
    }
};

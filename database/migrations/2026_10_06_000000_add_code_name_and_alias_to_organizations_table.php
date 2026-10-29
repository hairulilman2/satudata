<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::whenTableDoesntHaveColumn('organizations', 'code', function (Blueprint $table): void {
            $table->string('code', 20)->nullable();
        });

        Schema::whenTableDoesntHaveColumn('organizations', 'name', function (Blueprint $table): void {
            $table->string('name')->nullable();
        });

        Schema::whenTableDoesntHaveColumn('organizations', 'alias', function (Blueprint $table): void {
            $table->string('alias', 100)->nullable();
        });

        Schema::whenTableDoesntHaveIndex('organizations', ['code'], function (Blueprint $table): void {
            $table->unique('code');
        }, 'unique');
    }

    public function down(): void
    {
        if (Schema::hasIndex('organizations', ['code'], 'unique')) {
            Schema::table('organizations', function (Blueprint $table): void {
                $table->dropUnique(['code']);
            });
        }

        foreach (['code', 'alias'] as $column) {
            Schema::whenTableHasColumn('organizations', $column, function (Blueprint $table) use ($column): void {
                $table->dropColumn($column);
            });
        }
    }
};
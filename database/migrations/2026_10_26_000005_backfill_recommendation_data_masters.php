<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('recommendation_requests')
            ->where('status', 'approved')
            ->whereNotNull('table_name')
            ->orderBy('id')
            ->chunkById(100, function ($recommendations): void {
                foreach ($recommendations as $recommendation) {
                    $sameNameRecommendations = DB::table('recommendation_requests')
                        ->where('status', 'approved')
                        ->where('organization_id', $recommendation->organization_id)
                        ->where('table_name', $recommendation->table_name)
                        ->count();
                    $matchingDataMasters = DB::table('data_masters')
                        ->where('organization_id', $recommendation->organization_id)
                        ->where('name', $recommendation->table_name)
                        ->count();

                    if ($sameNameRecommendations !== 1 || $matchingDataMasters !== 1) {
                        continue;
                    }

                    $dataMaster = DB::table('data_masters')
                        ->where('organization_id', $recommendation->organization_id)
                        ->where('name', $recommendation->table_name)
                        ->whereNull('recommendation_request_id')
                        ->first();

                    if ($dataMaster === null) {
                        continue;
                    }

                    $columns = $recommendation->requested_columns === null
                        ? null
                        : array_values(array_filter(array_map(
                            'trim',
                            explode(',', $recommendation->requested_columns),
                        ), fn (string $column): bool => $column !== ''));

                    DB::table('data_masters')
                        ->where('id', $dataMaster->id)
                        ->update([
                            'recommendation_request_id' => $recommendation->id,
                            'table_columns' => $columns === null ? null : json_encode($columns),
                        ]);
                }
            });
    }

    public function down(): void
    {
        // The association is removed when the preceding schema migration is rolled back.
    }
};

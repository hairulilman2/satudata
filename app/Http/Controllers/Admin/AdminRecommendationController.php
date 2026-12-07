<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataMaster;
use App\Models\RecommendationRequest;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminRecommendationController extends Controller
{
    public function index(): View
    {
        return view('admin.recommendations', [
            'activePage' => 'rekomendasi',
            'recommendations' => RecommendationRequest::query()
                ->with([
                    'organization:id,name',
                    'category:id,name',
                    'requester:id,name',
                    'reviewer:id,name',
                ])
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->orderByDesc('created_at')
                ->paginate(10),
        ]);
    }

    public function review(Request $request, RecommendationRequest $recommendationRequest): RedirectResponse
    {
        $decision = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected', 'revision'])],
        ])['decision'];

        $decision = DB::transaction(function () use ($request, $recommendationRequest, $decision): string {
            $lockedRequest = RecommendationRequest::query()
                ->lockForUpdate()
                ->findOrFail($recommendationRequest->id);

            abort_unless($lockedRequest->status === 'pending', 409, 'Permintaan ini sudah ditinjau.');

            $validated = $request->validate([
                'table_code' => [
                    'exclude_unless:decision,approved',
                    'required',
                    'string',
                    'max:50',
                    Rule::unique('data_masters', 'code'),
                ],
                'metadata_required' => ['exclude_unless:decision,approved', 'nullable', 'boolean'],
                'review_note' => ['required_if:decision,rejected,revision', 'nullable', 'string', 'max:2000'],
            ]);

            if ($decision === 'approved') {
                $dataMaster = DataMaster::query()->create([
                    'code' => $validated['table_code'],
                    'name' => $lockedRequest->table_name,
                    'category_id' => $lockedRequest->category_id,
                    'default_region' => $lockedRequest->region,
                    'organization_id' => $lockedRequest->organization_id,
                    'recommendation_request_id' => $lockedRequest->id,
                    'type' => 'indicator_table',
                    'access_level' => 'excluded',
                    'required_metadata' => ($validated['metadata_required'] ?? false)
                        ? DataMaster::METADATA_KEYS
                        : [],
                    'column_format' => match (mb_strtolower($lockedRequest->requested_schedule ?? '')) {
                        'bulanan' => 'month',
                        'triwulanan' => 'quarter',
                        'semesteran' => 'semester',
                        default => 'year',
                    },
                    'table_columns' => $lockedRequest->requested_columns === null
                        ? null
                        : array_map('trim', explode(',', $lockedRequest->requested_columns)),
                ]);

                $dataMaster->assignedOrganizations()->sync([$lockedRequest->organization_id]);
            }

            $lockedRequest->update([
                'status' => $decision,
                'review_note' => $validated['review_note'] ?? null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            ActivityLogger::record(
                $request->user(),
                match ($decision) {
                    'approved' => 'Menyetujui Rekomendasi',
                    'revision' => 'Meminta Koreksi Rekomendasi',
                    default => 'Menolak Rekomendasi',
                },
                "Permintaan rekomendasi #{$lockedRequest->id} untuk {$lockedRequest->table_name} "
                    .match ($decision) {
                        'approved' => 'disetujui.',
                        'revision' => 'dikembalikan untuk koreksi.',
                        default => 'ditolak.',
                    },
                $lockedRequest->organization_id,
            );

            return $decision;
        });

        return to_route('admin.recommendations.index')
            ->with('status', match ($decision) {
                'approved' => 'Rekomendasi disetujui dan ditambahkan ke Daftar Data Induk.',
                'revision' => 'Rekomendasi dikembalikan kepada OPD untuk dikoreksi.',
                default => 'Rekomendasi ditolak.',
            });
    }
}

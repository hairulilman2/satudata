<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\StatisticalSubmission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrganisasiController extends Controller
{
    public function index(Request $request): View
    {
        $organisasi = Organization::query()
            ->with($this->profilePhotoUsers())
            ->whereNotNull('description')
            ->where('description', '!=', '')
            ->orderBy('name')
            ->get([
                'id',
                'code',
                'name',
                'alias',
                'description',
                'organization_category',
                'organization_type',
            ]);

        $totalOrganisasi = $organisasi->count();
        $organizationCategories = $organisasi->pluck('organization_category')
            ->filter()
            ->unique()
            ->sort()
            ->values();
        $organizationTypes = $organisasi->pluck('organization_type')
            ->filter()
            ->unique()
            ->sort()
            ->values();
        $publishedDatasetCounts = DB::table('statistical_submissions')
            ->join('collection_tasks', 'collection_tasks.id', '=', 'statistical_submissions.collection_task_id')
            ->join('collection_periods', 'collection_periods.id', '=', 'collection_tasks.collection_period_id')
            ->join('data_masters', 'data_masters.id', '=', 'collection_periods.data_master_id')
            ->where('statistical_submissions.status', StatisticalSubmission::STATUS_APPROVED)
            ->whereNotNull('statistical_submissions.published_at')
            ->whereNotNull('statistical_submissions.table_data')
            ->where('data_masters.type', 'indicator_table')
            ->where('data_masters.access_level', 'public')
            ->select('data_masters.organization_id')
            ->selectRaw('COUNT(DISTINCT data_masters.id) as datasets_count')
            ->groupBy('data_masters.organization_id')
            ->pluck('datasets_count', 'organization_id');
        $selectedOrganization = null;
        $organizationSummary = null;

        if ($request->query->has('organization')) {
            $validated = $request->validate([
                'organization' => ['required', 'integer', 'exists:organizations,id'],
            ]);
            $selectedOrganization = Organization::query()
                ->with($this->profilePhotoUsers())
                ->findOrFail($validated['organization']);
            $organizationSummary = $this->organizationSummary($selectedOrganization);
        }

        return view('landing.organisasi', compact(
            'organisasi',
            'totalOrganisasi',
            'organizationCategories',
            'organizationTypes',
            'publishedDatasetCounts',
            'selectedOrganization',
            'organizationSummary',
        ));
    }

    /**
     * @return array<string, \Closure(Relation): void>
     */
    private function profilePhotoUsers(): array
    {
        return [
            'users' => fn ($query) => $query
                ->select(['id', 'organization_id', 'profile_photo_path'])
                ->whereNotNull('profile_photo_path'),
        ];
    }

    private function organizationSummary(Organization $organization): array
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, StatisticalSubmission> $approvedSubmissions */
        $approvedSubmissions = StatisticalSubmission::query()
            ->select(['id', 'collection_task_id', 'reviewed_at', 'submitted_at'])
            ->where('status', StatisticalSubmission::STATUS_APPROVED)
            ->whereNotNull('published_at')
            ->whereNotNull('table_data')
            ->whereHas('collectionTask.collectionPeriod.dataMaster', fn (Builder $query) => $query
                ->where('organization_id', $organization->getKey())
                ->where('type', 'indicator_table')
                ->where('access_level', 'public'))
            ->with('collectionTask.collectionPeriod.dataMaster.category')
            ->orderByRaw('COALESCE(reviewed_at, submitted_at) DESC')
            ->orderByDesc('id')
            ->get();

        $publishedDatasets = $approvedSubmissions
            ->unique(fn (StatisticalSubmission $submission): int => $submission
                ->collectionTask->collectionPeriod->data_master_id)
            ->values();
        $firstReleases = $approvedSubmissions
            ->groupBy(fn (StatisticalSubmission $submission): int => $submission
                ->collectionTask->collectionPeriod->data_master_id)
            ->map(fn (Collection $submissions): StatisticalSubmission => $submissions
                ->sortBy(fn (StatisticalSubmission $submission): int => ($submission->reviewed_at ?? $submission->submitted_at)->getTimestamp())
                ->first());
        $firstRelease = $firstReleases
            ->sortBy(fn (StatisticalSubmission $submission): int => ($submission->reviewed_at ?? $submission->submitted_at)->getTimestamp())
            ->first();
        $publishedDatasetsByYear = $firstReleases
            ->countBy(fn (StatisticalSubmission $submission): string => ($submission->reviewed_at ?? $submission->submitted_at)
                ->copy()
                ->timezone('Asia/Makassar')
                ->format('Y'))
            ->sortKeys()
            ->take(-5);
        $websiteScheme = parse_url((string) $organization->website, PHP_URL_SCHEME);

        return [
            'websiteUrl' => in_array(strtolower((string) $websiteScheme), ['http', 'https'], true)
                ? $organization->website
                : null,
            'totalDatasetCount' => $publishedDatasets->count(),
            'publishedDatasetCount' => $publishedDatasets->count(),
            'firstReleaseAt' => $firstRelease?->reviewed_at ?? $firstRelease?->submitted_at,
            'publishedDatasets' => $publishedDatasets->take(5),
            'publishedDatasetsByYear' => $publishedDatasetsByYear,
            'yearChartMax' => max(1, (int) $publishedDatasetsByYear->max()),
        ];
    }
}

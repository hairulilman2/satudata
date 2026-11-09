<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Organization;
use App\Models\Visitor;
use App\Services\DatasetCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DatasetController extends Controller
{
    public function index(Request $request, DatasetCatalog $catalog): View
    {
        $organization = null;
        $organizationId = null;

        if ($request->query->has('organization')) {
            $validated = $request->validate([
                'organization' => ['required', 'integer', 'exists:organizations,id'],
            ]);
            $organization = Organization::query()->findOrFail($validated['organization']);
            $organizationId = $organization->getKey();
        }

        $publishedIndicators = $catalog->indicators(
            $request->user(),
            organizationId: $organizationId,
            includePublishedRestrictedAccess: true,
        );
        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

        return view('landing.dataset', compact('organization', 'publishedIndicators', 'categories'));
    }

    public function show(Request $request, int $dataMasterId, DatasetCatalog $catalog): View
    {
        $indicator = $catalog->indicators(
            $request->user(),
            dataMasterId: $dataMasterId,
            includePublishedRestrictedAccess: true,
        )->first();
        abort_if($indicator === null, 404);

        if ($indicator['access_level'] === 'public') {
            Visitor::query()->create();
        }

        return view('landing.dataset-detail', compact('indicator'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Organization;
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

        $publicIndicators = $catalog->indicators($request->user(), organizationId: $organizationId);

        return view('landing.dataset', compact('organization', 'publicIndicators'));
    }

    public function show(Request $request, int $dataMasterId, DatasetCatalog $catalog): View
    {
        $indicator = $catalog->indicators($request->user(), dataMasterId: $dataMasterId)->first();
        abort_if($indicator === null, 404);

        return view('landing.dataset-detail', compact('indicator'));
    }
}

<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\CollectionTask;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OperatorCollectionTaskController extends Controller
{
    public function index(Request $request): View
    {
        return view('operator.collection-tasks', [
            'activePage' => 'tugas-pengumpulan',
            'tasks' => CollectionTask::query()
                ->where('organization_id', $request->user()->organization_id)
                ->with(['collectionPeriod.dataMaster', 'organization', 'submission'])
                ->orderByDesc('issued_at')
                ->paginate(10),
        ]);
    }
}

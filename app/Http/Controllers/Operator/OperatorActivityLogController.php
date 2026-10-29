<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OperatorActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        return view('operator.activity-log', [
            'activePage' => 'log-aktivitas',
            'activityLogs' => ActivityLog::query()
                ->where('actor_role', 'operator')
                ->where('organization_id', $request->user()->organization_id)
                ->with('organization:id,name')
                ->orderByDesc('occurred_at')
                ->paginate(15),
        ]);
    }
}

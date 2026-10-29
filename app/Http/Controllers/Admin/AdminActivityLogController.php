<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\View\View;

class AdminActivityLogController extends Controller
{
    public function index(): View
    {
        return view('admin.activity-log', [
            'title' => 'Log Aktivitas',
            'activePage' => 'log-aktivitas',
            'activityLogs' => ActivityLog::query()
                ->where('actor_role', 'admin')
                ->with('organization:id,name')
                ->orderByDesc('occurred_at')
                ->paginate(15),
        ]);
    }
}

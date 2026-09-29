<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PortalDashboardController extends Controller
{
    public function admin(): View
    {
        return view('admin.dashboard');
    }

    public function operator(): View
    {
        return view('operator.dashboard');
    }
}

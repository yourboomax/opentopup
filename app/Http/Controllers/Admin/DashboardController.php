<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\BuildDashboard;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(BuildDashboard $dashboard): Response
    {
        return Inertia::render('Admin/Dashboard', $dashboard->handle());
    }
}

<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard): Response
    {
        $user = $request->user();

        return match ($user->role) {
            User::ROLE_STAFF => Inertia::render('Dashboard/Staff', $dashboard->staff($user)),
            User::ROLE_CONTROLLER => Inertia::render('Dashboard/Controller', $dashboard->controller()),
            default => Inertia::render('Dashboard/Supervisor', $dashboard->supervisor($user)),
        };
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('dashboards.admin', [
            'userCount' => User::count(),
            'adminCount' => User::where('role', 'admin')->count(),
            'managerCount' => User::where('role', 'manager')->count(),
            'staffCount' => User::where('role', 'staf')->count(),
        ]);
    }
}

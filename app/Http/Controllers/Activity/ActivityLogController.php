<?php

namespace App\Http\Controllers\Activity;

use App\Http\Controllers\Controller;
use App\Support\ActivityQuery;
use App\Support\PerPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('activity.viewAny');

        $user = $request->user();

        $query = ActivityQuery::build($request);
        $logs = $query->paginate(PerPage::resolve())->withQueryString();

        return view('activity.index', [
            'logs' => $logs,
            'filters' => ActivityQuery::filters($request, $user),
            'users' => $user->role === 'admin' ? ActivityQuery::users() : [],
            // Ringkasan kartu statistik mengikuti baris yang sedang tampil.
            'ringkasan' => [
                'aktivitas' => $logs->total(),
                'pengguna' => (clone $query)->reorder()->distinct()->count('user_id'),
            ],
        ]);
    }
}

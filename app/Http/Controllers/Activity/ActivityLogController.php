<?php

namespace App\Http\Controllers\Activity;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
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

        return view('activity.index', [
            'logs' => ActivityQuery::build($request)->paginate(PerPage::resolve())->withQueryString(),
            'filters' => ActivityQuery::filters($request, $user),
            'users' => $user->role === 'admin' ? ActivityQuery::users() : [],
        ]);
    }

    public function show(ActivityLog $activityLog): View
    {
        Gate::authorize('activity.view', $activityLog);

        return view('activity.show', [
            'log' => $activityLog->load('user'),
        ]);
    }
}

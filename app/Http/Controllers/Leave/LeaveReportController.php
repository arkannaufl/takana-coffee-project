<?php

namespace App\Http\Controllers\Leave;

use App\Http\Controllers\Controller;
use App\Support\LeaveReportQuery;
use App\Support\PerPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LeaveReportController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('attendance.report');

        return view('leaves.report', [
            'rows' => LeaveReportQuery::build($request)->paginate(PerPage::resolve())->withQueryString(),
        ]);
    }
}

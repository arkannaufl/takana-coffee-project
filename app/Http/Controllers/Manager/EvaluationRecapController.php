<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use App\Support\EvaluationQuery;
use App\Support\PerPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EvaluationRecapController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('evaluation.report');

        $rows = EvaluationQuery::recap($request)
            ->paginate(PerPage::resolve())->withQueryString();

        $collection = $rows->getCollection();

        return view('evaluations.recap', [
            'rows' => $rows,
            'columns' => EvaluationQuery::columns(),
            'criteria' => EvaluationQuery::criteria(),
            'branches' => Branch::query()->orderBy('name')->get(),
            'subjects' => User::query()->where('role', 'staf')->orderBy('name')->get(),
            'periods' => EvaluationQuery::periods(),
            'filters' => [
                'period' => $request->input('period'),
                'branch_id' => $request->input('branch_id'),
                'user_id' => $request->input('user_id'),
            ],
            'summary' => [
                'count' => $collection->count(),
                'average' => $collection->isEmpty()
                    ? 0.0
                    : round($collection->avg('total_score'), 2),
                'total' => $rows->total(),
            ],
        ]);
    }
}

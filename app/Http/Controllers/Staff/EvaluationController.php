<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\EvaluationRequest;
use App\Models\EmployeeEvaluation;
use App\Support\EvaluationQuery;
use App\Support\PerPage;
use App\Support\Tabel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EvaluationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', EmployeeEvaluation::class);

        $user = $request->user();

        $evaluations = EvaluationQuery::forLeader($user, $request)
            ->with('subject.branch')
            ->paginate(PerPage::resolve())->withQueryString();

        return view('evaluations.index', [
            'evaluations' => $evaluations,
            'periods' => EvaluationQuery::periods(),
            'criteria' => EvaluationQuery::criteria(),
            'filters' => [
                'period' => $request->input('period'),
                'subject_id' => $request->input('subject_id'),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('viewAny', EmployeeEvaluation::class);

        $period = EvaluationQuery::period($request->input('period'));

        return view('evaluations.form', [
            'evaluation' => null,
            'period' => $period,
            'periods' => EvaluationQuery::periods(),
            'criteria' => EvaluationQuery::criteria(),
            'subjects' => EvaluationQuery::subjectsFor($request->user(), $period),
        ]);
    }

    public function store(EvaluationRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $evaluation = DB::transaction(fn (): EmployeeEvaluation => EmployeeEvaluation::updateOrCreate(
            [
                'evaluator_id' => $request->user()->id,
                'subject_id' => $data['subject_id'],
                'period' => $data['period'],
            ],
            [
                'scores' => $data['scores'],
                'total_score' => EmployeeEvaluation::averageFor($data['scores']),
                'note' => $data['note'] ?? null,
            ],
        ));

        return redirect()
            ->route('staff.evaluations.show', $evaluation)
            ->with('status', 'Penilaian tersimpan.');
    }

    public function show(EmployeeEvaluation $evaluation): View
    {
        Gate::authorize('view', $evaluation);

        $evaluation->load(['evaluator', 'subject.branch']);

        return view('evaluations.show', [
            'evaluation' => $evaluation,
            'criteria' => EvaluationQuery::criteria(),
            'skor' => Tabel::dari($evaluation->scores ?? [], 'skor_page'),
        ]);
    }

    public function edit(EmployeeEvaluation $evaluation): View
    {
        Gate::authorize('update', $evaluation);

        return view('evaluations.form', [
            'evaluation' => $evaluation->load('subject.branch'),
            'period' => $evaluation->period,
            'periods' => EvaluationQuery::periods(),
            'criteria' => EvaluationQuery::criteria(),
            'subjects' => EvaluationQuery::subjectsFor(request()->user(), $evaluation->period),
        ]);
    }

    public function update(EvaluationRequest $request, EmployeeEvaluation $evaluation): RedirectResponse
    {
        Gate::authorize('update', $evaluation);

        $data = $request->validated();

        DB::transaction(fn () => $evaluation->update([
            'scores' => $data['scores'],
            'total_score' => EmployeeEvaluation::averageFor($data['scores']),
            'note' => $data['note'] ?? null,
        ]));

        return redirect()
            ->route('staff.evaluations.show', $evaluation)
            ->with('status', 'Penilaian diperbarui.');
    }
}

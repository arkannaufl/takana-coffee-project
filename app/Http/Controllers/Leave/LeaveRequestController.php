<?php

namespace App\Http\Controllers\Leave;

use App\Enums\AttachmentKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\LeaveRequestStoreRequest;
use App\Models\LeaveRequest;
use App\Services\AttachmentService;
use App\Services\LeaveBalanceService;
use App\Support\PerPage;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function index(LeaveBalanceService $balances): View
    {
        Gate::authorize('leave.viewAny');

        $leaveRequests = LeaveRequest::query()
            ->with('attachment')
            ->where('user_id', auth()->id())
            ->latest('start_date')
            ->paginate(PerPage::resolve())->withQueryString();

        return view('leaves.index', [
            'leaveRequests' => $leaveRequests,
            'balance' => $balances->forUser(auth()->user(), now()->year),
        ]);
    }

    public function create(LeaveBalanceService $balances): View
    {
        Gate::authorize('leave.create');

        return view('leaves.form', [
            'balance' => $balances->forUser(auth()->user(), now()->year),
        ]);
    }

    public function store(LeaveRequestStoreRequest $request, AttachmentService $attachments, LeaveBalanceService $balances): RedirectResponse
    {
        $data = $request->validated();
        $startDate = CarbonImmutable::parse($data['start_date']);
        $endDate = CarbonImmutable::parse($data['end_date']);
        $daysCount = $startDate->diffInDays($endDate) + 1;
        $balance = $balances->forUser($request->user(), $startDate->year);

        DB::transaction(function () use ($data, $request, $attachments, $startDate, $endDate, $daysCount, $balance, $balances): void {
            $leaveRequest = LeaveRequest::create([
                'user_id' => $request->user()->id,
                'type' => $data['type'],
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'days_count' => $daysCount,
                'reason' => $data['reason'],
                'status' => 'menunggu',
                'is_beyond_balance' => $balances->isBeyondBalance($balance, $daysCount),
            ]);

            if ($request->hasFile('doctor_letter')) {
                $attachments->store(
                    $request->file('doctor_letter'),
                    $leaveRequest,
                    AttachmentKind::SuratDokter,
                    $request->user(),
                );
            }
        });

        return redirect()->route('leaves.index')->with('status', 'Pengajuan berhasil dibuat.');
    }

    public function cancel(LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('leave.cancel', $leaveRequest);
        $leaveRequest->update(['status' => 'dibatalkan']);

        return redirect()->route('leaves.index')->with('status', 'Pengajuan berhasil dibatalkan.');
    }
}

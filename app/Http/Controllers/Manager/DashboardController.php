<?php

namespace App\Http\Controllers\Manager;

use App\Enums\LeaveStatus;
use App\Enums\PurchaseStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\BranchItemStock;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\LeaveRequest;
use App\Models\PurchaseRequest;
use App\Models\StockMovement;
use App\Support\CashBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        // Manager operasional terikat cabangnya; purchasing/keuangan lintas cabang.
        $branchId = $user->division === 'operasional' ? $user->branch_id : null;

        $lowStock = $this->lowStockCount($branchId);

        $pendingPurchases = PurchaseRequest::query()
            ->where('status', PurchaseStatus::Menunggu)
            ->when($branchId !== null, fn ($query) => $query->where('branch_id', $branchId))
            ->count();

        $attendanceToday = Attendance::query()
            ->whereDate('work_date', today())
            ->when($branchId !== null, fn ($query) => $query->where('branch_id', $branchId))
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status')
            ->all();

        $cashToday = null;
        if (Gate::allows('cash.report')) {
            $sums = CashTransaction::query()
                ->selectRaw('type, SUM(amount) as total')
                ->whereIn('cash_account_id', CashAccount::query()->where('is_active', true)->select('id'))
                ->where('status', 'final')
                ->whereDate('date', now()->toDateString())
                ->groupBy('type')
                ->pluck('total', 'type');

            $balances = CashBalance::summary();

            $cashToday = [
                'masuk' => (float) ($sums['masuk'] ?? 0),
                'keluar' => (float) ($sums['keluar'] ?? 0),
                'saldo' => array_sum(array_map(fn ($row) => (float) $row['saldo'], $balances)),
            ];
        }

        $pendingLeaves = $user->division === 'operasional'
            ? LeaveRequest::query()
                ->where('status', LeaveStatus::Menunggu)
                ->when($branchId !== null, fn ($query) => $query->whereHas('user', fn ($q) => $q->where('branch_id', $branchId)))
                ->count()
            : null;

        // Judul halaman tetap "Dashboard Manager" agar konsisten dengan tes
        // peran; nama divisi ditampilkan sebagai label di header.
        [$divisionLabel, $description] = match ($user->division) {
            'keuangan' => ['Keuangan', 'Pantau arus kas, laba rugi, dan rekap presensi cabang.'],
            'purchasing' => ['Purchasing', 'Pantau pengajuan pembelian, stok menipis, dan penerimaan barang.'],
            default => ['Operasional', 'Pantau presensi, stok cabang, dan cuti yang menunggu persetujuan.'],
        };

        return view('dashboards.manager', [
            'title' => 'Dashboard Manager',
            'divisionLabel' => $divisionLabel,
            'description' => $description,
            'branch' => $branchId === null ? null : Branch::query()->find($branchId),
            'crossBranch' => $branchId === null,
            'lowStock' => $lowStock,
            'pendingPurchases' => $pendingPurchases,
            'attendance' => [
                'hadir' => (int) ($attendanceToday['hadir'] ?? 0),
                'terlambat' => (int) ($attendanceToday['terlambat'] ?? 0),
                'izin' => (int) ($attendanceToday['cuti'] ?? 0) + (int) ($attendanceToday['izin'] ?? 0) + (int) ($attendanceToday['sakit'] ?? 0),
                'alpha' => (int) ($attendanceToday['alpha'] ?? 0),
                'total' => array_sum($attendanceToday),
            ],
            'cashToday' => $cashToday,
            'pendingLeaves' => $pendingLeaves,
        ]);
    }

    /**
     * Jumlah pasangan cabang–barang yang stoknya di bawah batas minimum.
     * Ambang mengikuti halaman stok: min_stock cabang bila ada, kalau tidak
     * memakai min_stock barang.
     */
    private function lowStockCount(?int $branchId): int
    {
        $totals = StockMovement::query()
            ->selectRaw('branch_id, item_id, SUM(qty) as qty')
            ->when($branchId !== null, fn ($query) => $query->where('branch_id', $branchId))
            ->groupBy('branch_id', 'item_id');

        $overrides = BranchItemStock::query()->selectRaw('branch_id, item_id, min_stock');

        return Branch::query()
            ->joinSub($totals, 'totals', fn ($join) => $join->on('totals.branch_id', '=', 'branches.id'))
            ->join('items', 'items.id', '=', 'totals.item_id')
            ->leftJoinSub($overrides, 'overrides', function ($join): void {
                $join->on('overrides.branch_id', '=', 'totals.branch_id')
                    ->on('overrides.item_id', '=', 'totals.item_id');
            })
            ->whereNotNull('items.min_stock')
            ->whereRaw('totals.qty < COALESCE(overrides.min_stock, items.min_stock)')
            ->count();
    }
}

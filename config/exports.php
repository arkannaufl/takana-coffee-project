<?php

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\BranchItemStock;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Models\Item;
use App\Models\PurchaseRequest;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\StockUsageItem;
use App\Models\User;
use App\Support\ActivityQuery;
use App\Support\AttendanceReportQuery;
use App\Support\AuditQuery;
use App\Support\CashFlowQuery;
use App\Support\EvaluationQuery;
use App\Support\LeaveReportQuery;
use App\Support\ProfitLossQuery;
use App\Support\SopQuery;

return [
    'attendances' => [
        'ability' => 'attendance.report',
        'columns' => [
            'Tanggal' => fn (Attendance $a) => $a->work_date->format('Y-m-d'),
            'Nama' => fn (Attendance $a) => $a->user->name,
            'Role' => fn (Attendance $a) => $a->user->roleLabel(),
            'Cabang' => fn (Attendance $a) => $a->branch->name,
            'Shift' => fn (Attendance $a) => $a->shiftSchedule?->shift?->name ?? '-',
            'Check-in' => fn (Attendance $a) => $a->check_in_at?->format('Y-m-d H:i:s') ?? '-',
            'Check-out' => fn (Attendance $a) => $a->check_out_at?->format('Y-m-d H:i:s') ?? '-',
            'Jarak Masuk' => fn (Attendance $a) => $a->check_in_distance_m,
            'Status' => fn (Attendance $a) => ucfirst($a->status),
            'Auto Checkout' => fn (Attendance $a) => $a->is_auto_checkout ? 'Ya' : 'Tidak',
        ],
        'query' => fn () => AttendanceReportQuery::build(request()),
    ],

    // Export rekap gabungan presensi + cuti/izin/sakit
    'leave_report' => [
        'ability' => 'attendance.report',
        'columns' => LeaveReportQuery::columns(),
        'query' => fn () => LeaveReportQuery::build(request()),
    ],

    // Export shift data
    'shifts' => [
        'ability' => 'shift.viewAny',
        'columns' => [
            'Nama' => fn (Shift $s) => $s->name,
            'Jam Mulai' => fn (Shift $s) => substr($s->start_time, 0, 5),
            'Jam Selesai' => fn (Shift $s) => substr($s->end_time, 0, 5),
            'Lewat Tengah Malam' => fn (Shift $s) => $s->crosses_midnight ? 'Ya' : 'Tidak',
        ],
        'query' => fn () => Shift::query()
            ->when(trim((string) request()->input('q', '')) !== '', function ($q): void {
                $q->where('name', 'like', '%'.trim((string) request()->input('q')).'%');
            })
            ->orderBy('name'),
    ],

    // Export schedule data
    'schedules' => [
        'ability' => 'schedule.viewAny',
        'columns' => [
            'Tanggal' => fn (ShiftSchedule $ss) => $ss->work_date->format('Y-m-d'),
            'Nama' => fn (ShiftSchedule $ss) => $ss->user->name,
            'Cabang' => fn (ShiftSchedule $ss) => optional($ss->branch)->name ?? '-',
            'Shift' => fn (ShiftSchedule $ss) => $ss->shift->name,
            'Jam Mulai' => fn (ShiftSchedule $ss) => substr($ss->shift->start_time, 0, 5),
            'Jam Selesai' => fn (ShiftSchedule $ss) => substr($ss->shift->end_time, 0, 5),
        ],
        'query' => fn () => ShiftSchedule::with(['user', 'branch', 'shift'])
            ->when(request()->filled('work_date'), fn ($q) => $q->whereDate('work_date', request()->string('work_date')->toString()))
            ->when(request()->filled('branch_id'), fn ($q) => $q->where('branch_id', request()->integer('branch_id')))
            ->when(trim((string) request()->input('q', '')) !== '', function ($q): void {
                $cari = '%'.trim((string) request()->input('q')).'%';
                $q->where(fn ($sub) => $sub
                    ->whereHas('user', fn ($u) => $u->where('name', 'like', $cari))
                    ->orWhereHas('shift', fn ($s) => $s->where('name', 'like', $cari)));
            })
            ->when(auth()->user()?->role === 'manager', fn ($q) => $q->where('branch_id', auth()->user()->branch_id))
            ->orderBy('work_date'),
    ],

    // Export branch data (original)
    'branches' => [
        'ability' => 'branch.viewAny',
        'columns' => [
            'Nama' => fn (Branch $b) => $b->name,
            'Alamat' => fn (Branch $b) => $b->address,
            'Latitude' => fn (Branch $b) => $b->latitude,
            'Longitude' => fn (Branch $b) => $b->longitude,
            'Radius (m)' => fn (Branch $b) => $b->radius_m,
            'Aktif' => fn (Branch $b) => $b->is_active ? 'Ya' : 'Tidak',
        ],
        'query' => fn () => Branch::query()
            ->when(trim((string) request()->input('q', '')) !== '', function ($q): void {
                $cari = '%'.trim((string) request()->input('q')).'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $cari)->orWhere('address', 'like', $cari));
            })
            ->orderBy('name'),
    ],

    // Export users (original)
    'users' => [
        'ability' => 'user.viewAny',
        'columns' => [
            'Nama' => fn (User $u) => $u->name,
            'Email' => fn (User $u) => $u->email,
            'Peran' => fn (User $u) => $u->roleLabel(),
            'Divisi' => fn (User $u) => $u->division,
            'Cabang' => fn (User $u) => $u->branch?->name,
            'Leader' => fn (User $u) => $u->is_leader ? 'Ya' : 'Tidak',
            'Aktif' => fn (User $u) => $u->is_active ? 'Ya' : 'Tidak',
        ],
        'query' => fn () => User::query()
            ->with('branch')
            // Manager hanya boleh mengekspor staf, sama seperti daftar di layar.
            ->when(auth()->user()?->role === 'manager', fn ($q) => $q->where('role', 'staf'))
            ->when(request()->filled('role'), fn ($q) => $q->where('role', request()->string('role')->toString()))
            ->when(request()->filled('branch_id'), fn ($q) => $q->where('branch_id', request()->integer('branch_id')))
            ->when(trim((string) request()->input('q', '')) !== '', function ($q): void {
                $cari = '%'.trim((string) request()->input('q')).'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $cari)->orWhere('email', 'like', $cari));
            })
            ->orderBy('name'),
    ],

    // Export items (original)
    'items' => [
        'ability' => 'item.viewAny',
        'columns' => [
            'Nama' => fn (Item $i) => $i->name,
            'Satuan' => fn (Item $i) => $i->unit->label(),
            'Qty Kemas' => fn (Item $i) => $i->package_qty,
            'Harga Kemas' => fn (Item $i) => $i->package_price,
            'Harga Satuan' => fn (Item $i) => $i->unit_price,
            'Stok Minimal' => fn (Item $i) => $i->min_stock,
            'Aktif' => fn (Item $i) => $i->is_active ? 'Ya' : 'Tidak',
        ],
        'query' => fn () => Item::query()
            ->when(trim((string) request()->input('q', '')) !== '', function ($q): void {
                $cari = '%'.trim((string) request()->input('q')).'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $cari)->orWhere('unit', 'like', $cari));
            })
            ->orderBy('name'),
    ],

    // Export pemakaian stok harian
    'stock_usages' => [
        'ability' => 'stock.report',
        'columns' => [
            'Kode' => fn (StockUsageItem $row) => $row->stockUsage->code,
            'Tanggal' => fn (StockUsageItem $row) => $row->stockUsage->usage_date->format('Y-m-d'),
            'Cabang' => fn (StockUsageItem $row) => $row->stockUsage->branch->name,
            'Barang' => fn (StockUsageItem $row) => $row->item->name,
            'Qty' => fn (StockUsageItem $row) => $row->qty,
            'Harga Satuan' => fn (StockUsageItem $row) => $row->unit_cost,
            'Subtotal' => fn (StockUsageItem $row) => $row->subtotal,
            'Dicatat oleh' => fn (StockUsageItem $row) => $row->stockUsage->submitter->name,
            'Catatan' => fn (StockUsageItem $row) => $row->stockUsage->note ?? '-',
        ],
        'query' => fn () => StockUsageItem::query()
            ->with(['stockUsage.branch', 'stockUsage.submitter', 'item'])
            ->when(request()->filled('branch_id'), fn ($query) => $query->whereHas('stockUsage', fn ($q) => $q->where('branch_id', request()->integer('branch_id'))))
            ->when(request()->filled('from'), fn ($query) => $query->whereHas('stockUsage', fn ($q) => $q->whereDate('usage_date', '>=', request()->string('from')->toString())))
            ->when(request()->filled('to'), fn ($query) => $query->whereHas('stockUsage', fn ($q) => $q->whereDate('usage_date', '<=', request()->string('to')->toString())))
            ->orderBy('stock_usage_id'),
    ],

    // Export stok per cabang (agregasi ledger)
    'stocks' => [
        'ability' => 'stock.report',
        'columns' => [
            'Cabang' => fn ($row) => $row->branch_name,
            'Barang' => fn ($row) => $row->item_name,
            'Qty' => fn ($row) => (float) $row->qty,
            'Satuan' => fn ($row) => $row->item_unit,
            'Stok Minimal' => fn ($row) => (float) $row->effective_min_stock,
            'Status' => fn ($row) => (float) $row->qty < (float) $row->effective_min_stock ? 'Menipis' : 'Aman',
        ],
        'query' => fn () => Branch::query()
            ->joinSub(
                StockMovement::query()
                    ->selectRaw('branch_id, item_id, SUM(qty) as qty')
                    ->when(request()->filled('branch_id'), fn ($q) => $q->where('branch_id', request()->integer('branch_id')))
                    ->groupBy('branch_id', 'item_id'),
                'totals',
                fn ($join) => $join->on('totals.branch_id', '=', 'branches.id'),
            )
            ->join('items', 'items.id', '=', 'totals.item_id')
            ->leftJoinSub(
                BranchItemStock::query()->selectRaw('branch_id, item_id, min_stock'),
                'overrides',
                function ($join): void {
                    $join->on('overrides.branch_id', '=', 'totals.branch_id')
                        ->on('overrides.item_id', '=', 'totals.item_id');
                },
            )
            ->select([
                'branches.id as branch_id',
                'branches.name as branch_name',
                'items.id as item_id',
                'items.name as item_name',
                'items.unit as item_unit',
                'totals.qty as qty',
            ])
            ->selectRaw('COALESCE(overrides.min_stock, items.min_stock) as effective_min_stock')
            ->when(request()->filled('q'), fn ($q) => $q->where('items.name', 'like', '%'.request()->string('q')->toString().'%'))
            ->when(request()->boolean('low'), fn ($q) => $q->whereRaw('totals.qty < COALESCE(overrides.min_stock, items.min_stock)'))
            ->orderBy('branches.name')
            ->orderBy('items.name'),
    ],

    // Export pergerakan stok
    'stock_movements' => [
        'ability' => 'stock.report',
        'columns' => [
            'Waktu' => fn (StockMovement $m) => $m->created_at->format('Y-m-d H:i'),
            'Tipe' => fn (StockMovement $m) => $m->type->value,
            'Cabang' => fn (StockMovement $m) => $m->branch?->name ?? '-',
            'Barang' => fn (StockMovement $m) => $m->item?->name ?? '-',
            'Qty' => fn (StockMovement $m) => (float) $m->qty,
            'Harga Satuan' => fn (StockMovement $m) => $m->unit_cost,
            'Oleh' => fn (StockMovement $m) => $m->user?->name ?? '-',
            'Catatan' => fn (StockMovement $m) => $m->note ?? '-',
        ],
        'query' => fn () => StockMovement::query()
            ->with(['branch', 'item', 'user'])
            ->when(request()->filled('branch_id'), fn ($q) => $q->where('branch_id', request()->integer('branch_id')))
            ->when(request()->filled('item_id'), fn ($q) => $q->where('item_id', request()->integer('item_id')))
            ->when(request()->filled('type'), fn ($q) => $q->where('type', request()->string('type')->toString()))
            ->when(request()->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', request()->string('from')->toString()))
            ->when(request()->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', request()->string('to')->toString()))
            ->orderByDesc('created_at'),
    ],

    // Export pengajuan pembelian
    'purchase_requests' => [
        'ability' => 'purchase.report',
        'columns' => [
            'Kode' => fn (PurchaseRequest $p) => $p->code,
            'Diajukan' => fn (PurchaseRequest $p) => $p->submitted_at?->format('Y-m-d') ?? '-',
            'Cabang' => fn (PurchaseRequest $p) => $p->branch?->name ?? '-',
            'Pemohon' => fn (PurchaseRequest $p) => $p->requester?->name ?? '-',
            'Status' => fn (PurchaseRequest $p) => $p->status->label(),
            'Dibutuhkan' => fn (PurchaseRequest $p) => $p->needed_at?->format('Y-m-d') ?? '-',
            'Jumlah Barang' => fn (PurchaseRequest $p) => $p->items()->count(),
            'Total Diajukan' => fn (PurchaseRequest $p) => (float) $p->total_requested,
            'Total Disetujui' => fn (PurchaseRequest $p) => (float) $p->total_approved,
        ],
        'query' => fn () => PurchaseRequest::query()
            ->with(['branch', 'requester'])
            ->when(auth()->user()?->role === 'staf', fn ($q) => $q->where('requested_by', auth()->id()))
            ->when(request()->filled('branch_id'), fn ($q) => $q->where('branch_id', request()->integer('branch_id')))
            ->when(request()->filled('status'), fn ($q) => $q->where('status', request()->string('status')->toString()))
            ->when(trim((string) request()->input('q', '')) !== '', function ($q): void {
                $cari = '%'.trim((string) request()->input('q')).'%';
                $q->where(fn ($sub) => $sub->where('code', 'like', $cari)->orWhere('note', 'like', $cari));
            })
            ->orderByDesc('submitted_at'),
    ],
    // Export master akun kas
    'cash_accounts' => [
        'ability' => 'cashAccount.viewAny',
        'columns' => [
            'Nama' => fn (CashAccount $a) => $a->name,
            'Jenis' => fn (CashAccount $a) => $a->type === 'bank' ? 'Bank' : 'Tunai',
            'Saldo Awal' => fn (CashAccount $a) => (float) $a->opening_balance,
            'Tanggal Saldo Awal' => fn (CashAccount $a) => $a->opening_date?->format('Y-m-d') ?? '-',
            'Aktif' => fn (CashAccount $a) => $a->is_active ? 'Ya' : 'Tidak',
        ],
        'query' => fn () => CashAccount::query()->orderBy('name'),
    ],

    // Export kategori pengeluaran
    'expense_categories' => [
        'ability' => 'expenseCategory.viewAny',
        'columns' => [
            'Kode' => fn (ExpenseCategory $c) => $c->code,
            'Nama' => fn (ExpenseCategory $c) => $c->name,
            'Sistem' => fn (ExpenseCategory $c) => $c->is_system ? 'Ya' : 'Tidak',
            'Aktif' => fn (ExpenseCategory $c) => $c->is_active ? 'Ya' : 'Tidak',
        ],
        'query' => fn () => ExpenseCategory::query()->orderBy('code'),
    ],

    // Export laba rugi per periode (baris agregat)
    'profit_loss' => [
        'ability' => 'cash.profitLoss',
        'columns' => [
            'Periode' => fn (array $row) => $row['label'],
            'Kas Masuk' => fn (array $row) => (float) $row['masuk'],
            'Kas Keluar' => fn (array $row) => (float) $row['keluar'],
            'Laba Bersih' => fn (array $row) => (float) $row['net'],
        ],
        'rows' => fn () => ProfitLossQuery::build(request())['rows'],
    ],

    // Export arus kas harian (baris agregat, bukan model)
    'cash_flow' => [
        'ability' => 'cash.report',
        'columns' => [
            'Tanggal' => fn (array $row) => $row['date'],
            'Akun' => fn (array $row) => $row['account']->name,
            'Kas Masuk' => fn (array $row) => (float) $row['masuk'],
            'Kas Keluar' => fn (array $row) => (float) $row['keluar'],
            'Saldo' => fn (array $row) => (float) $row['saldo'],
        ],
        'rows' => fn () => CashFlowQuery::build(request()),
    ],

    // Export audit 12 bulan: rekap bulanan (baris agregat, selalu 12 baris)
    'audit_monthly' => [
        'ability' => 'cash.auditExport',
        'columns' => [
            'Bulan' => fn (array $row) => $row['label'],
            'Kas Masuk' => fn (array $row) => (float) $row['masuk'],
            'Kas Keluar' => fn (array $row) => (float) $row['keluar'],
            'Laba Bersih' => fn (array $row) => (float) $row['net'],
            'Saldo Akhir' => fn (array $row) => (float) $row['saldo_akhir'],
        ],
        'rows' => fn () => AuditQuery::monthly(request())['rows'],
    ],

    // Export audit 12 bulan: pengeluaran per kategori
    'audit_categories' => [
        'ability' => 'cash.auditExport',
        'columns' => [
            'Kode' => fn (array $row) => $row['code'],
            'Kategori' => fn (array $row) => $row['name'],
            'Total Pengeluaran' => fn (array $row) => (float) $row['total'],
        ],
        'rows' => fn () => AuditQuery::byCategory(request()),
    ],

    // Export penerimaan barang dan draft kas
    'cash_transactions' => [
        'ability' => 'cash.viewAny',
        'columns' => [
            'Tanggal' => fn (CashTransaction $t) => $t->date?->format('Y-m-d') ?? '-',
            'Tipe' => fn (CashTransaction $t) => $t->type->label(),
            'Akun' => fn (CashTransaction $t) => $t->account?->name ?? '-',
            'Kategori' => fn (CashTransaction $t) => $t->expenseCategory?->name ?? '-',
            'Status' => fn (CashTransaction $t) => $t->status->label(),
            'Jumlah' => fn (CashTransaction $t) => (float) $t->amount,
            'Sumber' => fn (CashTransaction $t) => $t->source_type ? class_basename($t->source_type).'#'.$t->source_id : '-',
            'Catatan' => fn (CashTransaction $t) => $t->note ?? '-',
        ],
        'query' => fn () => CashTransaction::query()
            ->with(['account', 'expenseCategory'])
            ->when(request()->filled('status'), fn ($q) => $q->where('status', request()->string('status')->toString()))
            ->when(request()->filled('type'), fn ($q) => $q->where('type', request()->string('type')->toString()))
            ->when(request()->filled('cash_account_id'), fn ($q) => $q->where('cash_account_id', request()->integer('cash_account_id')))
            ->when(request()->filled('from'), fn ($q) => $q->whereDate('date', '>=', request()->string('from')->toString()))
            ->when(request()->filled('to'), fn ($q) => $q->whereDate('date', '<=', request()->string('to')->toString()))
            ->when(request()->filled('q'), fn ($q) => $q->where('note', 'like', '%'.request()->string('q')->toString().'%'))
            ->when(request()->string('source')->toString() === 'with', fn ($q) => $q->whereNotNull('source_type'))
            ->when(request()->string('source')->toString() === 'without', fn ($q) => $q->whereNull('source_type'))
            ->orderByDesc('date')
            ->orderByDesc('id'),
    ],
    // Export rekap penilaian karyawan (kolom mengikuti kriteria aktif).
    // `columns` sengaja closure: kriteria dibaca dari settings lewat facade,
    // sedangkan file config dimuat sebelum aplikasi boot.
    'evaluations' => [
        'ability' => 'evaluation.report',
        'columns' => fn () => EvaluationQuery::columns(),
        'query' => fn () => EvaluationQuery::recap(request()),
    ],

    // Export daftar dokumen SOP & resep. Kolom memakai SopQuery::columns() (array biasa),
    // filter mengikuti layar karena SopQuery::build() membaca request.
    'sop' => [
        'ability' => 'sop.export',
        'columns' => SopQuery::columns(),
        'query' => fn () => SopQuery::build(request()),
    ],
    'activity' => [
        'ability' => 'activity.export',
        'columns' => ActivityQuery::columns(),
        'query' => fn () => ActivityQuery::build(request()),
    ],

    // Export transfer stok antar cabang
    'stock_transfers' => [
        'ability' => 'transfer.report',
        'columns' => [
            'Kode' => fn (StockTransfer $t) => $t->code,
            'Dari' => fn (StockTransfer $t) => $t->fromBranch?->name ?? '-',
            'Ke' => fn (StockTransfer $t) => $t->toBranch?->name ?? '-',
            'Status' => fn (StockTransfer $t) => $t->status->label(),
            'Jumlah Barang' => fn (StockTransfer $t) => $t->items()->count(),
            'Total Nilai' => fn (StockTransfer $t) => (float) $t->total_value,
            'Diajukan' => fn (StockTransfer $t) => $t->requester?->name ?? '-',
            'Diputuskan' => fn (StockTransfer $t) => $t->decider?->name ?? '-',
            'Diterima' => fn (StockTransfer $t) => $t->received_at?->format('Y-m-d H:i') ?? '-',
        ],
        'query' => fn () => StockTransfer::query()
            ->with(['fromBranch', 'toBranch', 'requester', 'decider'])
            ->when(request()->filled('status'), fn ($q) => $q->where('status', request()->string('status')->toString()))
            ->when(request()->filled('branch_id'), fn ($q) => $q->where(function ($sub): void {
                $sub->where('from_branch_id', request()->integer('branch_id'))
                    ->orWhere('to_branch_id', request()->integer('branch_id'));
            }))
            ->when(trim((string) request()->input('q', '')) !== '', function ($q): void {
                $cari = '%'.trim((string) request()->input('q')).'%';
                $q->where(fn ($sub) => $sub->where('code', 'like', $cari)->orWhere('note', 'like', $cari));
            })
            ->orderByDesc('id'),
    ],
];

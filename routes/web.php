<?php

use App\Enums\Role;
use App\Http\Controllers\Activity\ActivityLogController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ItemController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Attendance\AttendanceController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Cash\AuditController;
use App\Http\Controllers\Cash\CashAccountController;
use App\Http\Controllers\Cash\CashDraftController;
use App\Http\Controllers\Cash\CashFlowController;
use App\Http\Controllers\Cash\CashTransactionController;
use App\Http\Controllers\Cash\ExpenseCategoryController;
use App\Http\Controllers\Cash\ProfitLossController;
use App\Http\Controllers\Compro\DashboardController as ComproDashboardController;
use App\Http\Controllers\Exports\ExportController;
use App\Http\Controllers\Files\AttachmentController;
use App\Http\Controllers\Leave\LeaveApprovalController;
use App\Http\Controllers\Leave\LeaveBalanceController;
use App\Http\Controllers\Leave\LeaveReportController;
use App\Http\Controllers\Leave\LeaveRequestController;
use App\Http\Controllers\Manager\DashboardController as ManagerDashboardController;
use App\Http\Controllers\Manager\EvaluationRecapController;
use App\Http\Controllers\Manager\ScheduleController;
use App\Http\Controllers\Manager\ShiftController;
use App\Http\Controllers\Manager\ShiftSwapDecisionController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Sop\SopDocumentController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\EvaluationController;
use App\Http\Controllers\Staff\PurchaseDecisionController;
use App\Http\Controllers\Staff\PurchaseReceiptController;
use App\Http\Controllers\Staff\PurchaseRequestController;
use App\Http\Controllers\Staff\ShiftSwapController;
use App\Http\Controllers\Stock\StockController;
use App\Http\Controllers\Stock\StockTransferController;
use App\Http\Controllers\Stock\StockUsageController;
use App\Models\LoginNotification;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->route(Role::from(auth()->user()->role)->dashboardRoute());
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', AuthenticatedSessionController::class)->name('login');
    Route::post('/login', AuthenticatedSessionController::class);
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', function () {
        return redirect()->route(Role::from(auth()->user()->role)->dashboardRoute());
    })->name('dashboard');

    Route::middleware('role:admin')->group(function (): void {
        Route::get('/admin/dashboard', DashboardController::class)->name('admin.dashboard');
    });

    // Shift management (manager operasional)
    Route::middleware(['role:manager,admin', 'staff-menu:shift'])->group(function () {
        Route::get('manager/shifts', [ShiftController::class, 'index'])->name('shifts.index');
    });

    Route::middleware(['role:manager', 'staff-menu:shift'])->group(function () {
        Route::get('manager/shifts/create', [ShiftController::class, 'create'])->name('shifts.create');
        Route::post('manager/shifts', [ShiftController::class, 'store'])->name('shifts.store');
        Route::get('manager/shifts/{shift}/edit', [ShiftController::class, 'edit'])->name('shifts.edit');
        Route::put('manager/shifts/{shift}', [ShiftController::class, 'update'])->name('shifts.update');
        Route::delete('manager/shifts/{shift}', [ShiftController::class, 'destroy'])->name('shifts.destroy');
    });

    Route::middleware('role:manager')->group(function (): void {
        Route::get('/manager/dashboard', ManagerDashboardController::class)->name('manager.dashboard');
    });

    Route::middleware(['role:admin,manager'])->group(function (): void {
        Route::get('manager/shift-swaps', [ShiftSwapDecisionController::class, 'index'])->name('shift-swaps.manager.index');
        Route::post('manager/shift-swaps/{shiftSwap}/approve', [ShiftSwapDecisionController::class, 'approve'])->name('shift-swaps.approve');
        Route::post('manager/shift-swaps/{shiftSwap}/reject', [ShiftSwapDecisionController::class, 'reject'])->name('shift-swaps.reject');
    });

    Route::middleware(['role:staf', 'staff-menu:tukar_shift'])->group(function (): void {
        Route::get('staff/shift-swaps', [ShiftSwapController::class, 'index'])->name('shift-swaps.index');
        Route::get('staff/shift-swaps/create', [ShiftSwapController::class, 'create'])->name('shift-swaps.create');
        Route::post('staff/shift-swaps', [ShiftSwapController::class, 'store'])->name('shift-swaps.store');
        Route::delete('staff/shift-swaps/{shiftSwap}', [ShiftSwapController::class, 'destroy'])->name('shift-swaps.destroy');
    });

    // Penilaian karyawan — leader mengisi, admin & manager operasional hanya melihat detail.
    // Rute statis `create` wajib di atas wildcard `{evaluation}`.
    Route::middleware(['role:staf', 'staff-menu:penilaian_karyawan'])->group(function (): void {
        Route::get('staff/evaluations', [EvaluationController::class, 'index'])->name('staff.evaluations.index');
        Route::get('staff/evaluations/create', [EvaluationController::class, 'create'])->name('staff.evaluations.create');
        Route::post('staff/evaluations', [EvaluationController::class, 'store'])->name('staff.evaluations.store');
        Route::get('staff/evaluations/{evaluation}/edit', [EvaluationController::class, 'edit'])->name('staff.evaluations.edit');
        Route::put('staff/evaluations/{evaluation}', [EvaluationController::class, 'update'])->name('staff.evaluations.update');
    });

    // Detail penilaian dibuka juga untuk admin & manager operasional; wewenang ditegakkan policy.
    Route::middleware('role:admin,manager,staf')->group(function (): void {
        Route::get('staff/evaluations/{evaluation}', [EvaluationController::class, 'show'])->name('staff.evaluations.show');
    });

    // Rekap penilaian — divisi operasional ditegakkan Gate 'evaluation.report'.
    Route::middleware('role:admin,manager')->group(function (): void {
        Route::get('evaluations', [EvaluationRecapController::class, 'index'])->name('evaluations.index');
    });

    // SOP & resep — dibaca admin, manager, dan staf; kelola hanya manager operasional (policy).
    // Rute statis `create` wajib di atas wildcard `{sopDocument}`.
    Route::middleware('role:admin,manager,staf')->group(function (): void {
        Route::get('sop', [SopDocumentController::class, 'index'])->name('sop.index');
        Route::get('sop/create', [SopDocumentController::class, 'create'])->name('sop.create');
        Route::post('sop', [SopDocumentController::class, 'store'])->name('sop.store');
        Route::get('sop/{sopDocument}/edit', [SopDocumentController::class, 'edit'])->name('sop.edit');
        Route::put('sop/{sopDocument}', [SopDocumentController::class, 'update'])->name('sop.update');
        Route::delete('sop/{sopDocument}', [SopDocumentController::class, 'destroy'])->name('sop.destroy');
        Route::get('sop/{sopDocument}', [SopDocumentController::class, 'show'])->name('sop.show');
        Route::get('sop/{sopDocument}/pdf', [SopDocumentController::class, 'pdf'])->name('sop.pdf');
    });

    // Log aktivitas — baca saja. Checklist `log_aktivitas` hanya menolak role staf
    // (Ruling 1), cakupan baris ditegakkan `ActivityQuery` + `ActivityLogPolicy`.
    Route::middleware(['role:admin,manager,staf', 'staff-menu:log_aktivitas'])->group(function (): void {
        Route::get('activity', [ActivityLogController::class, 'index'])->name('activity.index');
    });
    Route::middleware(['role:admin,manager'])->group(function (): void {
        Route::get('manager/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
        Route::get('manager/schedules/create', [ScheduleController::class, 'create'])->name('schedules.create');
        Route::post('manager/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
        Route::get('manager/schedules/{schedule}/edit', [ScheduleController::class, 'edit'])->name('schedules.edit');
        Route::put('manager/schedules/{schedule}', [ScheduleController::class, 'update'])->name('schedules.update');
        Route::delete('manager/schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');
    });

    Route::middleware('role:staf')->group(function (): void {
        Route::get('/staff/dashboard', StaffDashboardController::class)->name('staff.dashboard');
    });

    Route::middleware(['role:manager,staf'])->group(function (): void {
        Route::get('leaves', [LeaveRequestController::class, 'index'])->name('leaves.index');
        Route::get('leaves/create', [LeaveRequestController::class, 'create'])->name('leaves.create');
        Route::post('leaves', [LeaveRequestController::class, 'store'])->name('leaves.store');
        Route::delete('leaves/{leaveRequest}/cancel', [LeaveRequestController::class, 'cancel'])->name('leaves.cancel');
    });

    Route::middleware(['role:admin,manager,staf'])->group(function (): void {
        Route::get('leaves/balance/{user?}', [LeaveBalanceController::class, 'show'])->name('leaves.balance');
    });

    Route::middleware(['role:admin,manager'])->group(function (): void {
        Route::get('leaves/report', [LeaveReportController::class, 'index'])->name('leaves.report');
    });

    Route::middleware(['role:admin,manager'])->group(function (): void {
        Route::get('leaves/approvals', [LeaveApprovalController::class, 'index'])->name('leaves.approvals');
    });

    Route::middleware(['role:admin,manager,staf'])->group(function (): void {
        Route::get('leaves/{leaveRequest}', [LeaveApprovalController::class, 'show'])->name('leaves.show');
    });

    Route::middleware(['role:admin,manager'])->group(function (): void {
        Route::post('leaves/{leaveRequest}/decide', [LeaveApprovalController::class, 'decide'])->name('leaves.decide');
    });

    Route::middleware('role:admin')->group(function (): void {
        Route::put('leaves/balance/{user}', [LeaveBalanceController::class, 'update'])->name('leaves.balance.update');
    });

    Route::middleware(['role:manager,staf'])->group(function (): void {
        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('attendance/check-in', [AttendanceController::class, 'checkInForm'])->name('attendance.check-in');
        Route::post('attendance/check-in', [AttendanceController::class, 'checkIn'])->name('attendance.check-in.store');
        Route::get('attendance/check-out', [AttendanceController::class, 'checkOutForm'])->name('attendance.check-out');
        Route::post('attendance/check-out', [AttendanceController::class, 'checkOut'])->name('attendance.check-out.store');
    });

    Route::middleware('role:admin,manager')->group(function (): void {
        Route::get('attendance/report', [AttendanceController::class, 'report'])->name('attendance.report');
        Route::put('attendance/{attendance}/correct', [AttendanceController::class, 'correct'])->name('attendance.correct');
    });

    // Kas: master akun kas + kategori pengeluaran + transaksi (P6 Task 1-2)
    Route::middleware('role:admin,manager')->group(function (): void {
        Route::get('cash/accounts', [CashAccountController::class, 'index'])->name('cash.accounts.index');
        Route::get('cash/accounts/create', [CashAccountController::class, 'create'])->name('cash.accounts.create');
        Route::post('cash/accounts', [CashAccountController::class, 'store'])->name('cash.accounts.store');
        Route::get('cash/accounts/{cashAccount}/edit', [CashAccountController::class, 'edit'])->name('cash.accounts.edit');
        Route::put('cash/accounts/{cashAccount}', [CashAccountController::class, 'update'])->name('cash.accounts.update');

        Route::get('cash/categories', [ExpenseCategoryController::class, 'index'])->name('cash.categories.index');
        Route::get('cash/categories/create', [ExpenseCategoryController::class, 'create'])->name('cash.categories.create');
        Route::post('cash/categories', [ExpenseCategoryController::class, 'store'])->name('cash.categories.store');
        Route::get('cash/categories/{expenseCategory}/edit', [ExpenseCategoryController::class, 'edit'])->name('cash.categories.edit');
        Route::put('cash/categories/{expenseCategory}', [ExpenseCategoryController::class, 'update'])->name('cash.categories.update');
        Route::delete('cash/categories/{expenseCategory}', [ExpenseCategoryController::class, 'destroy'])->name('cash.categories.destroy');

        // Rute statis kas harus di atas wildcard {cashTransaction}
        Route::get('cash/flow', [CashFlowController::class, 'index'])->name('cash.flow');
        Route::get('cash/profit-loss', [ProfitLossController::class, 'index'])->name('cash.profit-loss');
        Route::get('cash/audit', [AuditController::class, 'index'])->name('cash.audit');

        Route::get('cash/drafts', [CashDraftController::class, 'index'])->name('cash.drafts.index');
        Route::post('cash/drafts/{cashTransaction}/confirm', [CashDraftController::class, 'confirm'])->name('cash.drafts.confirm');
        Route::delete('cash/drafts/{cashTransaction}', [CashDraftController::class, 'destroy'])->name('cash.drafts.destroy');

        Route::get('cash', [CashTransactionController::class, 'index'])->name('manager.cash.index');
        Route::get('cash/create', [CashTransactionController::class, 'create'])->name('cash.transactions.create');
        Route::post('cash', [CashTransactionController::class, 'store'])->name('cash.transactions.store');
        Route::get('cash/{cashTransaction}', [CashTransactionController::class, 'show'])->name('cash.transactions.show');
        Route::get('cash/{cashTransaction}/edit', [CashTransactionController::class, 'edit'])->name('cash.transactions.edit');
        Route::put('cash/{cashTransaction}', [CashTransactionController::class, 'update'])->name('cash.transactions.update');
        Route::delete('cash/{cashTransaction}', [CashTransactionController::class, 'destroy'])->name('cash.transactions.destroy');
    });

    Route::middleware('role:admin_compro')->group(function (): void {
        Route::get('/compro/dashboard', ComproDashboardController::class)->name('compro.dashboard');
    });

    Route::middleware(['role:admin,manager'])->group(function (): void {
        Route::get('stock', [StockController::class, 'index'])->name('stock.index');
        Route::get('stock/movements', [StockController::class, 'movements'])->name('stock.movements');
        Route::post('stock/adjustments', [StockController::class, 'adjust'])->name('stock.adjustments.store');
    });

    Route::middleware(['role:staf,manager', 'staff-menu:pemakaian_stok'])->group(function (): void {
        Route::get('staff/stock-usages', [StockUsageController::class, 'index'])->name('staff.stock-usage.index');
        Route::get('staff/stock-usages/create', [StockUsageController::class, 'create'])->name('staff.stock-usage.create');
        Route::post('staff/stock-usages', [StockUsageController::class, 'store'])->name('staff.stock-usage.store');
        Route::get('staff/stock-usages/{stockUsage}', [StockUsageController::class, 'show'])->name('staff.stock-usage.show');
    });

    Route::middleware(['role:staf,manager', 'staff-menu:pengajuan_pembelian'])->group(function (): void {
        Route::get('staff/purchase-requests', [PurchaseRequestController::class, 'index'])->name('staff.purchase-requests.index');
        Route::get('staff/purchase-requests/create', [PurchaseRequestController::class, 'create'])->name('staff.purchase-requests.create');
        Route::post('staff/purchase-requests', [PurchaseRequestController::class, 'store'])->name('staff.purchase-requests.store');
        Route::get('staff/purchase-requests/{purchaseRequest}', [PurchaseRequestController::class, 'show'])->name('staff.purchase-requests.show');
    });

    Route::middleware(['role:admin,manager'])->group(function (): void {
        Route::get('purchases', [PurchaseRequestController::class, 'index'])->name('purchases.index');
        Route::get('purchases/{purchaseRequest}', [PurchaseRequestController::class, 'show'])->name('purchases.show');
        Route::post('purchases/{purchaseRequest}/decide', [PurchaseDecisionController::class, 'store'])->name('purchases.decide');
    });

    Route::middleware(['role:manager'])->group(function (): void {
        Route::get('purchases/{purchaseRequest}/receive', [PurchaseReceiptController::class, 'create'])->name('purchases.receive.create');
        Route::post('purchases/{purchaseRequest}/receive', [PurchaseReceiptController::class, 'store'])->name('purchases.receive');
    });

    Route::middleware(['role:admin,manager'])->group(function (): void {
        Route::get('transfers', [StockTransferController::class, 'index'])->name('transfers.index');
        Route::get('transfers/create', [StockTransferController::class, 'create'])->name('transfers.create');
        Route::post('transfers', [StockTransferController::class, 'store'])->name('transfers.store');
        Route::get('transfers/{stockTransfer}', [StockTransferController::class, 'show'])->name('transfers.show');
        Route::post('transfers/{stockTransfer}/decide', [StockTransferController::class, 'decide'])->name('transfers.decide');
        Route::post('transfers/{stockTransfer}/receive', [StockTransferController::class, 'receive'])->name('transfers.receive');
    });

    Route::get('/profile', ProfileController::class)->name('profile');
    Route::put('/profile', ProfileController::class)->name('profile.update');
    Route::put('/password', PasswordController::class)->name('password.update');
    Route::post('/notifications/read', function () {
        $user = auth()->user();
        $query = LoginNotification::query();

        if ($user->role === 'admin') {
            $query->whereIn('role', ['manager', 'staf', 'admin_compro']);
        } else {
            $query->where('user_id', $user->id);
        }

        $query->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    })->name('notifications.read');

    // Master cabang
    Route::get('admin/branches', [BranchController::class, 'index'])->name('branches.index');
    Route::get('admin/branches/create', [BranchController::class, 'create'])->name('branches.create');
    Route::post('admin/branches', [BranchController::class, 'store'])->name('branches.store');
    Route::get('admin/branches/{branch}/edit', [BranchController::class, 'edit'])->name('branches.edit');
    Route::put('admin/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
    Route::delete('admin/branches/bulk', [BranchController::class, 'bulkDestroy'])->name('branches.bulk-destroy');
    Route::delete('admin/branches/{branch}', [BranchController::class, 'destroy'])->name('branches.destroy');

    // Master pengguna
    Route::get('admin/users', [UserController::class, 'index'])->name('users.index');
    Route::get('admin/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('admin/users', [UserController::class, 'store'])->name('users.store');
    Route::get('admin/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('admin/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('admin/users/bulk', [UserController::class, 'bulkDestroy'])->name('users.bulk-destroy');
    Route::delete('admin/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    // Master barang
    Route::get('admin/items', [ItemController::class, 'index'])->name('items.index');
    Route::get('admin/items/create', [ItemController::class, 'create'])->name('items.create');
    Route::post('admin/items', [ItemController::class, 'store'])->name('items.store');
    Route::get('admin/items/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
    Route::put('admin/items/{item}', [ItemController::class, 'update'])->name('items.update');
    Route::delete('admin/items/bulk', [ItemController::class, 'bulkDestroy'])->name('items.bulk-destroy');
    Route::delete('admin/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');

    Route::get('/exports/{subject}', [ExportController::class, 'download'])->name('exports.download');
    Route::get('/files/{attachment}', [AttachmentController::class, 'show'])->name('files.show');
    Route::post('/logout', LogoutController::class)->name('logout');
});

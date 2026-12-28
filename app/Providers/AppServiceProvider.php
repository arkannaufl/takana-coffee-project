<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\ActivityLogPolicy;
use App\Policies\AttendancePolicy;
use App\Policies\BranchPolicy;
use App\Policies\CashAccountPolicy;
use App\Policies\CashTransactionPolicy;
use App\Policies\EmployeeEvaluationPolicy;
use App\Policies\ExpenseCategoryPolicy;
use App\Policies\ItemPolicy;
use App\Policies\LeaveBalancePolicy;
use App\Policies\LeaveRequestPolicy;
use App\Policies\PurchaseDecisionPolicy;
use App\Policies\PurchaseRequestPolicy;
use App\Policies\SchedulePolicy;
use App\Policies\ShiftPolicy;
use App\Policies\ShiftSwapPolicy;
use App\Policies\SopDocumentPolicy;
use App\Policies\StockPolicy;
use App\Policies\StockTransferPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // P1 master data abilities (export/scope)
        Gate::define('branch.viewAny', [BranchPolicy::class, 'viewAny']);
        Gate::define('item.viewAny', [ItemPolicy::class, 'viewAny']);
        Gate::define('user.viewAny', [UserPolicy::class, 'viewAny']);

        // Shift abilities
        Gate::define('shift.viewAny', [ShiftPolicy::class, 'viewAny']);
        Gate::define('shift.create', [ShiftPolicy::class, 'create']);
        Gate::define('shift.update', [ShiftPolicy::class, 'update']);
        Gate::define('shift.delete', [ShiftPolicy::class, 'delete']);

        // Schedule abilities
        Gate::define('schedule.viewAny', [SchedulePolicy::class, 'viewAny']);
        Gate::define('schedule.create', [SchedulePolicy::class, 'create']);
        Gate::define('schedule.update', [SchedulePolicy::class, 'update']);
        Gate::define('schedule.delete', [SchedulePolicy::class, 'delete']);
        Gate::define('shift-swap.create', [ShiftSwapPolicy::class, 'create']);
        Gate::define('shift-swap.decide', [ShiftSwapPolicy::class, 'decide']);
        Gate::define('attendance.viewAny', [AttendancePolicy::class, 'viewAny']);
        Gate::define('attendance.checkIn', [AttendancePolicy::class, 'checkIn']);
        Gate::define('attendance.checkOut', [AttendancePolicy::class, 'checkOut']);
        Gate::define('attendance.correct', [AttendancePolicy::class, 'correct']);
        Gate::define('attendance.report', [AttendancePolicy::class, 'report']);
        Gate::define('leave.viewAny', [LeaveRequestPolicy::class, 'viewAny']);
        Gate::define('leave.view', [LeaveRequestPolicy::class, 'view']);
        Gate::define('leave.create', [LeaveRequestPolicy::class, 'create']);
        Gate::define('leave.decide', [LeaveRequestPolicy::class, 'decide']);
        Gate::define('leave.decideAny', [LeaveRequestPolicy::class, 'decideAny']);
        Gate::define('leave.cancel', [LeaveRequestPolicy::class, 'cancel']);
        Gate::define('leave.balance.view', [LeaveBalancePolicy::class, 'view']);
        Gate::define('leave.balance.update', [LeaveBalancePolicy::class, 'update']);

        // Stok abilities
        Gate::define('stock.viewAny', [StockPolicy::class, 'viewAny']);
        Gate::define('stock.adjust', [StockPolicy::class, 'adjust']);
        Gate::define('stock.report', [StockPolicy::class, 'report']);

        // Pengajuan pembelian
        Gate::define('purchase.viewAny', [PurchaseRequestPolicy::class, 'viewAny']);
        Gate::define('purchase.view', [PurchaseRequestPolicy::class, 'view']);
        Gate::define('purchase.create', [PurchaseRequestPolicy::class, 'create']);
        Gate::define('purchase.decide', [PurchaseDecisionPolicy::class, 'decide']);
        Gate::define('purchase.receive', [PurchaseRequestPolicy::class, 'receive']);
        Gate::define('purchase.report', [PurchaseRequestPolicy::class, 'report']);
        Gate::define('cash.viewAny', [CashTransactionPolicy::class, 'viewAny']);
        Gate::define('cash.view', [CashTransactionPolicy::class, 'view']);
        Gate::define('cash.create', [CashTransactionPolicy::class, 'create']);
        Gate::define('cash.update', [CashTransactionPolicy::class, 'update']);
        Gate::define('cash.delete', [CashTransactionPolicy::class, 'delete']);
        Gate::define('cash.confirm', [CashTransactionPolicy::class, 'confirm']);
        Gate::define('cash.report', [CashTransactionPolicy::class, 'report']);
        Gate::define('cash.profitLoss', [CashTransactionPolicy::class, 'profitLoss']);
        Gate::define('cash.audit', [CashTransactionPolicy::class, 'audit']);
        Gate::define('cash.auditExport', [CashTransactionPolicy::class, 'auditExport']);

        // Master kas
        Gate::define('cashAccount.viewAny', [CashAccountPolicy::class, 'viewAny']);
        Gate::define('cashAccount.manage', [CashAccountPolicy::class, 'create']);
        Gate::define('expenseCategory.viewAny', [ExpenseCategoryPolicy::class, 'viewAny']);
        Gate::define('expenseCategory.manage', [ExpenseCategoryPolicy::class, 'create']);

        // Penilaian karyawan
        Gate::define('evaluation.viewAny', [EmployeeEvaluationPolicy::class, 'viewAny']);
        Gate::define('evaluation.create', [EmployeeEvaluationPolicy::class, 'create']);
        Gate::define('evaluation.createAny', [EmployeeEvaluationPolicy::class, 'createAny']);
        Gate::define('evaluation.view', [EmployeeEvaluationPolicy::class, 'view']);
        Gate::define('evaluation.update', [EmployeeEvaluationPolicy::class, 'update']);
        Gate::define('evaluation.report', [EmployeeEvaluationPolicy::class, 'report']);

        // SOP & resep
        Gate::define('sop.viewAny', [SopDocumentPolicy::class, 'viewAny']);
        Gate::define('sop.view', [SopDocumentPolicy::class, 'view']);
        Gate::define('sop.create', [SopDocumentPolicy::class, 'create']);
        Gate::define('sop.update', [SopDocumentPolicy::class, 'update']);
        Gate::define('sop.delete', [SopDocumentPolicy::class, 'delete']);
        Gate::define('sop.export', [SopDocumentPolicy::class, 'export']);

        // Pengaturan sistem: admin dan manager operasional.
        Gate::define('settings.manage', fn (User $user): bool => $user->is_active
            && ($user->role === 'admin' || ($user->role === 'manager' && $user->division === 'operasional')));

        // Log aktivitas (baca saja: tidak ada gate kelola)
        Gate::define('activity.viewAny', [ActivityLogPolicy::class, 'viewAny']);
        Gate::define('activity.view', [ActivityLogPolicy::class, 'view']);
        Gate::define('activity.export', [ActivityLogPolicy::class, 'export']);

        // Transfer stok
        Gate::define('transfers.viewAny', [StockTransferPolicy::class, 'viewAny']);
        Gate::define('transfers.view', [StockTransferPolicy::class, 'view']);
        Gate::define('transfers.create', [StockTransferPolicy::class, 'create']);
        Gate::define('transfers.decide', [StockTransferPolicy::class, 'decide']);
        Gate::define('transfers.receive', [StockTransferPolicy::class, 'receive']);
        Gate::define('transfers.report', [StockTransferPolicy::class, 'report']);

        // Alias nama gate sesuai plan P5 (subject export memakai `transfer.report`).
        Gate::define('transfer.viewAny', [StockTransferPolicy::class, 'viewAny']);
        Gate::define('transfer.report', [StockTransferPolicy::class, 'report']);
    }
}

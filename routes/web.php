<?php

use App\Enums\Role;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ItemController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Compro\DashboardController as ComproDashboardController;
use App\Http\Controllers\Exports\ExportController;
use App\Http\Controllers\Files\AttachmentController;
use App\Http\Controllers\Manager\DashboardController as ManagerDashboardController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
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
        Route::get('manager/shifts', [\App\Http\Controllers\Manager\ShiftController::class, 'index'])->name('shifts.index');
    });

    Route::middleware(['role:manager', 'staff-menu:shift'])->group(function () {
        Route::get('manager/shifts/create', [\App\Http\Controllers\Manager\ShiftController::class, 'create'])->name('shifts.create');
        Route::post('manager/shifts', [\App\Http\Controllers\Manager\ShiftController::class, 'store'])->name('shifts.store');
        Route::get('manager/shifts/{shift}/edit', [\App\Http\Controllers\Manager\ShiftController::class, 'edit'])->name('shifts.edit');
        Route::put('manager/shifts/{shift}', [\App\Http\Controllers\Manager\ShiftController::class, 'update'])->name('shifts.update');
        Route::delete('manager/shifts/{shift}', [\App\Http\Controllers\Manager\ShiftController::class, 'destroy'])->name('shifts.destroy');
    });

    Route::middleware('role:manager')->group(function (): void {
        Route::get('/manager/dashboard', ManagerDashboardController::class)->name('manager.dashboard');
    });

    Route::middleware('role:staf')->group(function (): void {
        Route::get('/staff/dashboard', StaffDashboardController::class)->name('staff.dashboard');
    });

    Route::middleware('role:admin_compro')->group(function (): void {
        Route::get('/compro/dashboard', ComproDashboardController::class)->name('compro.dashboard');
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
    Route::delete('admin/branches/{branch}', [BranchController::class, 'destroy'])->name('branches.destroy');

    // Master pengguna
    Route::get('admin/users', [UserController::class, 'index'])->name('users.index');
    Route::get('admin/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('admin/users', [UserController::class, 'store'])->name('users.store');
    Route::get('admin/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('admin/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('admin/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    // Master barang
    Route::get('admin/items', [ItemController::class, 'index'])->name('items.index');
    Route::get('admin/items/create', [ItemController::class, 'create'])->name('items.create');
    Route::post('admin/items', [ItemController::class, 'store'])->name('items.store');
    Route::get('admin/items/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
    Route::put('admin/items/{item}', [ItemController::class, 'update'])->name('items.update');
    Route::delete('admin/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');

    Route::get('/exports/{subject}', [ExportController::class, 'download'])->name('exports.download');
    Route::get('/files/{attachment}', [AttachmentController::class, 'show'])->name('files.show');
    Route::post('/logout', LogoutController::class)->name('logout');
});
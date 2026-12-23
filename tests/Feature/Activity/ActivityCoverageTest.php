<?php

use App\Enums\PurchaseDecisionAction;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Concerns\LogsActivity;
use App\Models\Item;
use App\Models\PurchaseDecision;
use App\Models\PurchaseRequest;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\ShiftSwapRequest;
use App\Models\StockUsage;
use App\Models\StockUsageItem;
use App\Models\User;

function activityCoverageBranch(): Branch
{
    return Branch::factory()->create();
}

function activityCoverageUsage(User $actor, Branch $branch): StockUsage
{
    return StockUsage::create([
        'code' => 'SU-202612-001',
        'branch_id' => $branch->id,
        'usage_date' => '2026-12-20',
        'submitted_by' => $actor->id,
        'note' => 'Pemakaian uji',
    ]);
}

function activityCoverageSwap(): ShiftSwapRequest
{
    $branch = activityCoverageBranch();
    $shift = Shift::create([
        'name' => 'Pagi Uji',
        'start_time' => '07:00',
        'end_time' => '16:00',
        'crosses_midnight' => false,
    ]);
    $pembuat = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);
    $stafA = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    $stafB = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);

    $requester = ShiftSchedule::create([
        'user_id' => $stafA->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => '2026-12-21',
        'created_by' => $pembuat->id,
    ]);

    $target = ShiftSchedule::create([
        'user_id' => $stafB->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => '2026-12-22',
        'created_by' => $pembuat->id,
    ]);

    return ShiftSwapRequest::create([
        'requester_schedule_id' => $requester->id,
        'target_schedule_id' => $target->id,
        'status' => 'menunggu',
        'note' => 'Tukar shift uji',
    ]);
}

test('pemakaian stok menulis satu baris log create', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $branch = activityCoverageBranch();

    ActivityLog::query()->delete();

    $this->actingAs($admin);
    $usage = activityCoverageUsage($admin, $branch);

    $log = ActivityLog::query()
        ->where('subject_type', StockUsage::class)
        ->where('subject_id', $usage->id)
        ->sole();

    expect($log->action)->toBe('create')
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->new_values)->toHaveKey('code')
        ->and($log->new_values['code'])->toBe('SU-202612-001');
});

test('tukar shift yang diputuskan menulis log update hanya pada kolom berubah', function () {
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);

    $swap = activityCoverageSwap();

    ActivityLog::query()->delete();

    $this->actingAs($manager);
    $swap->update(['status' => 'disetujui', 'decided_by' => $manager->id, 'decided_at' => '2026-12-20 10:00:00']);

    $log = ActivityLog::query()
        ->where('subject_type', ShiftSwapRequest::class)
        ->where('subject_id', $swap->id)
        ->where('action', 'update')
        ->sole();

    expect($log->old_values['status'])->toBe('menunggu')
        ->and($log->new_values['status'])->toBe('disetujui')
        ->and($log->new_values)->toHaveKey('decided_by')
        ->and($log->new_values)->not->toHaveKey('note');
});

test('keputusan pembelian menulis satu baris log create', function () {
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
    $branch = activityCoverageBranch();
    $request = PurchaseRequest::create([
        'code' => 'PR-202612-001',
        'branch_id' => $branch->id,
        'requested_by' => $manager->id,
        'status' => 'menunggu',
        'total_requested' => 100000,
        'submitted_at' => '2026-12-20 08:00:00',
    ]);

    ActivityLog::query()->delete();

    $this->actingAs($manager);
    $decision = PurchaseDecision::create([
        'purchase_request_id' => $request->id,
        'actor_id' => $manager->id,
        'action' => PurchaseDecisionAction::Setuju,
        'amount_approved' => 100000,
        'reason' => 'Sesuai kebutuhan',
    ]);

    $log = ActivityLog::query()
        ->where('subject_type', PurchaseDecision::class)
        ->where('subject_id', $decision->id)
        ->sole();

    expect($log->action)->toBe('create')
        ->and($log->new_values['purchase_request_id'])->toBe($request->id);
});

test('baris anak pemakaian stok tidak menulis log sendiri', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $branch = activityCoverageBranch();
    $item = Item::factory()->create();
    $usage = activityCoverageUsage($admin, $branch);

    ActivityLog::query()->delete();

    StockUsageItem::create([
        'stock_usage_id' => $usage->id,
        'item_id' => $item->id,
        'qty' => 2,
        'unit_cost' => 15000,
        'subtotal' => 30000,
    ]);

    expect(ActivityLog::query()->where('subject_type', StockUsageItem::class)->count())->toBe(0);
});

test('ketiga model transaksi memakai trait log aktivitas', function () {
    foreach ([StockUsage::class, ShiftSwapRequest::class, PurchaseDecision::class] as $model) {
        expect(class_uses_recursive($model))->toHaveKey(LogsActivity::class);
    }
});

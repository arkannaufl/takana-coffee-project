<?php

use App\Models\Branch;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function modalAksiShift(User $manager): Shift
{
    $shift = Shift::create([
        'name' => 'Pagi Modal',
        'start_time' => '07:00',
        'end_time' => '15:00',
        'crosses_midnight' => false,
    ]);

    expect($manager)->not->toBeNull();

    return $shift;
}

test('shift memakai modal ubah dan modal hapus seperti demo', function () {
    $branch = Branch::factory()->create();
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'branch_id' => $branch->id]);
    $shift = modalAksiShift($manager);

    $this->actingAs($manager)->get(route('shifts.index'))
        ->assertOk()
        ->assertSee('data-modal-open="shift-modal"', false)
        ->assertSee('data-url="'.route('shifts.update', $shift).'"', false)
        ->assertSee('data-method="PUT"', false)
        ->assertSee('data-hapus="'.route('shifts.destroy', $shift).'"', false)
        ->assertSee('data-modal="shift-modal"', false)
        ->assertSee('data-modal="hapus-modal"', false);
});

test('jadwal memakai modal ubah dengan isian terisi dan modal hapus', function () {
    $branch = Branch::factory()->create();
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'branch_id' => $branch->id]);
    $shift = Shift::create(['name' => 'Siang Modal', 'start_time' => '13:00', 'end_time' => '21:00', 'crosses_midnight' => false]);
    $staf = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id]);

    $schedule = ShiftSchedule::create([
        'user_id' => $staf->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => '2026-12-30',
        'created_by' => $manager->id,
    ]);

    $this->actingAs($manager)->get(route('schedules.index'))
        ->assertOk()
        ->assertSee('data-modal-open="jadwal-modal"', false)
        ->assertSee('data-url="'.route('schedules.update', $schedule).'"', false)
        ->assertSee('data-hapus="'.route('schedules.destroy', $schedule).'"', false)
        ->assertSee('data-fields=', false)
        ->assertSee('2026-12-30')
        ->assertSee('data-modal="hapus-modal"', false);
});

test('kategori pengeluaran biasa memakai modal, kategori sistem tanpa tombol hapus', function () {
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);
    $biasa = ExpenseCategory::query()->create(['code' => '2.9', 'name' => 'Kebersihan', 'is_system' => false, 'is_active' => true]);
    $sistem = ExpenseCategory::query()->create(['code' => '1.1', 'name' => 'Gaji Karyawan', 'is_system' => true, 'is_active' => true]);

    $this->actingAs($manager)->get(route('cash.categories.index'))
        ->assertOk()
        ->assertSee('data-modal-open="kategori-modal"', false)
        ->assertSee('data-url="'.route('cash.categories.update', $biasa).'"', false)
        ->assertSee('data-hapus="'.route('cash.categories.destroy', $biasa).'"', false)
        ->assertDontSee('data-hapus="'.route('cash.categories.destroy', $sistem).'"', false)
        ->assertSee('data-modal="hapus-modal"', false);
});

test('detail kas dan kotak draft memakai modal konfirmasi hapus, bukan confirm bawaan', function () {
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);
    $account = CashAccount::query()->create([
        'name' => 'BCA Modal',
        'type' => 'bank',
        'opening_balance' => 1000000,
        'opening_date' => '2026-01-01',
        'is_active' => true,
    ]);

    $final = CashTransaction::query()->create([
        'date' => '2026-12-24',
        'type' => 'keluar',
        'cash_account_id' => $account->id,
        'amount' => 75000,
        'status' => 'final',
        'created_by' => $manager->id,
        'note' => 'Beli es',
    ]);

    $draft = CashTransaction::query()->create([
        'date' => '2026-12-24',
        'type' => 'keluar',
        'cash_account_id' => $account->id,
        'amount' => 50000,
        'status' => 'draft',
        'created_by' => $manager->id,
        'note' => 'Beli gula',
    ]);

    $this->actingAs($manager)->get(route('cash.transactions.show', $final))
        ->assertOk()
        ->assertSee('data-modal-open="hapus-modal"', false)
        ->assertSee('data-hapus="'.route('cash.transactions.destroy', $final).'"', false)
        ->assertSee('data-modal="hapus-modal"', false)
        ->assertDontSee('onsubmit="return confirm', false);

    $this->actingAs($manager)->get(route('cash.drafts.index'))
        ->assertOk()
        ->assertSee('data-hapus="'.route('cash.drafts.destroy', $draft).'"', false)
        ->assertSee('data-modal="hapus-modal"', false)
        ->assertDontSee('onsubmit="return confirm', false);
});

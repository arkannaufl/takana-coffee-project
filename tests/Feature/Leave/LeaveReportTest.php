<?php

use App\Enums\AttachmentKind;
use App\Models\Attachment;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use App\Support\LeaveReportQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function leaveReportFixtures(): array
{
    $branch = Branch::factory()->create(['name' => 'Cabang Utama']);
    $otherBranch = Branch::factory()->create(['name' => 'Cabang Kedua']);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);
    $staff = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    $shift = Shift::create([
        'name' => 'Rekap '.fake()->unique()->numerify('####'),
        'start_time' => '07:00',
        'end_time' => '16:00',
        'crosses_midnight' => false,
    ]);
    $schedule = ShiftSchedule::create([
        'user_id' => $staff->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => '2026-12-22',
        'created_by' => $ops->id,
    ]);
    $attendance = Attendance::create([
        'user_id' => $staff->id,
        'branch_id' => $branch->id,
        'shift_schedule_id' => $schedule->id,
        'work_date' => '2026-12-22',
        'status' => 'hadir',
        'check_in_at' => '2026-12-22 07:00:00',
        'check_out_at' => '2026-12-22 16:00:00',
        'is_auto_checkout' => false,
    ]);
    $leave = LeaveRequest::create([
        'user_id' => $staff->id,
        'type' => 'cuti',
        'start_date' => '2026-12-23',
        'end_date' => '2026-12-23',
        'days_count' => 1,
        'reason' => 'Keperluan keluarga penting',
        'status' => 'disetujui',
        'decided_by' => $admin->id,
        'decided_at' => '2026-12-20 10:00:00',
        'is_beyond_balance' => false,
    ]);
    $attachment = Attachment::create([
        'user_id' => $staff->id,
        'attachable_type' => LeaveRequest::class,
        'attachable_id' => $leave->id,
        'kind' => AttachmentKind::SuratDokter,
        'disk' => 'local',
        'path' => 'private/surat-dokter.jpg',
        'original_name' => 'surat-dokter.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 100,
    ]);
    $leaveAttendance = Attendance::create([
        'user_id' => $staff->id,
        'branch_id' => $branch->id,
        'shift_schedule_id' => null,
        'leave_request_id' => $leave->id,
        'work_date' => '2026-12-23',
        'status' => 'cuti',
        'is_auto_checkout' => false,
    ]);

    return compact('branch', 'otherBranch', 'admin', 'ops', 'staff', 'shift', 'schedule', 'attendance', 'leave', 'attachment', 'leaveAttendance');
}

test('admin melihat rekap gabungan presensi dan cuti', function () {
    $data = leaveReportFixtures();

    $this->actingAs($data['admin'])->get('/leaves/report')
        ->assertOk()
        ->assertSee($data['staff']->name)
        ->assertSee('Presensi')
        ->assertSee('Cuti/Izin/Sakit')
        ->assertSee('Keperluan keluarga penting')
        ->assertSee('2026-12-22')
        ->assertSee('2026-12-23');
});

test('filter status dan tanggal menyaring baris rekap', function () {
    $data = leaveReportFixtures();

    $this->actingAs($data['admin'])->get('/leaves/report?status=cuti')
        ->assertOk()
        ->assertSee('2026-12-23')
        ->assertDontSee('2026-12-22');

    $this->actingAs($data['admin'])->get('/leaves/report?from=2026-12-22&to=2026-12-22')
        ->assertOk()
        ->assertSee('2026-12-22')
        ->assertDontSee('2026-12-23');
});

test('filter cabang dan pengguna menyaring baris rekap', function () {
    $data = leaveReportFixtures();

    $this->actingAs($data['admin'])->get('/leaves/report?branch_id='.$data['otherBranch']->id)
        ->assertOk()
        ->assertSee('Belum ada data');

    $this->actingAs($data['admin'])->get('/leaves/report?user_id='.$data['staff']->id)
        ->assertOk()
        ->assertSee($data['staff']->name);
});

test('manager operasional dapat membuka rekap gabungan', function () {
    $data = leaveReportFixtures();

    $this->actingAs($data['ops'])->get('/leaves/report')
        ->assertOk()
        ->assertSee($data['staff']->name);
});

test('staf dan manager non operasional tidak dapat membuka rekap gabungan', function () {
    $data = leaveReportFixtures();
    $finance = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);

    $this->actingAs($data['staff'])->get('/leaves/report')->assertForbidden();
    $this->actingAs($finance)->get('/leaves/report')->assertForbidden();
});

test('rekap kosong menampilkan empty state', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)->get('/leaves/report')
        ->assertOk()
        ->assertSee('Belum ada data');
});

test('export leave_report memakai filter yang sama dan tidak membocorkan path privat', function () {
    $data = leaveReportFixtures();

    $response = $this->actingAs($data['admin'])->get('/exports/leave_report?status=cuti');

    $response->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    expect(substr($response->streamedContent(), 0, 2))->toBe('PK');

    $exportedIds = (config('exports.leave_report.query'))()->pluck('id')->all();
    expect($exportedIds)->toBe([$data['leaveAttendance']->id]);

    $row = [];
    foreach (LeaveReportQuery::columns() as $header => $column) {
        $row[$header] = $column($data['leaveAttendance']);
    }

    expect($row['Jenis'])->toBe('Cuti/Izin/Sakit')
        ->and($row['Status'])->toBe('Cuti')
        ->and($row['Alasan'])->toBe('Keperluan keluarga penting')
        ->and($row['Lampiran'])->toContain('signature=')
        ->and($row['Lampiran'])->not->toContain('private/');
});

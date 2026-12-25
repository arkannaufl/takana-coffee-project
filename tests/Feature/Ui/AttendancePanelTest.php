<?php

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

// Jam dibekukan supaya fixture shift tidak bergeser ke hari berikutnya saat suite
// dijalankan lewat tengah malam (dulu bikin tes jendela check-in gagal).
beforeEach(function () {
    $this->travelTo(Carbon::create(2026, 1, 5, 10, 0, 0));
});

afterEach(function () {
    $this->travelBack();
});

// Panel presensi staf: data shift, badge status, kamera, dan jendela check-in.

function panelFixtures(array $attendanceAttributes = [], ?int $startOffsetMinutes = null, string $kode = ''): array
{
    $branch = Branch::factory()->create([
        'name' => 'Rawamangun Paus'.$kode,
        'latitude' => -6.1930000,
        'longitude' => 106.8800000,
        'radius_m' => 150,
    ]);
    $user = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    $shift = Shift::create([
        'name' => 'Pagi'.$kode,
        'start_time' => now()->addMinutes($startOffsetMinutes ?? 0)->format('H:i'),
        'end_time' => now()->addHours(8)->format('H:i'),
        'crosses_midnight' => false,
    ]);
    ShiftSchedule::create([
        'user_id' => $user->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => today(),
        'created_by' => $user->id,
    ]);

    $attendance = null;
    if ($attendanceAttributes !== []) {
        $attendance = Attendance::create(array_merge([
            'user_id' => $user->id,
            'branch_id' => $branch->id,
            'work_date' => today(),
            'status' => 'hadir',
        ], $attendanceAttributes));
    }

    return compact('branch', 'user', 'shift', 'attendance');
}

it('menampilkan cabang, shift, dan jam tercatat di panel presensi', function () {
    $data = panelFixtures([
        'shift_schedule_id' => null,
        'check_in_at' => now()->subHours(2),
        'check_out_at' => now()->subMinutes(30),
    ]);

    $html = $this->actingAs($data['user'])->get(route('attendance.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('Rawamangun Paus')
        ->toContain(__('ui.staffDashboard.attendance.branch'))
        ->toContain(__('ui.staffDashboard.attendance.shift'))
        ->toContain(__('ui.staffDashboard.attendance.recordedTime'))
        ->toContain('Pagi')
        ->not->toContain('{{branch}}')
        ->toContain('Presensi Anda tercatat di cabang Rawamangun Paus.');
});

it('memakai badge sesuai status presensi', function (string $status, string $tone, string $label) {
    $data = panelFixtures(['status' => $status, 'check_in_at' => now()->subHour()]);

    $html = $this->actingAs($data['user'])->get(route('attendance.index'))->assertOk()->getContent();

    expect($html)->toContain($label.'</span>')
        ->and($html)->toContain(match ($tone) {
            'green' => 'bg-green-100',
            'amber' => 'bg-amber-100',
            'red' => 'bg-red-100',
            'brand' => 'bg-brand-100',
        });
})->with([
    'hadir' => ['hadir', 'green', 'Hadir'],
    'terlambat' => ['terlambat', 'amber', 'Terlambat'],
    'pulang cepat' => ['pulang_cepat', 'brand', 'Pulang cepat'],
    'alpha' => ['alpha', 'red', 'Tidak hadir'],
]);

it('menonaktifkan check-in sebelum jendela dibuka dan memberi tahu jam bukanya', function () {
    $data = panelFixtures([], 120);

    $html = $this->actingAs($data['user'])->get(route('attendance.check-in'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-attendance-window-open="false"')
        ->toContain('Check-in dibuka 30 menit sebelum shift mulai pukul')
        ->toContain('disabled');
});

it('mengaktifkan check-in saat jendela sudah dibuka', function () {
    $data = panelFixtures([], -10);

    $html = $this->actingAs($data['user'])->get(route('attendance.check-in'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-attendance-window-open="true"')
        ->toContain('data-attendance-camera')
        ->toContain('data-attendance-capture')
        ->toContain('name="selfie"');
});

it('menyediakan input file sebagai cadangan bila kamera tidak tersedia', function () {
    $data = panelFixtures([], -10);

    $html = $this->actingAs($data['user'])->get(route('attendance.check-in'))->getContent();

    expect($html)
        ->toContain('type="file"')
        ->toContain('accept="image/*"')
        ->toContain('capture="user"')
        ->toContain('name="latitude"')
        ->toContain('name="longitude"');
});

it('menampilkan alasan keterlambatan hanya saat terlambat', function () {
    $late = panelFixtures([], -60, ' A');
    $lateHtml = $this->actingAs($late['user'])->get(route('attendance.check-in'))->getContent();

    expect($lateHtml)->toContain(__('ui.staffDashboard.attendance.lateReason'));

    $ontime = panelFixtures([], 30, ' B');
    $ontimeHtml = $this->actingAs($ontime['user'])->get(route('attendance.check-in'))->getContent();

    expect($ontimeHtml)->not->toContain(__('ui.staffDashboard.attendance.lateReason'));
});

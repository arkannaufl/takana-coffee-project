<?php

// Paritas label dengan demo takana-demo-ui (src/locales/id/common.json).
// Angka per namespace dipin dari sumber demo; turun = ada label yang hilang.

it('memuat seluruh label demo untuk 16 namespace yang dipakai', function () {
    $harapan = [
        'common' => 10,
        'sidebar' => 129,
        'masterData' => 133,
        'inventory' => 106,
        'purchaseRequests' => 128,
        'attendance' => 100,
        'employeeEvaluation' => 23,
        'shiftSchedule' => 77,
        'reports' => 64,
        'activityLog' => 18,
        'profile' => 40,
        'header' => 9,
        'userDropdown' => 5,
        'managerDashboard' => 113,
        // 2 label auto-checkout dihapus karena presensi tanpa auto-checkout.
        'staffDashboard' => 68,
        'adminDashboard' => 49,
    ];

    $hitung = function (array $data) use (&$hitung): int {
        $total = 0;
        foreach ($data as $nilai) {
            $total += is_array($nilai) ? $hitung($nilai) : 1;
        }

        return $total;
    };

    foreach ($harapan as $namespace => $jumlah) {
        $asli = $hitung(trans("ui.{$namespace}"));
        expect($asli)->toBe($jumlah, "Namespace ui.{$namespace} berubah jumlah labelnya.");
    }
});

it('memakai istilah yang sudah dikenal karyawan', function () {
    expect(__('ui.attendance.title'))->toBe('Rekap Presensi')
        ->and(__('ui.attendance.historyTitle'))->toBe('Riwayat Presensi')
        ->and(__('ui.common.saveChanges'))->toBe('Simpan Perubahan')
        ->and(__('ui.common.cancel'))->toBe('Batal');
});

it('tidak memuat kalimat berbahasa Inggris pada label utama', function () {
    $terlarang = ['Save', 'Cancel', 'Delete', 'Submit', 'Loading', 'No data'];

    $nilai = collect(Arr::dot(trans('ui')))->values();

    foreach ($terlarang as $kata) {
        expect($nilai->contains(fn ($teks) => is_string($teks) && str_contains($teks, $kata)))
            ->toBeFalse("Label mengandung kata Inggris: {$kata}");
    }
});

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingUpdateRequest;
use App\Models\LeaveBalance;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Definisi setting yang boleh diubah admin dan manager operasional.
     * Urutan array menentukan urutan tampil di halaman pengaturan.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            [
                'key' => 'cuti_quota_days',
                'label' => 'Kuota cuti tahunan',
                'help' => 'Berlaku untuk semua staf. Mengubah nilai ini menimpa kuota seluruh staf pada tahun berjalan; pemakaian yang sudah tercatat tetap dihitung.',
                'type' => 'number',
                'suffix' => 'hari/tahun',
                'min' => 0,
            ],
            [
                'key' => 'izin_with_attachment_exempts_quota',
                'label' => 'Izin dengan bukti tidak memotong kuota',
                'help' => 'Bila aktif, izin yang dilengkapi bukti (mis. surat dokter) tidak mengurangi kuota cuti tahunan.',
                'type' => 'bool',
                'suffix' => null,
                'min' => null,
            ],
            [
                'key' => 'checkin_late_limit_minutes',
                'label' => 'Batas telat check-in',
                'help' => 'Check-in setelah jam mulai shift melewati batas ini ditolak dan hari itu dicatat alpha.',
                'type' => 'number',
                'suffix' => 'menit',
                'min' => 0,
            ],
            [
                'key' => 'checkout_reason_grace_minutes',
                'label' => 'Batas checkout tanpa alasan',
                'help' => 'Check-out setelah akhir shift melewati batas ini wajib menyertakan alasan.',
                'type' => 'number',
                'suffix' => 'menit',
                'min' => 0,
            ],
            [
                'key' => 'checkout_max_days',
                'label' => 'Batas checkout setelah shift',
                'help' => 'Presensi yang tidak di-checkout melewati batas hari ini dicatat alpha otomatis dan tidak lagi menghalangi presensi berikutnya.',
                'type' => 'number',
                'suffix' => 'hari',
                'min' => 1,
            ],
            [
                'key' => 'approval_threshold',
                'label' => 'Ambang persetujuan pengajuan',
                'help' => 'Nominal pengajuan pembelian atau transfer stok yang mewajibkan persetujuan tambahan.',
                'type' => 'number',
                'suffix' => 'rupiah',
                'min' => 0,
            ],
            [
                'key' => 'attendance_radius_default',
                'label' => 'Radius presensi bawaan',
                'help' => 'Radius geofence bawaan untuk cabang baru.',
                'type' => 'number',
                'suffix' => 'meter',
                'min' => 1,
            ],
            [
                'key' => 'photo_retention_months',
                'label' => 'Retensi foto presensi',
                'help' => 'Foto selfie presensi lebih lama dari batas ini dihapus otomatis.',
                'type' => 'number',
                'suffix' => 'bulan',
                'min' => 1,
            ],
            [
                'key' => 'item_photo_retention_months',
                'label' => 'Retensi foto bukti barang',
                'help' => 'Lampiran nota dan foto barang pada pengajuan pembelian, transfer stok, dan sejenisnya dihapus otomatis setelah batas ini.',
                'type' => 'number',
                'suffix' => 'bulan',
                'min' => 1,
            ],
            [
                'key' => 'evaluation_criteria',
                'label' => 'Kriteria penilaian karyawan',
                'help' => 'Satu kriteria per baris.',
                'type' => 'lines',
                'suffix' => null,
                'min' => null,
            ],
        ];
    }

    public function index(): View
    {
        Gate::authorize('settings.manage');

        $rows = [];

        foreach (self::definitions() as $definition) {
            $value = setting($definition['key']);

            $rows[] = [
                ...$definition,
                'value' => $definition['type'] === 'lines'
                    ? implode("\n", (array) ($value ?? []))
                    : ($value ?? ($definition['type'] === 'bool' ? false : 0)),
            ];
        }

        return view('settings.index', [
            'title' => 'Pengaturan',
            'definitions' => $rows,
        ]);
    }

    public function update(SettingUpdateRequest $request): RedirectResponse
    {
        Gate::authorize('settings.manage');

        foreach (self::definitions() as $definition) {
            $key = $definition['key'];

            match ($definition['type']) {
                'bool' => Setting::put($key, $request->boolean($key)),
                'lines' => Setting::put($key, $this->parseLines((string) $request->input($key, ''))),
                default => Setting::put($key, (int) $request->integer($key)),
            };
        }

        // Kuota cuti itu umum: menimpa seluruh staf pada tahun berjalan, sedangkan
        // pemakaian yang sudah tercatat dibiarkan sehingga sisa kuota menyesuaikan.
        LeaveBalance::query()
            ->where('year', now()->year)
            ->update(['quota_days' => max(0, (int) $request->integer('cuti_quota_days'))]);

        return redirect()->route('settings.index')->with('status', 'Pengaturan disimpan.');
    }

    /** @return array<int, string> */
    private function parseLines(string $raw): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $raw) ?: [])
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }
}

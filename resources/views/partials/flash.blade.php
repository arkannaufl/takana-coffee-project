{{--
    Semua pesan sementara (berhasil/gagal/peringatan) tampil sebagai toast di
    kanan atas, bukan kotak di dalam halaman. Sumbernya: session flash dari
    controller dan ringkasan galat validasi.
--}}
@php
    $daftarToast = [];

    if (session('status')) {
        $daftarToast[] = ['tipe' => 'success', 'judul' => 'Berhasil', 'pesan' => session('status'), 'durasi' => 5000];
    }

    if (session('success')) {
        $daftarToast[] = ['tipe' => 'success', 'judul' => 'Berhasil', 'pesan' => session('success'), 'durasi' => 5000];
    }

    if (session('bulk_dilewati')) {
        $daftarToast[] = ['tipe' => 'warning', 'judul' => 'Sebagian data dilewati', 'pesan' => session('bulk_dilewati'), 'durasi' => 8000];
    }

    if (session('warning')) {
        $daftarToast[] = ['tipe' => 'warning', 'judul' => 'Perhatian', 'pesan' => session('warning'), 'durasi' => 8000];
    }

    if (session('error')) {
        $daftarToast[] = ['tipe' => 'error', 'judul' => 'Gagal', 'pesan' => session('error'), 'durasi' => 10000];
    }

    if (session('info')) {
        $daftarToast[] = ['tipe' => 'info', 'judul' => 'Informasi', 'pesan' => session('info'), 'durasi' => 6000];
    }

    if ($errors->any()) {
        // Ringkas supaya toast tidak memanjang: tiga pesan pertama, sisanya dihitung.
        $pesan = $errors->all();
        $ringkas = implode(' ', array_slice($pesan, 0, 3));

        if (count($pesan) > 3) {
            $ringkas .= ' (+'.(count($pesan) - 3).' pesan lain)';
        }

        $daftarToast[] = ['tipe' => 'error', 'judul' => 'Periksa kembali isian berikut:', 'pesan' => $ringkas, 'durasi' => 10000];
    }
@endphp

@if (count($daftarToast) > 0)
    <x-ui.toast-stack>
        @foreach ($daftarToast as $toast)
            <x-ui.toast :type="$toast['tipe']" :title="$toast['judul']" :message="$toast['pesan']" :duration="$toast['durasi']" />
        @endforeach
    </x-ui.toast-stack>
@endif

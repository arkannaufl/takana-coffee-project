# Cara Menambah Halaman Baru (mengikuti desain `takana-demo-ui`)

Dokumen ini dipakai setelah porting UI U0–U12 selesai. Tujuannya: halaman baru langsung konsisten dengan halaman lain tanpa menebak kelas Tailwind.

## 1. Kerangka wajib

```blade
@extends('layouts.app')

@section('title', 'Judul Halaman | Takana Coffee')

@section('content')
    <section class="space-y-6">
        {{-- 1. kartu header --}}
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Judul Halaman</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Satu kalimat menjelaskan isi halaman.</p>
        </div>

        {{-- 2. kartu isi --}}
        <x-ui.card :padded="false">
            ...
        </x-ui.card>
    </section>
@endsection
```

- `@section('title', '... | Takana Coffee')` — breadcrumb otomatis mengambil bagian sebelum `|` (lihat `layouts/app.blade.php`; sudah men-decode `&` agar tidak dobel).
- Jangan menulis `<x-ui.breadcrumb>` lagi; layout sudah menyediakannya.
- Bungkus isi dengan `<section class="space-y-6">`; untuk halaman detail/form sempit pakai `max-w-3xl`.

## 2. Komponen yang tersedia

| Komponen | Props penting | Catatan |
|---|---|---|
| `x-ui.card` | `title`, `description`, `padding`, `tone`, `padded` | `:padded="false"` bila isinya tabel atau form berpadding sendiri |
| `x-ui.btn` | `href`, `variant` (`primary`/`secondary`), `type` | Tombol aksi utama selalu `primary`, ekspor/pembatalan `secondary` |
| `x-ui.badge` | `tone` (`amber`/`green`/`red`/`brand`/`gray`) | Teks selalu `whitespace-nowrap`; jangan bikin badge manual |
| `x-ui.table` | `headers` | Header boleh string atau array `['label' => ..., 'align' => 'right', 'mobile' => false, 'class' => 'w-[28%]']` |
| `x-ui.empty` | `title`, `description` | Wajib dipakai saat koleksi kosong |
| `x-ui.pagination` | `paginator` | Bungkus dengan `<div class="border-t border-coffee-200 p-5 dark:border-gray-800">` |
| `x-ui.modal` | `id`, `title`, `description` | Untuk form pendek; buka lewat `data-*-open`, tutup `data-modal-close="<id>"` |
| `x-ui.form-input` / `x-ui.select` | `id`, `name`, `label`, `required`, `value`/`selected` | Tinggi `h-11` (44 px) sudah memenuhi target sentuh |

Kelas sel tabel: `table-td` (+ `table-num` untuk angka, `tabular-nums` untuk angka apa pun). Header tidak perlu kelas tambahan.

## 3. Filter dan aksi

- Form filter: `<form method="GET" data-filter="<nama>" class="grid grid-cols-1 gap-3 border-b border-coffee-200 p-5 dark:border-gray-800 sm:grid-cols-2 xl:grid-cols-4 xl:items-end sm:p-6">`.
- Selalu sediakan tombol **Saring** (`bg-brand-500`, `h-11`) + tautan **Atur ulang** (`route(...)` tanpa query).
- Kolom yang tidak esensial di layar kecil: sembunyikan pada `<td>` dengan `hidden sm:table-cell` **dan** set `'mobile' => false` pada header pasangannya — keduanya harus sama agar header dan isi tidak bergeser.
- Ukur dulu: `document.querySelector('table').getBoundingClientRect().width` harus ≤ `parentElement.clientWidth` di 390 **dan** 1280. Bila lebih, pindahkan metadata ke bawah kolom nama (dua baris) atau truncate dengan `max-w-[..] sm:max-w-[..]` + `title`.
- Target aman: `<td>` maksimal 4 kolom di 390 px (nama, angka utama, status opsional, aksi), dan aksi ditumpuk `flex-col items-end gap-1 sm:flex-row sm:gap-2`.
- Aksi baris: tautan teks `text-sm font-medium text-brand-700 hover:underline dark:text-brand-300`, dibungkus `<div class="flex items-center justify-end gap-3">`.
- Tombol yang mengubah data wajib di belakang `@can` (Blade hanya menyembunyikan; wewenang tetap di Policy/gate).

## 4. Angka dan tanggal

- Rupiah: `Rp {{ number_format($nilai, 0, ',', '.') }}` + `whitespace-nowrap` + `tabular-nums`.
- Tanggal: `d/m/Y` di tabel, `d/m/Y H:i` untuk waktu.
- Rata-rata/skor: `number_format($nilai, 2)`.

## 5. Tema

- Terang: `bg-coffee-100`/`bg-coffee-50` untuk latar, `border-coffee-200`. Gelap: `dark:bg-coffee-card`, `dark:border-coffee-800`, `dark:bg-gray-900`.
- Teks: utama `text-gray-800 dark:text-white/90`, sekunder `text-gray-600 dark:text-gray-400` (jangan `text-gray-500` di atas `coffee-100` — kontras di bawah AA).
- Tombol utama: `bg-brand-500 hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950`. Jangan memakai `bg-brand-300` di mode terang (gate U12-1).
- Tema disimpan di cookie lewat server; **jangan** memakai `localStorage`.

## 6. Alur kerja

1. Tulis test fitur dulu (`tests/Feature/Ui/<Modul>UiTest.php`) yang memastikan penanda stabil: `data-filter="..."`, `data-<x>-row`, judul kartu, label tombol.
2. Ubah view; bila perlu tambah query filter/metrik di controller — jangan ubah route, flow, atau policy.
3. `php artisan test --filter=<Modul>` → hijau.
4. `npm run build` (wajib bila Blade/JS berubah).
5. Cek 390 px dan 1280 px: `document.documentElement.scrollWidth` harus sama dengan lebar viewport.
6. `php vendor/bin/pint <file berubah>` lalu commit sendiri.

## 7. Kesalahan yang sudah pernah terjadi

- Badge terpotong di kolom tabel → gunakan `x-ui.badge` (sudah `whitespace-nowrap`).
- Tabel meluber di 1280 px → kurangi kolom tidak esensial, atau naikkan padding `table-th`/`table-td` hanya bila masih muat.
- Header/tbody tidak sinkron saat kolom disembunyikan → pakai `'mobile' => false` di header, bukan kelas manual di `<th>`.
- Teks `&amp;` tampil ganda di breadcrumb → jangan menulis `&amp;` di `@section('title')`; cukup `&`.
- Test gagal 403 → fixture butuh `staff_menus` (mis. `tukar_shift`, `penilaian_karyawan`, `pengajuan_pembelian`) atau role/divisi yang tepat.

# P2 — Shift & Jadwal — Implementation Plan

> **Status awal**: P1 (master data) sudah selesai dan merged ke `dev` (86 test: 85 hijau, 1 skipped placeholder P5).
>
> **Cara pakai**: kerjakan Task 1–8 berurutan. Setiap task wajib TDD (test merah → implementasi → hijau), lalu commit sendiri. Jangan lompat task.

**Sumber acuan**
- PRD: `prd_development_takana-coffee-project.md` — §2.1 (role), §2.2 (checklist menu staf), §2.3 (matriks wewenang baris *Shift*, *Jadwal staf*, *Assign manager*, *Tukar shift*), §5.5 (model `shifts`, `shift_schedules`, `shift_swap_requests`), §6.5 (FR-05), §6.16 (FR-16 export), §8.2 (fase P2).
- Design doc: `docs/superpowers/specs/2026-12-19-takana-operational-system-design.md`.
- Plan P0: `docs/superpowers/plans/2026-12-19-p0-fondasi-master-data.md` — kontrak global, pola policy/request/controller, pola test.
- Plan P1: `docs/superpowers/plans/2026-12-20-p1-master-data.md` — pola guard UI, export content test, acceptance test.

---

## 1. Goal

Setelah P2 selesai, empat hal ini benar-benar bisa dilakukan **lewat UI, bukan hanya lewat test HTTP**:

1. **Manager ops** membuat & mengubah shift (nama, jam mulai, jam selesai, `crosses_midnight`), lalu menyusun jadwal staf per tanggal & cabang — satu staf satu jadwal per tanggal.
2. **Admin** meng-assign jadwal untuk **manager** (semua divisi); baris jadwal manager selalu `branch_id = null`.
3. **Staf & manager** mengajukan tukar shift hanya dengan rekan **role sama + cabang sama** (manager: divisi sama), dua jadwal di masa depan, dan hari tujuan belum punya jadwal; **manager ops** menyetujui → `user_id` di dua baris jadwal benar-benar bertukar + notifikasi in-app.
4. Semua tabel baru tampil di UI, bisa diexport XLSX sesuai hak akses, dan setiap create/update/delete tercatat di `activity_logs` dengan diff.

---

## 2. Kondisi saat ini (hasil audit, jangan diulang)

Sudah ada dan **jangan ditulis ulang**:

| Bagian | Bukti |
|---|---|
| Enum `Role`, `Division`, `StaffMenu` | `app/Enums/Role.php`, `Division.php`, `StaffMenu.php` |
| Middleware `role` multi-nilai | `app/Http/Middleware/EnsureRole.php`, alias di `bootstrap/app.php` |
| Sidebar berbasis `config/menu.php` | item `Jadwal Shift` → `manager.shifts.index`, `Tukar Shift` → `staff.shift-swaps.index` **sudah terdaftar** (route belum ada, jadi item tidak dirender) |
| Log aktivitas + trait | `app/Models/Concerns/LogsActivity.php` (create/update/delete, diff, exclude `password`) |
| Export generik | `config/exports.php` + `GET /exports/{subject}` (`exports.download`), `app/Support/ExcelExport.php` |
| Policy + Gate `viewAny` | `BranchPolicy`/`UserPolicy`/`ItemPolicy`, `AppServiceProvider` |
| Layout & komponen | `resources/views/branches/index.blade.php` (pola tabel + `@can` + Export), `resources/views/components/ui/form-input.blade.php`, `breadcrumb` |
| Suite test | `php artisan test` → 86 test (85 pass, 1 skip P5) |

Gap yang **wajib** dibereskan di P2 (ditemukan saat audit kode, bukan asumsi):

| # | Gap | Dampak | Task |
|---|---|---|---|
| G1 | Tabel `shifts`, `shift_schedules`, `shift_swap_requests` **belum ada** (P0 hanya sampai master data) | Tidak ada tempat menyimpan shift/jadwal | T1–T3 |
| G2 | Tidak ada route `manager.shifts.*`, `manager.schedules.*`, `staff.shift-swaps.*`, `manager.shift-swaps.*` | Menu sidebar ada di config tapi tidak pernah dirender; fitur tidak bisa diakses | T1–T3 |
| G3 | Alias middleware `staff-menu` belum terdaftar di `bootstrap/app.php`; `app/Http/Middleware/EnsureStaffMenu.php` tidak ada | PRD §2.2 dilanggar: menu staf hanya disembunyikan di sidebar, route tetap terbuka | T1 |
| G4 | `login_notifications` hanya punya `user_id`, `role`, `read_at` | Notifikasi tukar shift tidak bisa membawa pesan/tautan | T4 |
| G5 | Belum ada komponen `<x-ui.select>` | Dropdown shift/cabang/tanggal harus ditulis manual berulang di 3 form | T1 |
| G6 | Tidak ada policy untuk shift/jadwal/tukar shift | Wewenang hanya akan hidup di controller → rawan bocor | T1–T3 |
| G7 | Belum ada test shift/jadwal/tukar shift | Aturan FR-05 tidak terjaga | T1–T5 |

---

## 3. Arsitektur & Konvensi (diwarisi dari P0/P1)

- **Stack**: Laravel 13, PHP 8.4, MySQL, Blade + Tailwind 4 (Vite), Pest 5, `openspout` untuk XLSX.
- **Otorisasi**: Gate `viewAny` di `AppServiceProvider` untuk ability tanpa instance (`shift.viewAny`, `schedule.viewAny`, `shiftSwap.viewAny`), policy untuk sisanya. `authorize()` di FormRequest memakai Gate supaya gagal = 403, bukan redirect validasi.
- **Route**: nama tanpa prefix `admin.`/`manager.` (`shifts.index`, `schedules.index`, `shift-swaps.index`), path tetap berprefix (`/admin/shifts`, `/manager/schedules`, `/staff/shift-swaps`). Grup `middleware(['auth', 'role:...'])`; route staf memakai tambahan `staff-menu:tukar_shift`.
- **View**: `@extends('layouts.app')` + `@include('components.ui.breadcrumb')`, kartu `rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3`, tombol utama `bg-brand-300 hover:bg-brand-400`.
- **Jam**: `TIME` di DB, string `H:i` di form. Tanggal jadwal `DATE` (`work_date`), zona `Asia/Jakarta` untuk perbandingan "masa depan" (`work_date >= today`).
- **Bahasa**: semua pesan validasi, flash, label UI Bahasa Indonesia.

**Global Constraints (tidak boleh dilanggar)**
1. `php artisan test` wajib 100% hijau sebelum tiap commit.
2. Tidak menambah dependency baru di P2.
3. Tidak memakai `localStorage` di UI.
4. Perubahan skema hanya lewat migration baru; jangan edit migration yang sudah di-merge.
5. Setiap tabel yang tampil di UI wajib punya tombol export.
6. Wewenang **hanya** di policy + middleware; Blade hanya menyembunyikan elemen.

---

## 4. File Map

**Dibuat (baru):**

```
database/migrations/2026_12_21_000100_create_shifts_table.php              T1
database/migrations/2026_12_21_000200_create_shift_schedules_table.php      T2
database/migrations/2026_12_21_000300_create_shift_swap_requests_table.php  T3
database/migrations/2026_12_21_000400_add_type_payload_to_login_notifications_table.php T4

app/Models/Shift.php                                T1
app/Models/ShiftSchedule.php                        T2
app/Models/ShiftSwapRequest.php                     T3
app/Http/Middleware/EnsureStaffMenu.php             T1
app/Http/Requests/Admin/ShiftRequest.php            T1
app/Http/Requests/Admin/ScheduleRequest.php         T2
app/Http/Requests/ShiftSwapRequest.php              T3
app/Policies/ShiftPolicy.php                        T1
app/Policies/SchedulePolicy.php                     T2
app/Policies/ShiftSwapPolicy.php                    T3
app/Http/Controllers/Manager/ShiftController.php    T1
app/Http/Controllers/Manager/ScheduleController.php T2
app/Http/Controllers/Staff/ShiftSwapController.php  T3

resources/views/shifts/index.blade.php              T1
resources/views/shifts/form.blade.php               T1
resources/views/schedules/index.blade.php           T2
resources/views/schedules/form.blade.php            T2
resources/views/shift-swaps/index.blade.php         T3
resources/views/shift-swaps/form.blade.php          T3
resources/views/components/ui/select.blade.php      T1

tests/Feature/Manager/ShiftCrudTest.php             T1
tests/Feature/Manager/ScheduleCrudTest.php          T2
tests/Feature/Manager/ShiftSwapTest.php             T3
tests/Feature/Foundation/StaffMenuMiddlewareTest.php T1
tests/Feature/Manager/ShiftExportTest.php           T4
tests/Feature/Manager/P2AcceptanceTest.php          T6
```

**Disentuh (edit):**

```
bootstrap/app.php                                   T1 (alias staff-menu)
routes/web.php                                      T1–T3
config/exports.php                                  T4
config/menu.php                                     T5 (label + roles/divisions)
app/Models/LoginNotification.php                    T4 (fillable type/payload)
app/Providers/AppServiceProvider.php                T1–T3 (gate viewAny)
app/Models/User.php                                 T2 (relasi shiftSchedules)
database/seeders/DatabaseSeeder.php                  T5 (3 shift default)
prd_development_takana-coffee-project.md            T8
README.md                                           T8
```

---

## 5. Tasks

### Task 1 — Shift + middleware `staff-menu`

**Masalah**: belum ada entitas shift sama sekali, dan menu staf tidak ditegakkan di server.

**Files**
- Create: migration `create_shifts_table`, `app/Models/Shift.php`, `app/Policies/ShiftPolicy.php`, `app/Http/Requests/Admin/ShiftRequest.php`, `app/Http/Controllers/Manager/ShiftController.php`, `resources/views/shifts/{index,form}.blade.php`, `resources/views/components/ui/select.blade.php`, `app/Http/Middleware/EnsureStaffMenu.php`, `tests/Feature/Manager/ShiftCrudTest.php`, `tests/Feature/Foundation/StaffMenuMiddlewareTest.php`
- Modify: `bootstrap/app.php`, `routes/web.php`, `app/Providers/AppServiceProvider.php`

**Skema**

```php
Schema::create('shifts', function (Blueprint $table) {
    $table->id();
    $table->string('name')->unique();          // Pagi, Siang, Malam
    $table->time('start_time');
    $table->time('end_time');
    $table->boolean('crosses_midnight')->default(false);
    $table->timestamps();
});
```

**Langkah**

- [x] 1.1 Test merah `ShiftCrudTest`: manager ops bisa buka `/manager/shifts`, buat shift `Malam 20:00–00:00` `crosses_midnight = true` → redirect + baris tersimpan; admin **tidak** bisa create (403, matriks PRD: shift hanya manager ops penuh); staf 403.
- [x] 1.2 Test merah `StaffMenuMiddlewareTest`: staf tanpa menu `tukar_shift` membuka `/staff/shift-swaps` → 403; staf dengan menu → 200.
- [x] 1.3 Migration + model `Shift` (fillable, cast `start_time`/`end_time` tetap string `H:i`, `crosses_midnight` bool) + relasi `schedules()`.
- [x] 1.4 `ShiftRequest`: `name` required|max:50|unique (abaikan id saat update), `start_time`/`end_time` `date_format:H:i`, `crosses_midnight` boolean. Pesan Indonesia.
- [x] 1.5 `ShiftPolicy`: `viewAny` admin+manager ops, `create`/`update`/`delete` **manager ops divisi operasional** (admin hanya lihat, sesuai §2.3). Daftarkan Gate `shift.viewAny` di `AppServiceProvider`.
- [x] 1.6 `ShiftController` (Manager namespace, path `/manager/shifts`) CRUD + flash `Shift disimpan.` / `Shift dihapus.`
- [x] 1.7 Blade: `index` meniru `branches/index.blade.php` (tabel + `@can` + tombol Export), `form` memakai `<x-ui.form-input>` dan `<x-ui.select>` baru. Buat `components/ui/select.blade.php` (props: `id`, `name`, `label`, `options`, `selected`, `required`).
- [x] 1.8 `EnsureStaffMenu`: baca parameter (`staff-menu:tukar_shift`), cocokkan dengan `auth()->user()->staff_menus` (array), `abort(403)` bila tidak ada. Alias `staff-menu` di `bootstrap/app.php`.
- [x] 1.9 Routes: `Route::middleware(['role:manager'])->group(... 'manager/shifts' ...)` dengan nama `shifts.*`; sementara menu `manager.shifts.index` di `config/menu.php` diganti ke `shifts.index` (T5 merapikan seluruh label).
- [x] 1.10 `php artisan test --filter='ShiftCrudTest|StaffMenuMiddlewareTest'` → hijau, lalu full suite.
- [x] 1.11 Commit: `feat: CRUD shift dan middleware menu staf`

**Acceptance**: shift bisa dibuat/diubah/dihapus lewat UI oleh manager ops; admin & staf tidak bisa; middleware `staff-menu` menolak 403, bukan sekadar menyembunyikan menu.

---

### Task 2 — Jadwal staf & assign manager

**Masalah**: `shift_schedules` belum ada; penjadwalan adalah inti FR-05 no.2–3.

**Files**
- Create: migration `create_shift_schedules_table`, `app/Models/ShiftSchedule.php`, `app/Policies/SchedulePolicy.php`, `app/Http/Requests/Admin/ScheduleRequest.php`, `app/Http/Controllers/Manager/ScheduleController.php`, `resources/views/schedules/{index,form}.blade.php`, `tests/Feature/Manager/ScheduleCrudTest.php`
- Modify: `routes/web.php`, `app/Models/User.php`, `app/Providers/AppServiceProvider.php`

**Skema**

```php
Schema::create('shift_schedules', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('shift_id')->constrained()->restrictOnDelete();
    $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
    $table->date('work_date');
    $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
    $table->timestamps();
    $table->unique(['user_id', 'work_date']);
    $table->index(['branch_id', 'work_date']);
});
```

**Langkah**

- [x] 2.1 Test merah `ScheduleCrudTest`: manager ops menyusun jadwal staf cabangnya → tersimpan; menyusun jadwal **staf cabang lain** → 403/validasi gagal; menyimpan dua jadwal untuk staf & tanggal sama → error validasi `Staf ini sudah punya jadwal pada tanggal tersebut.`
- [x] 2.2 Test merah: admin membuat jadwal untuk **manager** tanpa `branch_id` → tersimpan dengan `branch_id = null`; manager ops mencoba membuat jadwal manager → 403.
- [x] 2.3 Migration + model `ShiftSchedule` (relasi `user`, `shift`, `branch`, `creator`; scope `upcoming()`), tambah `User::shiftSchedules()`.
- [x] 2.4 `ScheduleRequest`: `user_id` exists, `shift_id` exists, `work_date` date `after_or_equal:today`, `branch_id` nullable|exists. Aturan `Rule::unique('shift_schedules','user_id')->where('work_date', ...)` + pesan Indonesia. Validasi silang di `withValidator`: staf wajib `branch_id`, manager wajib `branch_id = null`.
- [x] 2.5 `SchedulePolicy`: `viewAny` admin+manager ops; `create/update/delete` manager ops hanya untuk user `role = staf` di cabangnya; admin boleh untuk user `role = manager`. Daftarkan Gate `schedule.viewAny`.
- [x] 2.6 `ScheduleController`: index (filter `work_date` + `branch_id`, eager load `user`/`shift`/`branch`), create/store/edit/update/destroy; `created_by = auth()->id()`.
- [x] 2.7 Blade `schedules/index` (kolom Tanggal, Staf/Manager, Cabang, Shift, Jam, Aksi) + `form` (pilih user sesuai wewenang, shift, cabang, tanggal).
- [x] 2.8 Routes `manager/schedules` nama `schedules.*` (admin juga diizinkan lewat policy, middleware `role:admin,manager`).
- [x] 2.9 `php artisan test --filter=ScheduleCrudTest` → hijau, lalu full suite.
- [x] 2.10 Commit: `feat: jadwal shift staf dan assign manager`

**Acceptance**: satu staf satu jadwal per tanggal (unique dijaga DB + validasi); jadwal manager selalu tanpa cabang; manager ops tidak bisa menjadwalkan staf cabang lain.

---

### Task 3 — Tukar shift

**Masalah**: alur tukar shift belum ada, padahal menu `Tukar Shift` sudah ada di sidebar staf.

**Files**
- Create: migration `create_shift_swap_requests_table`, `app/Models/ShiftSwapRequest.php`, `app/Policies/ShiftSwapPolicy.php`, `app/Http/Requests/ShiftSwapRequest.php`, `app/Http/Controllers/Staff/ShiftSwapController.php`, `resources/views/shift-swaps/{index,form}.blade.php`, `tests/Feature/Manager/ShiftSwapTest.php`
- Modify: `routes/web.php`, `app/Providers/AppServiceProvider.php`

**Skema**

```php
Schema::create('shift_swap_requests', function (Blueprint $table) {
    $table->id();
    $table->foreignId('requester_schedule_id')->constrained('shift_schedules')->cascadeOnDelete();
    $table->foreignId('target_schedule_id')->constrained('shift_schedules')->cascadeOnDelete();
    $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
    $table->text('note')->nullable();
    $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('decided_at')->nullable();
    $table->timestamps();
    $table->unique(['requester_schedule_id', 'target_schedule_id']);
});
```

**Langkah**

- [x] 3.1 Test merah `ShiftSwapTest` (aturan §6.5 no.4, satu test per aturan):
  - staf cabang A mengajukan ke staf cabang B → ditolak (`Rekan tukar shift harus satu cabang.`);
  - staf mengajukan ke manager (role beda) → ditolak;
  - jadwal yang sudah lewat → ditolak (`Hanya jadwal yang akan datang.`);
  - jadwal milik sendiri → ditolak;
  - pengajuan valid → baris `menunggu` + notifikasi untuk manager ops cabang tersebut.
- [x] 3.2 Test merah approve: manager ops menyetujui → dua baris `shift_schedules` bertukar `user_id`, status `disetujui`, `decided_by` terisi, `activity_logs` mencatat `update` pada kedua baris; approve oleh manager divisi lain → 403.
- [x] 3.3 Test merah tolak: `status = ditolak` + `note` wajib; jadwal tidak berubah.
- [x] 3.4 Migration + model `ShiftSwapRequest` (`requesterSchedule()`, `targetSchedule()`, `decider()`).
- [x] 3.5 `ShiftSwapRequest` (FormRequest): `target_schedule_id` required|exists, `note` nullable|max:255; aturan silang di `withValidator` (role sama, cabang sama / divisi sama untuk manager, dua jadwal `work_date >= today`, target ≠ requester).
- [x] 3.6 `ShiftSwapPolicy`: `create` untuk pemilik `requester_schedule`; `decide` untuk manager ops (semua cabang) & admin.
- [x] 3.7 Controller staf (`/staff/shift-swaps`, middleware `staff-menu:tukar_shift`): index (pengajuan sendiri), create, store, destroy (batalkan selama `menunggu`).
- [x] 3.8 Controller keputusan (`/manager/shift-swaps`): index (pengajuan `menunggu`), approve, reject. Approve memakai `DB::transaction` + tukar `user_id` dua baris, lalu tulis notifikasi ke kedua pelaku.
- [x] 3.9 Blade `shift-swaps/index` (status badge, tombol Ajukan/Batalkan, tombol Setujui/Tolak untuk manager) + `form`.
- [x] 3.10 `php artisan test --filter=ShiftSwapTest` → hijau, lalu full suite.
- [x] 3.11 Commit: `feat: pengajuan dan persetujuan tukar shift`

**Acceptance**: tukar shift hanya antar role & cabang sama; approve benar-benar menukar `user_id`; kedua pihak dapat notifikasi; semua keputusan ter-log.

---

### Task 4 — Notifikasi in-app + export shift & jadwal

**Masalah**: `login_notifications` tidak punya `type`/`payload`, dan dua tabel baru belum bisa diexport.

**Files**
- Create: migration `add_type_payload_to_login_notifications_table`, `tests/Feature/Manager/ShiftExportTest.php`
- Modify: `app/Models/LoginNotification.php`, `config/exports.php`

**Langkah**

- [x] 4.1 Migration: `type` string(50) nullable, `payload` json nullable + index `(user_id, read_at)`; `LoginNotification` fillable + cast `payload => array`.
- [x] 4.2 Test merah `ShiftExportTest`: `/exports/shifts` header `Nama, Jam Mulai, Jam Selesai, Melewati Tengah Malam`; `/exports/schedules` header `Tanggal, Nama, Cabang, Shift, Jam Mulai, Jam Selesai`; manager ops hanya menerima jadwal staf cabangnya; staf → 403.
- [x] 4.3 Daftarkan `shifts` & `schedules` di `config/exports.php` (`ability` → `shift.viewAny` / `schedule.viewAny`, query memakai scope role aktor).
- [x] 4.4 `php artisan test --filter=ShiftExportTest` → hijau, lalu full suite.
- [x] 4.5 Commit: `feat: notifikasi shift dan export jadwal`

**Acceptance**: notifikasi membawa `type` + `payload` (dipakai header notifikasi); export dua subject berisi kolom yang dijanjikan UI dan dibatasi role.

---

### Task 5 — Seeder, menu, dan konsistensi UI

- [x] 5.1 `DatabaseSeeder`: tambah 3 shift default (`Pagi 07:00–16:00`, `Siang 11:00–20:00`, `Malam 20:00–00:00` `crosses_midnight`), tetap di dalam `WithoutModelEvents`.
- [x] 5.2 `config/menu.php`: samakan nama route (`shifts.index`, `schedules.index`, `shift-swaps.index`), tambahkan `divisions => ['operasional']` untuk Shift & Jadwal, dan entri keputusan tukar shift untuk manager ops.
- [x] 5.3 Verifikasi sidebar: admin melihat Shift & Jadwal (read-only), manager ops melihat Shift, Jadwal, Tukar Shift (approve), staf dengan menu `tukar_shift` melihat Ajukan Tukar Shift.
- [x] 5.4 `php artisan test` → hijau.
- [x] 5.5 Commit: `chore: seeder shift dan menu P2`

---

### Task 6 — Verifikasi end-to-end P2

**Files**
- Create: `tests/Feature/Manager/P2AcceptanceTest.php`

- [x] 6.1 Test alur penuh: manager ops buat shift `Pagi` → jadwalkan leader cabang A tanggal besok shift Pagi, staf cabang A tanggal besok shift Pagi → staf ajukan tukar ke leader → manager ops setujui → assert `user_id` dua baris bertukar, status `disetujui`, 2 notifikasi baru.
- [x] 6.2 Test alur admin: admin jadwalkan manager keuangan tanggal besok → `branch_id = null`, tersimpan; manager ops mencoba mengubah jadwal manager tsb → 403.
- [x] 6.3 Test guard: tukar shift lintas cabang ditolak, jadwal masa lalu ditolak, double-booking tanggal sama ditolak.
- [x] 6.4 Manual: `php artisan migrate:fresh --seed` + `php artisan serve`; login `manager.operasional@takana.test` / `password`: buat shift, susun jadwal, setujui tukar shift; cek `staf.0.1@takana.test` melihat menu yang dicentang; export shift & jadwal terbuka di Excel/LibreOffice.
- [x] 6.5 `php artisan test` → hijau (target ≥ 105 test).
- [x] 6.6 Commit: `test: verifikasi end-to-end fase P2`

---

### Task 7 — Rapikan status plan & PRD sementara

- [x] 7.1 Centang Task 1–7 di file ini.
- [x] 7.2 Tambah catatan implementasi bila ada penyimpangan (mis. nama route, kolom tambahan).

**Catatan implementasi:** nama route mengikuti kontrak plan tanpa prefix (`shifts.*`, `schedules.*`, `shift-swaps.*`). Index unik swap memakai nama eksplisit `swap_req_unique` karena batas identifier MySQL 64 karakter. Approval swap memakai user sementara di dalam `DB::transaction` agar unique `(user_id, work_date)` tetap aman; update final tetap dicatat di `activity_logs`. `ScheduleRequest` ditempatkan di namespace `Admin` sesuai file map plan.
- [x] 7.3 Commit: `docs: catat progres P2`

---

### Task 8 — Tutup fase: dokumentasi + PR

- [x] 8.1 Update tabel status PRD (§8.1): P2 `selesai`, P3 `berikutnya`.
- [x] 8.2 Update `README.md`: daftar fitur Shift & Jadwal, akun demo (`manager.operasional@takana.test`, `staf.0.1@takana.test`).
- [x] 8.3 `php artisan test` sekali lagi; simpan output akhir untuk deskripsi PR.
- [x] 8.4 Push `feature/p2-shift-jadwal` dan buka PR ke `dev`:

```bash
git push -u origin feature/p2-shift-jadwal
gh pr create --base dev --head feature/p2-shift-jadwal \
  --title "feat: P2 shift & jadwal" \
  --body "Shift, jadwal staf, assign manager, tukar shift + notifikasi, export, middleware staff-menu. Semua test hijau."
```

---

## 6. Definition of Done P2

1. `php artisan test` hijau seluruhnya (target ≥ 105 test), termasuk 6 file test baru.
2. Manager ops CRUD shift lewat UI; admin & staf tidak bisa create/update/delete shift.
3. Jadwal staf: unique `(user_id, work_date)` ditegakkan DB + validasi; manager ops hanya untuk staf cabangnya; jadwal manager selalu `branch_id = null`.
4. Tukar shift: lintas cabang/role/divisi, jadwal masa lalu, dan tukar dengan diri sendiri ditolak; approve menukar `user_id` dua baris dalam satu transaksi.
5. Notifikasi in-app terkirim ke kedua pelaku tukar shift (`type` + `payload` terisi).
6. Export `shifts` & `schedules` tersedia, isi kolom sesuai, role terbatas 403.
7. Middleware `staff-menu` menolak 403 untuk staf tanpa menu, bukan hanya menyembunyikan sidebar.
8. Create/update/delete shift, jadwal, dan keputusan tukar shift tercatat di `activity_logs`; seeder tidak menghasilkan log.
9. Sidebar tidak memuat `href="#"`; semua item yang tampil menuju route yang ada.
10. PR P2 merged ke `dev`; status PRD & README diperbarui.

---

## 7. Risiko & Catatan

- **Route naming**: P0/P1 memakai nama tanpa prefix (`branches.index`, bukan `admin.branches.index`). Jangan "membetulkan" test dengan mengganti nama route; yang salah adalah `config/menu.php`. Untuk shift/jadwal, ikuti pola sama: `shifts.index`, `schedules.index`, `shift-swaps.index`.
- **Admin hanya melihat shift** (matriks §2.3: kolom Mgr Ops = penuh, Admin = lihat). Jangan tambahkan ability create/update "biar konsisten".
- **Tukar shift manager**: PRD mensyaratkan divisi sama. Karena `shift_schedules.branch_id` manager null, aturan "cabang sama" diganti "divisi sama + sama-sama `branch_id` null".
- **Unique `(user_id, work_date)` + swap**: pertukaran `user_id` tidak boleh memicu pelanggaran unique. Tukar dalam satu transaksi dengan urutan: set `requester_schedule.user_id = target_user` setelah `target_schedule.user_id` dipindah ke tabel sementara (atau pakai `DB::transaction` + update dua arah lewat `CASE`), lalu assert di test.
- **`crosses_midnight`**: hanya penanda; perhitungan jendela check-in/out baru dipakai di P3. Jangan hitung presensi di P2.
- **Seeder** wajib tetap `WithoutModelEvents`, kalau tidak `ActivityLogTest` gagal karena hitungan log.
- **`login_notifications` dipakai bersama**: jangan hapus kolom `role`; notifikasi login lama harus tetap jalan.

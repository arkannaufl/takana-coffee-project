# P10 — Log aktivitas — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` atau `superpowers:executing-plans` untuk mengeksekusi plan ini task-by-task. Setiap langkah memakai checkbox (`- [x]`) untuk tracking.
>
> **Status awal**: P9 (SOP & resep) selesai penuh dan ter-push ke `dev` = `3bf3112`, sinkron `origin/dev` (`git ls-remote` sudah diverifikasi); `origin/prod` masih `b54ef3e` (merge ke prod di luar P10). Suite saat ini: **534 tests, 533 passed, 1 skipped, 2594 assertions**. Working tree bersih; semua task dikerjakan langsung di `dev`, tanpa checkout branch baru.
>
> **Cara pakai**: kerjakan Task 1–8 berurutan. Setiap task wajib TDD (test merah → implementasi minimal → hijau), lalu commit sendiri. Jangan lompat task. Full suite hijau sebelum commit; `pint` hanya pada file berubah; bila Blade/JS berubah wajib `npm run build`.

**Goal:** Membangun modul **log aktivitas** (PRD FR-14) di atas fondasi yang sudah ada sejak P0 (`activity_logs`, trait `LogsActivity`, `ActivityLog::scopeVisibleTo`/`forUser`). Hasil akhir: satu halaman daftar jejak perubahan yang bisa difilter **tanggal / pengguna / model**, satu halaman detail berisi **diff lama → baru per kolom**, dan export XLSX. Admin melihat baris **semua pengguna**; role lain hanya barisnya sendiri. Halaman ini **baca saja**: tidak ada route create/update/delete untuk log, karena log ditulis oleh trait di model, bukan oleh pengguna.

**Architecture:** Tidak ada tabel baru dan tidak ada kolom baru — hanya satu migrasi penambah indeks (`user_id`+`created_at`, `created_at`) karena daftar selalu difilter per pengguna dan diurutkan per waktu. Satu kelas baca `ActivityQuery` menjadi satu-satunya penulis query daftar (filter layar + kolom export), meniru `SopQuery`/`EvaluationQuery`; controller dan Blade tidak menulis query sendiri. Wewenang ditegakkan di `ActivityLogPolicy` + gate `activity.*` + middleware `role:` (Blade hanya menyembunyikan), dan cakupan baris ditegakkan sekali di `ActivityQuery` lewat `ActivityLog::visibleTo($user)` — bukan di view, bukan di controller per halaman. Checklist menu staf (`log_aktivitas`) tetap ditegakkan middleware `staff-menu:log_aktivitas` yang sudah ada sejak P0 (`EnsureStaffMenu` hanya menolak role `staf`). Terakhir, fase ini menutup celah FR-14.1 dengan menambahkan trait `LogsActivity` ke model transaksi yang belum memakainya (pemakaian stok, tukar shift, keputusan pembelian) — lihat Ruling 4.

**Tech Stack:** Laravel 13, PHP 8.4, MySQL (test: SQLite `:memory:`), Blade + Tailwind 4 via Vite, Pest 5, OpenSpout, tanpa JS baru dan tanpa `localStorage`.

**Spec:** `prd_development_takana-coffee-project.md` §2.2, §2.3, §3.3, §6.14 (FR-14), §8.1–§8.2, §10 butir 5; `docs/superpowers/specs/2026-12-19-takana-operational-system-design.md` §8.5, §9 (matriks), §10 (fase P10); plan P9 (`docs/superpowers/plans/2026-12-23-p9-sop-resep.md`) sebagai pola fase terakhir.

## Sumber acuan

- **FR-14 verbatim** (PRD §6.14, baris 269–272):
  1. "Setiap create/update/delete pada tabel master & transaksi menulis satu baris `activity_logs` dengan `old_values`/`new_values` (hanya kolom yang berubah), pelaku, dan IP."
  2. "Admin melihat semua user; role lain hanya barisnya sendiri."
  3. "Filter tanggal/user/model + export xlsx."
- **§2.3 matriks** (baris 66): `| Log aktivitas | semua user | diri sendiri | diri sendiri | diri sendiri | diri sendiri | diri sendiri | diri sendiri |` — **tanpa** tanda `*` pada kolom leader/staf.
- **§2.2 checklist menu staf** (baris 42–44) verbatim: "Saat manager ops membuat akun staf, ia mencentang menu yang boleh diakses: `pemakaian_stok`, `pengajuan_pembelian`, `tukar_shift`, `log_aktivitas`, dan `penilaian_karyawan` (hanya muncul kalau staf ditandai leader). Menu tidak dicentang = tidak dirender di sidebar **dan** ditolak middleware, bukan disembunyikan saja."
- **design doc §8.5** (baris 78) verbatim: "`activity_logs` — user_id, action, subject_type, subject_id, description, old_values JSON, new_values JSON, ip, created_at. Satu baris per perubahan. Admin lihat semua; role lain hanya `user_id = dirinya`."
- **design doc §10** (baris 199) verbatim: "**P10 Log aktivitas** — halaman admin semua user, versi diri sendiri untuk role lain, diff nilai lama→baru."
- **PRD §8.2** (baris 364) verbatim: "**P10 — Log aktivitas** *(berikutnya)*  Halaman log: admin semua user, role lain dirinya sendiri, diff lama→baru, filter + export."
- **PRD §3.3** (baris 90) verbatim: "Tabel baru ditambah tanpa export dan tanpa activity log." — daftar kondisi gagal yang harus dicegah.
- **PRD §10** (baris 437) verbatim: "Tidak ada satu pun perubahan data tanpa jejak di activity log." — definisi selesai level produk.
- **PRD §8.1** (baris 320–321): baris status P9 dan baris "Porting UI" menyebut "sisa P10–P12" — keduanya wajib diperbarui di Task 8.
- Reuse P0–P9: `ActivityLog` + `scopeVisibleTo`/`forUser` (baris 23/32), trait `LogsActivity`, pola `Gate::define` di `AppServiceProvider` (blok `sop.*` baris 103-108 sebagai tetangga penempatan), `config/menu.php` + `partials/sidebar.blade.php` (ikon `list` sudah ada), `config/exports.php` + `ExportController` (`Gate::authorize($entry['ability'])`, filename `{subject}-Ymd-His.xlsx`), komponen `x-ui.breadcrumb`/`x-ui.form-input`/`x-ui.select`, pola filter tanggal `stock/movements.blade.php` (`from`/`to`), pola `SopQuery::build()`+`columns()`, helper test `readXlsxRows()`.

## Goal yang dapat dilakukan lewat UI

1. Admin membuka **Log Aktivitas** dari sidebar dan melihat daftar jejak perubahan **seluruh pengguna**, terbaru di atas, tiap baris memuat waktu, pelaku, aksi, model, deskripsi, dan IP.
2. Admin memfilter daftar dengan rentang tanggal (`from`/`to`), pengguna, dan model (mis. "Barang") — daftar menyusut sesuai filter, dan filter bertahan saat pindah halaman (pagination).
3. Admin menekan "Detail" pada satu baris dan melihat tabel **Kolom | Sebelum | Sesudah**; baris `create` hanya punya "Sesudah", baris `delete` hanya punya "Sebelum".
4. Manager (divisi apa pun) membuka halaman yang sama dan **hanya** melihat baris miliknya sendiri; filter pengguna tidak dirender.
5. Staf yang checklist `log_aktivitas`-nya dicentang manager ops melihat baris miliknya sendiri; staf yang tidak dicentang tidak melihat tautan di sidebar **dan** ditolak middleware (403) saat memanggil URL langsung.
6. Admin compro tidak melihat menu dan mendapat 403 pada daftar maupun detail (Ruling 3).
7. Admin menekan "Export XLSX" dan mendapat file yang barisnya identik dengan yang tampil di layar (filter sama), berisi waktu, pelaku, peran, aksi, model, ID model, deskripsi, IP, dan ringkasan perubahan.
8. Setelah fase ini, membuat pemakaian stok, mengajukan/menyetujui tukar shift, dan membuat keputusan pembelian **ikut meninggalkan jejak** di `activity_logs` — sebelum P10 tiga tabel transaksi itu tidak tercatat sama sekali (Ruling 4).

## Kondisi saat ini — hasil penelitian

Sudah tersedia dan dipakai ulang:

| Bagian | Bukti |
|---|---|
| Skema `activity_logs` | migration `2026_12_19_000400_create_activity_logs_table.php` — `user_id` FK nullable `nullOnDelete`, `action`, `subject_type`/`subject_id` nullable, `description` text, `old_values`/`new_values` JSON, `ip`, `created_at` `useCurrent`, index `[subject_type, subject_id]` |
| Model & cakupan baris | `app/Models/ActivityLog.php` — `$timestamps = false`, cast JSON, `scopeVisibleTo()` baris 23 (admin semua, lain `user_id = dirinya`), `forUser()` baris 32; **belum ada** relasi `user()` |
| Penulis log | `app/Models/Concerns/LogsActivity.php` — hook created/updated/deleted, buang `created_at/updated_at/password/remember_token`, `description` = `class_basename` + dibuat/diperbarui/dihapus, `ip` = `request()->ip()`; 17 model memakainya |
| Acuan wewenang | PRD §2.2/§2.3 + design §8.5/§10 — verbatim di atas |
| Pola policy + gate | `app/Policies/EmployeeEvaluationPolicy.php`, `app/Policies/SopDocumentPolicy.php`; blok gate di `app/Providers/AppServiceProvider.php:103-108` |
| Pola query + kolom export | `app/Support/SopQuery.php` (`build()`+`columns()`), subject `sop` di `config/exports.php:344-348` |
| Pola middleware checklist | `app/Http/Middleware/EnsureStaffMenu.php` (non-staf lolos), `app/Enums/StaffMenu.php` sudah punya `LogAktivitas` = `log_aktivitas`, entri menu staf `config/menu.php:53` |
| Pola halaman & filter | `resources/views/sop/index.blade.php` (breadcrumb, header + tombol, form GET, tabel, empty state), `resources/views/stock/movements.blade.php` (filter `from`/`to`) |
| Komponen form | `resources/views/components/ui/{select,form-input,breadcrumb}.blade.php` |
| Export generik | `app/Http/Controllers/Exports/ExportController.php` + `app/Support/ExcelExport.php`; test membaca file dengan `readXlsxRows()` (`tests/Pest.php:57-77`) |
| Fondasi test log | `tests/Feature/Foundation/ActivityLogTest.php`, `tests/Feature/Admin/ActivityLogTest.php` (4 test, termasuk "update tanpa perubahan tidak menulis log") |
| Whitelist menu | `tests/Feature/Cash/CashMenuTest.php::menuRoutesBelumAda()` = 4 entri, `toHaveCount(4)` di `CashMenuTest:143` **dan** `SopMenuTest:68` — P10 **wajib menyusutkan** jadi 3 (lihat Task 4) |

Gap yang wajib dibereskan:

| ID | Gap | Dampak | Task |
|---|---|---|---|
| B1 | Tidak ada satu pun route/controller/view log aktivitas (`grep activity routes/web.php` → nol) | FR-14.2/§10 P10 tidak terpenuhi | T3 |
| B2 | Tidak ada `ActivityQuery` (filter tanggal/user/model + kolom export) | Setiap halaman menulis query sendiri; export bisa beda dengan layar | T1 |
| B3 | `ActivityLog` belum punya relasi `user()`, label model, label aksi, dan helper diff | Daftar tidak bisa menampilkan nama pelaku; detail tidak bisa menyusun lama→baru | T1 |
| B4 | Tidak ada indeks `user_id`/`created_at` | Filter "diri sendiri" + urutan waktu memindai seluruh tabel | T1 |
| B5 | Tidak ada policy/gate `activity.*` | Cakupan "admin semua / lain diri sendiri" hanya bisa bocor lewat controller | T2 |
| B6 | Tidak ada halaman daftar & detail diff | Inti FR-14 belum ada | T3 |
| B7 | Tidak ada entri menu untuk admin & manager; entri staf menunjuk route yang belum ada | Fitur tak terjangkau; whitelist menu tetap 4 | T4 |
| B8 | Tidak ada export XLSX log | FR-14.3 belum terpenuhi | T5 |
| B9 | 8 model tanpa trait `LogsActivity`; 3 di antaranya transaksi nyata (`StockUsage`, `ShiftSwapRequest`, `PurchaseDecision`) | FR-14.1 & §10 butir 5 "tidak ada perubahan data tanpa jejak" bolong | T6 |
| B10 | Belum ada acceptance end-to-end lintas role | Alur tidak terbukti satu tarikan | T7 |

---

### Task 1 — Query, label, dan helper diff

**Masalah:** data log sudah terkumpul, tetapi belum ada satu pintu untuk membacanya (filter + kolom export), belum ada label manusiawi (nama model, aksi, nama kolom), belum ada perhitungan diff, dan filter per pengguna belum terindeks.

**Files:**

- Create: `app/Support/ActivityQuery.php`, `database/migrations/2026_12_23_000300_add_indexes_to_activity_logs_table.php`, `tests/Feature/Activity/ActivityQueryTest.php`.
- Modify: `app/Models/ActivityLog.php` (relasi + label + diff).

**Interfaces:**

- Migration `add_indexes_to_activity_logs_table`: `index(['user_id', 'created_at'])` dan `index(['created_at'])`; `down()` menghapus keduanya. Tidak menyentuh kolom mana pun.
- `ActivityLog`:
  - `user(): BelongsTo` → `belongsTo(User::class, 'user_id')` (nama pelaku; nullable karena FK `nullOnDelete`).
  - `subjectLabels(): array<string,string>` — peta FQCN → label Indonesia untuk model yang muncul di `activity_logs`: `Attendance` Presensi, `Branch` Cabang, `BranchItemStock` Stok Minimum Cabang, `CashAccount` Akun Kas, `CashTransaction` Transaksi Kas, `EmployeeEvaluation` Penilaian Karyawan, `ExpenseCategory` Kategori Pengeluaran, `Item` Barang, `LeaveBalance` Saldo Cuti, `LeaveRequest` Cuti & Izin, `PurchaseDecision` Keputusan Pembelian, `PurchaseRequest` Pengajuan Pembelian, `Setting` Pengaturan, `Shift` Shift, `ShiftSchedule` Jadwal Staf, `SopDocument` SOP & Resep, `StockMovement` Pergerakan Stok, `StockTransfer` Transfer Stok, `StockUsage` Pemakaian Stok, `ShiftSwapRequest` Tukar Shift, `User` Pengguna. `Setting` ikut dipetakan walau modelnya tidak memakai trait, karena baris `Setting` bisa muncul dari penulisan manual lama.
  - `subjectLabel(): string` — `subjectLabels()[$this->subject_type] ?? Str::headline(class_basename($this->subject_type ?? ''))`; `subject_type` null → `-`.
  - `actionLabels(): array<string,string>` = `create` Dibuat, `update` Diperbarui, `delete` Dihapus, `receive` Diterima; `actionLabel(): string` dengan fallback `Str::ucfirst($this->action)`.
  - `fieldLabel(string $key): string` — peta kecil kolom umum (`name` Nama, `address` Alamat, `is_active` Aktif, `role` Peran, `division` Divisi, `branch_id` Cabang, `status` Status, `qty` Qty, `total` Total, `amount` Nominal, `note` Catatan, `package_price` Harga Kemasan, `unit_price` Harga Satuan, `min_stock` Stok Minimal, `title` Judul, `body` Isi) dengan fallback `str_replace('_', ' ', $key)`.
  - `changes(): array<int,array{field:string,before:string,after:string}>` — gabungan kunci `old_values` ∪ `new_values` (urut `ksort`), tiap entri `field` = `fieldLabel()`, `before`/`after` = `formatValue()`; `old_values`/`new_values` null diperlakukan sebagai array kosong.
  - `changesSummary(): string` — `implode('; ', ["{$field}: {$before} -> {$after}", ...])`, string kosong bila tidak ada perubahan.
  - `formatValue(mixed $value): string` (static) — `null` → `—`; `bool` → `Ya`/`Tidak`; `array` → `json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)`; selain itu `(string) $value`.
- `ActivityQuery` (final class, semua static):
  - `build(Request $request, ?User $user = null): Builder` — `$user ??= $request->user()`; mulai dari `ActivityLog::query()->visibleTo($user)->with('user')`; filter:
    - `from` — bila `Carbon::hasFormat($value, 'Y-m-d')` → `whereDate('created_at', '>=', $value)`.
    - `to` — sama dengan `<=`.
    - `user_id` — **hanya** bila `$user->role === 'admin'` dan `$request->integer('user_id') > 0`.
    - `subject_type` — hanya bila nilainya salah satu kunci `ActivityLog::subjectLabels()`.
    - urut `orderByDesc('created_at')->orderByDesc('id')`.
  - `columns(): array<string, callable(ActivityLog): string>` — `Waktu` (`Y-m-d H:i:s`), `Pengguna` (`user?->name ?? '-'`), `Peran` (`roleLabel()` pelaku, `-` bila null), `Aksi` (`actionLabel()`), `Model` (`subjectLabel()`), `ID Model` (`subject_id ?? '-'`), `Deskripsi` (`description`), `IP` (`ip`), `Perubahan` (`changesSummary()`).
  - `filters(Request $request, User $user): array` — nilai filter yang benar-benar dipakai (`from`, `to`, `user_id` hanya admin, `subject_type`) untuk mengisi form dan link export.
  - `users(): array<int,string>` — `User::query()->orderBy('name')->pluck('name', 'id')->all()` (opsi filter pengguna, hanya dirender untuk admin).

**Langkah:**

- [x] 1.1 Tulis `ActivityQueryTest`: (a) indeks ada: `Schema::getIndexes('activity_logs')` (Laravel 13, `Builder::getIndexes` ada di baris 419 vendor) memuat indeks `['user_id','created_at']` dan `['created_at']`; (b) `subjectLabel()` mengembalikan `Barang` untuk `Item::class` dan `Str::headline` untuk kelas tak dikenal; (c) `actionLabel()`: `create`→`Dibuat`, `update`→`Diperbarui`, `delete`→`Dihapus`, `receive`→`Diterima`, nilai liar → `ucfirst`; (d) `changes()` pada log update menghasilkan satu entri per kolom yang berubah dengan `before`/`after` benar, `bool` jadi `Ya`/`Tidak`, `null` jadi `—`; log `create` → `before` = `—`; log `delete` → `after` = `—`; (e) `build()` untuk admin memuat baris semua pengguna, untuk staf/manager hanya baris sendiri walaupun `?user_id=` pengguna lain dikirim; (f) filter `from`/`to` menyaring per tanggal (pakai `created_at` eksplisit), `subject_type` menyaring per model, `subject_type` liar diabaikan; (g) urutan terbaru dulu (`created_at` desc, `id` desc); (h) `columns()` menghasilkan 9 header sesuai daftar dan `Pengguna` = nama pelaku, `Peran` = label role.
- [x] 1.2 Jalankan `php artisan test --filter='ActivityQueryTest'`; expected **RED**.
- [x] 1.3 Buat migration + ubah `ActivityLog` + buat `ActivityQuery`.
- [x] 1.4 Jalankan ulang; expected **PASS**. Full suite + `vendor/laravel/pint/builds/pint` pada file yang berubah.
- [x] 1.5 Commit `feat: tambah query dan helper log aktivitas`.

**Acceptance:** satu kelas menjadi satu-satunya pembaca daftar log; cakupan "admin semua / lain diri sendiri" tidak bisa dilewati lewat parameter request; diff lama→baru terbentuk tanpa menyentuh view.

---

### Task 2 — Wewenang: policy + gate

**Masalah:** belum ada penjagaan server-side; cakupan baris baru ditegakkan di query, belum ada keputusan eksplisit siapa boleh membuka halaman dan siapa boleh export.

**Files:**

- Create: `app/Policies/ActivityLogPolicy.php`, `tests/Feature/Activity/ActivityPolicyTest.php`.
- Modify: `app/Providers/AppServiceProvider.php` (blok gate baru tepat setelah blok `sop.*`).

**Interfaces:**

- `ActivityLogPolicy`:
  - `viewAny(User $user): bool` — `admin` **true**, `manager` **true**, `staf` **true** (checklist menu ditegakkan middleware `staff-menu:log_aktivitas`, bukan policy — satu sumber kebenaran per aturan), `admin_compro` **false** (Ruling 3).
  - `view(User $user, ActivityLog $log): bool` — `admin` **true**; `manager`/`staf` → `$log->user_id === $user->id`; role lain **false**.
  - `export(User $user): bool` — **hanya admin** (Ruling 2).
  - Tidak ada method `create`/`update`/`delete`: log tidak boleh dikelola siapa pun.
- Gate di `AppServiceProvider`:
  - `activity.viewAny` → `[ActivityLogPolicy::class, 'viewAny']`
  - `activity.view` → `[ActivityLogPolicy::class, 'view']`
  - `activity.export` → `[ActivityLogPolicy::class, 'export']`

**Langkah:**

- [x] 2.1 Tulis `ActivityPolicyTest` matriks lengkap dengan `Gate::forUser($user)->allows(...)`: `viewAny` (admin true, manager keuangan/purchasing/operasional true, staf dengan checklist `log_aktivitas` true, staf tanpa checklist true **di level policy** — penolakan terjadi di middleware dan diuji di `ActivityPageTest`, admin_compro false); `view` (admin membuka baris siapa pun true; manager/staf membuka barisnya sendiri true; manager/staf membuka baris orang lain false; admin_compro false); `export` (admin true; manager, staf, admin_compro false); dan buktikan gate `activity.create`/`activity.update`/`activity.delete` **tidak terdefinisi** (`Gate::has(...)` false) supaya tidak ada jalan mengelola log.
- [x] 2.2 Jalankan `php artisan test --filter='ActivityPolicyTest'`; expected **RED** (gate belum ada).
- [x] 2.3 Buat policy + gate.
- [x] 2.4 Jalankan ulang; expected **PASS**. Full suite + Pint.
- [x] 2.5 Commit `feat: tambah wewenang log aktivitas`.

**Acceptance:** wewenang diuji per role di level gate (bukan hanya Blade); export terkunci ke admin; tidak ada gate kelola log.

**Ruling 1 — checklist `log_aktivitas` tetap berlaku untuk staf.** PRD §2.2 menyebut `log_aktivitas` eksplisit sebagai salah satu menu yang dicentang manager ops, `StaffMenu::LogAktivitas` sudah ada sejak P0, dan `config/menu.php:53` sudah memakai key `menu`. Matriks §2.3 baris log tidak menulis tanda `*`, tetapi §2.2 lebih spesifik dan lebih dulu diimplementasikan. Konsekuensi: route log memakai middleware `staff-menu:log_aktivitas` (staf tanpa checklist → 403, menu tidak dirender), sementara admin & manager lolos tanpa syarat. Bila owner ingin staf selalu bisa membuka log sendiri, itu perubahan PRD §2.2 + hapus key `menu` + hapus middleware, bukan tambalan di controller.

**Ruling 2 — export hanya admin.** FR-14.3 menyebut export tanpa pembatasan role, tetapi matriks §2.3 tidak menulis "lihat + export" untuk role mana pun (bandingkan baris "Rekap presensi" yang menulis eksplisit), dan preseden terdekat — audit 12 bulan (P7) — memberi halaman ke admin + manager keuangan tetapi **export khusus admin**. Log adalah jejak audit, jadi export disediakan untuk auditor (admin); manager & staf tetap bisa memfilter di layar. Bila owner ingin manager mengekspor barisnya sendiri, tambahkan `export` untuk manager + test baru.

**Ruling 3 — admin compro tidak diberi akses.** Matriks §2.3 menulis "diri sendiri" di kolom compro, tetapi FR-15.3 dan §3.1 membatasi admin compro hanya ke `/compro/*` + profil sendiri. P10 memilih pembatasan itu: policy `false`, tanpa entri menu. Bila P11 membutuhkan halaman log di area compro, itu penambahan policy + route + test tersendiri.

---

### Task 3 — Halaman daftar + detail diff

**Masalah:** aturan sudah ada, tetapi belum ada jalan membacanya.

**Files:**

- Create: `app/Http/Controllers/Activity/ActivityLogController.php` (metode `index`, `show`), `resources/views/activity/index.blade.php`, `resources/views/activity/show.blade.php`, `tests/Feature/Activity/ActivityPageTest.php`.
- Modify: `routes/web.php` (blok baru tepat setelah blok SOP, sebelum `manager/schedules`).

**Interfaces:**

- Route (middleware `['role:admin,manager,staf', 'staff-menu:log_aktivitas']` — middleware kedua hanya menolak `staf`, lihat `EnsureStaffMenu`):
  - `GET activity` → `activity.index`
  - `GET activity/{activityLog}` → `activity.show`
  - Tidak ada route create/edit/update/delete.
- `index(Request $request): View` — `Gate::authorize('activity.viewAny')`; kirim `logs` (`ActivityQuery::build($request)->paginate(20)->withQueryString()`), `filters` (`ActivityQuery::filters($request, $request->user())`), dan `users` (`ActivityQuery::users()` — dirender hanya untuk admin).
- `show(ActivityLog $activityLog): View` — `Gate::authorize('activity.view', $activityLog)`; kirim `log` (`$activityLog->load('user')`).
- View `index.blade.php` mengikuti gaya `sop/index.blade.php`:
  - breadcrumb `Beranda` → `Log Aktivitas`; judul "Log Aktivitas"; keterangan "Jejak perubahan data. Admin melihat semua pengguna; pengguna lain hanya melihat jejaknya sendiri."
  - Form filter GET: `x-ui.form-input` `type="date"` untuk `from` dan `to` (label "Dari tanggal"/"Sampai tanggal"), `x-ui.select` `subject_type` (opsi `'' => 'Semua model'` + `ActivityLog::subjectLabels()`), dan `x-ui.select` `user_id` **hanya** di dalam `@if (auth()->user()->role === 'admin')` (opsi `'' => 'Semua pengguna'` + `ActivityQuery::users()`); tombol "Filter" + tautan "Reset".
  - Tabel `Waktu | Pengguna | Aksi | Model | Deskripsi | IP | Aksi`; badge aksi: `Dibuat` hijau, `Diperbarui` kuning, `Dihapus` merah, `Diterima` biru (fallback abu); kolom terakhir tautan "Detail" ke `activity.show`; empty state "Belum ada aktivitas pada filter ini."
  - Pagination `{{ $logs->links() }}`.
- View `show.blade.php`:
  - breadcrumb `Beranda` → `Log Aktivitas` (tautan `activity.index`) → `Detail`.
  - Kartu meta: pelaku (`user?->name ?? '-'`) + peran, waktu (`created_at` `Y-m-d H:i:s`), aksi (badge + `actionLabel()`), model (`subjectLabel()` + `#subject_id`), IP, deskripsi.
  - Tabel diff `Kolom | Sebelum | Sesudah` dari `$log->changes()`; nilai dirender `e()` dengan `whitespace-pre-line`; bila `changes()` kosong tampil "Tidak ada nilai yang tercatat."; tautan "Kembali".
- Tidak ada JS baru; tidak ada `localStorage`.

**Langkah:**

- [x] 3.1 Tulis `ActivityPageTest` (helper lokal: `activityLog()` membuat baris `ActivityLog::create([...])` untuk dua pengguna berbeda; `activityAdmin()`, `activityManager($division)`, `activityStaf($menus)`, `activityCompro()`): (a) admin `GET activity.index` 200 dan melihat baris milik dua pengguna berbeda; (b) manager keuangan/purchasing/operasional 200, `viewData('logs')->total()` = jumlah baris miliknya sendiri, dan HTML **tidak** memuat `user_id` select (`assertDontSee('Semua pengguna')`); (c) manager mengirim `?user_id=<orang lain>` → tetap hanya barisnya sendiri; (d) staf dengan `staff_menus = ['log_aktivitas']` 200; staf tanpa checklist 403; admin_compro 403; (e) filter `from`/`to` mempersempit `total()`, filter `subject_type=App\Models\Item` hanya memuat baris model itu; (f) admin membuka `activity.show` baris orang lain 200 dan melihat `Sebelum`/`Sesudah` serta nilai lama & baru; manager membuka baris orang lain 403, barisnya sendiri 200; (g) log `create` hanya menampilkan "Sesudah" (nilai lama `—`), log `delete` hanya "Sebelum"; (h) `detail` tautan dirender di daftar admin (`route('activity.show', $log)`).
- [x] 3.2 Jalankan `php artisan test --filter='ActivityPageTest'`; expected **RED**.
- [x] 3.3 Buat controller + 2 view + route (`php artisan route:list --name=activity` untuk memastikan hanya 2 route).
- [x] 3.4 Jalankan ulang; expected **PASS**. Full suite + Pint + `npm run build` (Blade berubah).
- [x] 3.5 Commit `feat: tambah halaman log aktivitas dan diff perubahan`.

**Acceptance:** admin melihat semua pengguna dari server (bukan cuma menu), role lain hanya barisnya sendiri walaupun memaksa parameter; detail menampilkan lama→baru per kolom; tidak ada jalan mengelola log.

---

### Task 4 — Menu sidebar + whitelist menyusut

**Masalah:** admin & manager belum punya pintu masuk; entri staf menunjuk `staff.activity.index` yang tidak pernah ada (satu-satunya dua referensi: `config/menu.php:53` dan whitelist `CashMenuTest:36` — sudah dicek, tidak ada referensi lain), dan route baru membuat whitelist "menu belum ada" harus menyusut.

**Files:**

- Modify: `config/menu.php` (entri admin+manager di grup Operasional; entri staf di grup Menu Staf diarahkan ke `activity.index`), `tests/Feature/Cash/CashMenuTest.php` (hapus `staff.activity.index` dari `menuRoutesBelumAda()`, `toHaveCount(4)` → `toHaveCount(3)`), `tests/Feature/Sop/SopMenuTest.php` (`toHaveCount(4)` → `toHaveCount(3)`).
- Create: `tests/Feature/Activity/ActivityMenuTest.php`.

**Interfaces:**

- `config/menu.php` grup **Operasional**, tepat setelah entri `SOP & Resep`: `['label' => 'Log Aktivitas', 'route' => 'activity.index', 'icon' => 'list', 'roles' => ['admin', 'manager']]` — tanpa `divisions`, sehingga **semua** manager (operasional, keuangan, purchasing) melihatnya; tanpa key `menu` (bukan checklist, karena admin/manager tak punya checklist).
- Entri grup **Menu Staf** yang sudah ada: `route` diganti `staff.activity.index` → `activity.index`; `roles: ['staf']` dan `menu => StaffMenu::LogAktivitas->value` tetap (Ruling 1).
- Whitelist `menuRoutesBelumAda()` menjadi **3** entri: `staff.shift-swaps.index` (sudah usang sebelum P10 — route sebenarnya `shift-swaps.index`; **tidak** disentuh di fase ini), `compro.profile.edit`, `compro.posts.index`.

**Langkah:**

- [x] 4.1 Tulis `ActivityMenuTest`: `Route::has('activity.index')` dan `Route::has('activity.show')` true; admin melihat tautan "Log Aktivitas" dengan URL `route('activity.index')` tanpa label "Segera hadir"; manager keuangan, purchasing, dan operasional ketiganya melihatnya; staf dengan `staff_menus = ['log_aktivitas']` melihatnya; staf tanpa checklist **tidak** melihatnya; admin_compro tidak melihatnya; `expect(menuRoutesBelumAda())->toHaveCount(3)`.
- [x] 4.2 Jalankan `php artisan test --filter='ActivityMenuTest|CashMenuTest|SopMenuTest'`; expected **RED** pada test baru dan pada dua assertion `toHaveCount` lama (bukti whitelist memang harus berubah).
- [x] 4.3 Ubah `config/menu.php` + dua file test lama.
- [x] 4.4 Jalankan ulang; expected **PASS**. Full suite + Pint.
- [x] 4.5 Commit `feat: tambah menu log aktivitas`.

**Acceptance:** admin & semua manager mencapai halaman dari sidebar; staf hanya bila dicentang; tidak ada tautan mati; whitelist menyusut 4 → 3 tanpa menambah entri baru.

---

### Task 5 — Export XLSX log aktivitas

**Masalah:** FR-14.3 menuntut export xlsx; belum ada subject export.

**Files:**

- Modify: `config/exports.php` (subject `activity`), `resources/views/activity/index.blade.php` (tombol di dalam `@can('activity.export')`).
- Create: `tests/Feature/Activity/ActivityExportTest.php`.

**Interfaces:**

- Subject `activity`: `ability => 'activity.export'`, `columns => ActivityQuery::columns()`, `query => fn () => ActivityQuery::build(request())` — **tanpa** `paginate()`; baris otomatis mengikuti cakupan `visibleTo()` sehingga admin mengunduh semua baris dan role lain tidak pernah bisa mengunduh baris orang lain (bukan hanya tombolnya hilang — gate menolak lebih dulu).
- Tombol di index: `route('exports.download', array_filter(['subject' => 'activity'] + $filters, fn ($value) => $value !== ''))` — pola `sop/index.blade.php`.
- Filter export = filter layar karena `ActivityQuery::build(request())` membaca request yang sama.

**Langkah:**

- [x] 5.1 Tulis `ActivityExportTest` memakai `readXlsxRows()`: admin `GET exports/download?subject=activity` → 200, header persis `Waktu, Pengguna, Peran, Aksi, Model, ID Model, Deskripsi, IP, Perubahan`; jumlah baris = 1 + jumlah log; nilai kolom `Aksi`/`Model` = label Indonesia; kolom `Perubahan` memuat `kolom: lama -> baru`; filter `subject_type`/`from`/`to` mempersempit isi file; manager, staf (walau berchecklist), dan admin_compro → 403; tombol "Export XLSX" tidak dirender untuk manager & staf (halaman mereka 200).
- [x] 5.2 Jalankan `php artisan test --filter='ActivityExportTest'`; expected **RED**.
- [x] 5.3 Tambah subject export + tombol.
- [x] 5.4 Jalankan ulang; expected **PASS**. Full suite + Pint + `npm run build`.
- [x] 5.5 Commit `feat: tambah export log aktivitas`.

**Acceptance:** XLSX hanya untuk admin (Ruling 2); isi file = isi layar dengan filter sama; label memakai bahasa Indonesia, bukan nama kelas.

---

### Task 6 — Tutup celah jejak log pada model transaksi

**Masalah:** FR-14.1 menuntut setiap create/update/delete pada tabel master & transaksi menulis satu baris log. Delapan model belum memakai trait; tiga di antaranya transaksi nyata yang bisa mengubah angka: `StockUsage` (pemakaian stok), `ShiftSwapRequest` (approval tukar shift), `PurchaseDecision` (keputusan pembelian).

**Files:**

- Modify: `app/Models/StockUsage.php`, `app/Models/ShiftSwapRequest.php`, `app/Models/PurchaseDecision.php`.
- Create: `tests/Feature/Activity/ActivityCoverageTest.php`.

**Interfaces:**

- Ketiga model menambahkan `use LogsActivity;` (di kelas, bukan di trait lain). Tidak ada perubahan skema, tidak ada perubahan controller.
- Dikecualikan dengan alasan tertulis (Ruling 4): `StockUsageItem`, `PurchaseRequestItem`, `StockTransferItem` (baris anak selalu berubah bersama induknya yang sudah tercatat; mencatat tiap baris hanya menambah derau), `Setting` (konfigurasi, ditulis lewat helper `Setting::put()` tanpa pelaku manusia), `Attachment` (metadata berkas, bukan data master/transaksi).

**Langkah:**

- [x] 6.1 Tulis `ActivityCoverageTest`: (a) membuat `StockUsage` (lewat `StockUsage::create()` dengan user `actingAs`) menulis satu baris `activity_logs` `action = create`, `subject_type = StockUsage::class`; (b) approval `ShiftSwapRequest` (`ShiftSwapDecisionController::approve` memanggil `$shiftSwap->update(['status','decided_by','decided_at'])`) menulis `action = update` dengan `old_values['status']` = `menunggu` dan `new_values['status']` = `disetujui` **plus** `decided_by`/`decided_at` (kolom yang memang ikut berubah) — assertion difokuskan ke `status` supaya tidak rapuh terhadap kolom tambahan; (c) membuat `PurchaseDecision` menulis `action = create`; (d) `StockUsageItem::create()` **tidak** menulis log (bukti pengecualian anak baris disengaja, bukan lupa); (e) `class_uses_recursive(StockUsage::class)` memuat `LogsActivity::class`.
- [x] 6.2 Jalankan `php artisan test --filter='ActivityCoverageTest'`; expected **RED**.
- [x] 6.3 Tambahkan trait ke tiga model.
- [x] 6.4 Jalankan ulang; expected **PASS**. Lalu `php artisan test` penuh — bila ada test lama pecah karena hitungan log bertambah, perbaiki **hanya** assertion yang mengasumsikan jumlah global (catat di `## Catatan Implementasi P10`); assertion yang menyaring per `subject_type` tidak boleh dilonggarkan.
- [x] 6.5 Commit `feat: catat jejak pemakaian stok, tukar shift, dan keputusan pembelian`.

**Acceptance:** tiga transaksi yang dulu tak berjejak kini tercatat; pengecualian tertulis & terkunci test; suite tetap hijau.

**Ruling 4 — trait hanya untuk tabel header.** FR-14.1 menyebut "tabel master & transaksi"; baris anak (`*Item`) bukan tabel tersendiri dalam pengertian ini karena selalu lahir/hilang bersama induk yang sudah dicatat (`stock_movements` juga sudah berjejak). `Setting` dan `Attachment` dikecualikan karena bukan data master/transaksi dan penulisannya tidak mewakili aksi pengguna. Konsekuensi: mengubah qty item pemakaian tidak menulis baris log sendiri; jejaknya terlihat dari log induk + `stock_movements`.

---

### Task 7 — Acceptance end-to-end P10

**Masalah:** belum ada satu test yang membuktikan FR-14 utuh lintas role.

**Files:**

- Create: `tests/Feature/Activity/P10AcceptanceTest.php`.

**Langkah:**

- [x] 7.1 Tulis `P10AcceptanceTest` — satu alur penuh pada waktu tetap (`Carbon::setTestNow('2026-12-23 10:00:00')`) dengan admin, manager keuangan, staf A (checklist `log_aktivitas`), staf B (tanpa checklist), admin_compro: (a) admin membuat cabang → baris `activity_logs` `create`; (b) admin mengubah harga barang → log `update` dengan diff `package_price` lama→baru; (c) staf A membuat pemakaian stok → log `StockUsage` (bukti Task 6); (d) admin `GET activity.index` 200 memuat jejak admin & staf A, `total()` = jumlah seluruh baris; (e) manager keuangan `GET activity.index` 200 hanya barisnya sendiri (0 bila tak ada aksi) dan tanpa select pengguna; (f) staf A 200 hanya barisnya sendiri; staf B 403; admin_compro 403; (g) admin membuka detail log update barang → melihat `Harga Kemasan` dengan nilai lama dan baru; (h) admin filter `from`/`to` + `subject_type=Item` + `user_id=<admin>` → daftar menyusut sesuai ketiganya; (i) admin export `?subject=activity&subject_type=<Item>` → `readXlsxRows()` hanya memuat baris model itu; manager export → 403; (j) setelah admin menghapus barang, log `delete` menyimpan snapshot di kolom "Sebelum" dan detailnya bisa dibuka.
- [x] 7.2 Jalankan `php artisan test --filter='P10AcceptanceTest'`; expected **PASS** (kalau merah, perbaiki task yang bocor lebih dulu, jangan melemahkan assertion).
- [x] 7.3 Jalankan `php artisan test --filter='Activity'`; expected seluruh test log aktivitas hijau.
- [x] 7.4 Jalankan `php artisan test`; expected full suite hijau (534 + test baru).
- [x] 7.5 Commit `test: tambah acceptance log aktivitas end-to-end`.

**Acceptance:** alur tulis jejak → baca berjenjang → filter → export terbukti satu tarikan; batas role & checklist terkunci test.

---

### Task 8 — Tutup fase + dokumentasi

**Files:**

- Modify: `prd_development_takana-coffee-project.md` (§8.1, §8.2, baris Porting UI), plan ini (checkbox + catatan deviasi), `.superpowers/sdd/2026-12-23-p10-log-aktivitas/progress.md` (baru, gitignored — pola ledger P8/P9).

**Langkah:**

- [x] 8.1 Update PRD §8.1: tambah baris `| **P10 — Log aktivitas** | **selesai** — halaman daftar + detail diff (kolom lama→baru), cakupan admin semua pengguna / role lain diri sendiri, filter tanggal-pengguna-model, export XLSX khusus admin, menu sidebar, trait log ditutup untuk pemakaian stok/tukar shift/keputusan pembelian |`; perbarui baris "Porting UI" (log aktivitas ikut jalan, sisa P11–P12).
- [x] 8.2 Update PRD §8.2: heading `**P10 — Log aktivitas** *(selesai)*` + paragraf "Aturan tetap: halaman baca saja tanpa route kelola, cakupan baris dari `ActivityLog::visibleTo()` (bukan dari parameter request), staf hanya melihat log sendiri dan hanya bila checklist `log_aktivitas` dicentang, admin compro tidak diberi akses, export khusus admin, tabel tanpa indeks filter ditambah indeks `user_id`+`created_at`"; lalu ubah `**P11 — Company profile**` menjadi *(berikutnya)*.
- [x] 8.3 Centang 1.1–8.x di plan ini dan tulis section `## Catatan Implementasi P10 (deviasi dari plan)` — kosongkan hanya bila benar-benar tidak ada deviasi.
- [x] 8.4 Final gate: `php artisan migrate:fresh --seed` **hanya di DB sqlite scratch** (JANGAN di `.env` dev MySQL `takana-coffee-db`), `php artisan test`, `npm run build`, `vendor/laravel/pint/builds/pint --test app database/seeders tests routes config`, `git diff --check`.
- [x] 8.5 Commit `docs: tutup fase P10 log aktivitas`.
- [ ] 8.6 Push ke `dev` **setelah aba-aba user**, lalu verifikasi `git ls-remote --heads origin dev` == HEAD. Jangan nyatakan pushed/merged sebelum GitHub melaporkan commitnya.

**Acceptance:** dokumentasi menyebut P10 selesai dan P11 berikutnya; suite hijau; `origin/dev` memuat commit P10 setelah aba-aba.

---

## Catatan Implementasi P10 (deviasi dari plan)

*Satu butir per deviasi. Tidak ada assertion yang dilonggarkan; bila ekspektasi test keliru, test dibetulkan agar mengunci perilaku yang direncanakan.*

1. **T1 — baris log dari factory pengguna mengacaukan hitungan.** `User::factory()` menulis `activity_logs` lewat trait, sehingga helper test menghapus baris log setelah aktor dibuat (`ActivityLog::query()->delete()`), bukan setelah aksi yang diuji.
2. **T1 — urutan `sort()` pada `users()`.** `sort()` di koleksi menghasilkan `['akhir','tengah']`, bukan urutan masukan; ekspektasi test dibetulkan ke urutan abjad (perilaku yang memang direncanakan: nama terurut).
3. **T1 — assertion `users()` membandingkan nilai, bukan kunci.** Yang diuji isi peta `id => nama` terurut nama; kunci `id` tidak deterministik antar-jalan, jadi test membandingkan `array_values()`.
4. **T4 — `menuRoutesBelumAda()` menyusut di dua tempat.** Plan hanya menyebut hitungan 4 → 3; entri `staff.activity.index` juga dibuang dari array whitelist di `CashMenuTest` dan `SopMenuTest` (entri itu tak pernah cocok dengan route nyata, jadi tidak ada menu yang berubah tampilan).
5. **T5 — entri export `activity` tanpa paginasi.** `query` memakai `ActivityQuery::build(request())` langsung (bukan `paginate`), mengikuti pola `sop`; cakupan baris tetap dari scope `visibleTo()` sehingga manager/staf tidak bisa menembus lewat file.
6. **T6 — `Shift::factory()` tidak bisa dipakai.** `database/factories/ShiftFactory.php` masih format legacy (`$factory->define`) dan gagal dengan `Undefined variable $factory`; fixture acceptance memakai `Shift::create()` seperti test presensi.
7. **T6 — `PurchaseDecision` hanya diuji pada `create`.** Model itu punya `booted()` yang melempar exception pada update/delete, jadi trait hanya bisa menulis jejak `create`; guard lama tetap utuh dan tidak diubah.
8. **T7 — cabang uji dibuat lewat route, bukan model.** `branches` mewajibkan `latitude`/`longitude`/`radius_m` (NOT NULL), jadi langkah (a) memakai `POST branches.store` dengan payload lengkap; ini sekaligus membuktikan jejak ditulis dari controller, bukan hanya dari model.
9. **T7 — `old_values` desimal tersimpan sebagai string.** `package_price` tersimpan `'20000.00'`, jadi assertion membandingkan `(float)` di kedua sisi (bukan melonggarkan ke `toEqual`).
10. **Task 8 mengikuti nomor plan.** Permintaan user menyebut "task 8" saat Task 7 belum jalan; karena Task 8 mensyaratkan acceptance hijau, Task 7 dikerjakan lebih dulu dalam tarikan yang sama.
11. **8.6 sengaja dibiarkan belum dicentang.** Audit ulang menemukan langkah push ikut tercentang saat penutupan fase; `git ls-remote --heads origin dev` masih `3bf3112` dan `dev` unggul 9 commit, jadi checkbox 8.6 dikembalikan ke `- [ ]` sampai aba-aba push dan verifikasi selesai.
12. **8.2 menulis nama scope lebih tepat.** Plan menulis `ActivityLog::visibleTo()`; di kode itu scope (`ActivityLog::query()->visibleTo()`), sehingga PRD §8.2 memakai bentuk yang benar tanpa mengubah perilaku.

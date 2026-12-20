# P1 — Master Data (Cabang, Pengguna, Barang) — Implementation Plan

> **Status awal**: P0 (Task 1–13) sudah merged ke `dev` lewat PR #1. Sebagian besar deliverable P1 **sudah terpasang** di kode (migration, model, policy, request, controller, view, export, seeder, 49 test hijau). Plan ini **bukan menulis ulang dari nol**: isinya menutup gap yang tersisa supaya kriteria penerimaan P1 di PRD benar-benar terpenuhi, lalu menutup fase dengan verifikasi end-to-end.
>
> **Cara pakai**: kerjakan Task 1–8 berurutan. Setiap task wajib TDD (test dulu, merah, lalu implementasi, hijau), lalu commit sendiri. Jangan lompat task.

**Sumber acuan**
- PRD: `prd_development_takana-coffee-project.md` — §3.1 (user journey admin & manager ops), §4 (peran), §6.2–6.4 (FR-02/03/04), §7.4 (FR-14 log aktivitas), §7.6 (FR-16 export & berkas).
- Design doc: `docs/superpowers/specs/2026-12-19-takana-operational-system-design.md` — §8 fase P1.
- Plan P0: `docs/superpowers/plans/2026-12-19-p0-fondasi-master-data.md` — kontrak global, pola policy/request/controller, pola test.

---

## 1. Goal

Setelah P1 selesai, tiga hal ini benar-benar bisa dilakukan **lewat UI, bukan hanya lewat test HTTP**:

1. **Admin** mengelola cabang (tambah/ubah/hapus dengan proteksi), membuat & mengedit akun manager (divisi wajib, cabang null), dan mengelola barang (harga satuan otomatis dari harga kemasan).
2. **Manager ops** membuat & mengedit akun staf di cabangnya (cabang wajib, checklist menu staf, penanda leader) — dan **tidak** bisa menyentuh akun manager/admin.
3. Semua tabel master (`branches`, `users`, `items`) bisa diexport XLSX sesuai hak akses, dan **setiap create/update/delete tercatat** di `activity_logs` dengan diff nilai lama → baru.

---

## 2. Kondisi Saat Ini (hasil audit, jangan diulang)

Sudah ada dan **lulus test** (jangan ditulis ulang, cukup diverifikasi):

| Bagian | Bukti |
|---|---|
| Migration `items` + enum `ItemUnit` | `database/migrations/2026_12_20_000000_create_items_table.php`, `app/Enums/ItemUnit.php` |
| Auto harga satuan | `app/Models/Item.php` hook `saving` → `recalculateUnitPrice()`, diuji `ItemCrudTest` |
| CRUD branches/users/items | controller + 6 view (`*/index`, `*/form`), route bernama `branches.*`, `users.*`, `items.*` (tanpa prefix `admin.`) |
| Otorisasi per role | `BranchPolicy`, `UserPolicy` (`createManager`/`createStaff`), `ItemPolicy`, `UserRequest::authorize()`, `ItemRequest::authorize()` |
| Export XLSX 3 subject | `config/exports.php`, `GET /exports/{subject}` (`exports.download`), diuji `MasterDataSmokeTest` |
| Seeder demo | 4 cabang, 17 user (12 staf, 4 leader), 8 barang |
| Suite test | `php artisan test` → 49 passed, 136 assertions |

Gap yang **wajib** dibereskan di P1 (ditemukan saat audit kode, bukan asumsi):

| # | Gap | Dampak | Task |
|---|---|---|---|
| G1 | `config/menu.php` memakai route `admin.branches.index`, `admin.users.index`, `admin.items.index` — route sebenarnya `branches.index`, `users.index`, `items.index` | Sidebar merender `href="#"`; menu master data tidak bisa diklik sama sekali | T1 |
| G2 | Menu "Master Pengguna" hanya untuk role `admin` | Manager ops tidak punya jalan masuk ke halaman yang justru jadi tugasnya (FR-03) | T1 |
| G3 | `UserController::index` menampilkan **semua** user ke manager ops | Manager ops bisa melihat akun manager/admin → pelanggaran batas wewenang | T2 |
| G4 | Closure export `users` tidak dibatasi role | Manager ops bisa mengunduh seluruh akun, termasuk manager & admin | T2 |
| G5 | Form pengguna menampilkan pilihan role `manager` ke manager ops | Submit berakhir 403, UI membohongi user | T2 |
| G6 | Trait `LogsActivity` hanya mendengar event `updated` | Create & delete master data tidak ter-log → FR-14 gagal | T3 |
| G7 | `Item` tidak memakai `LogsActivity` | Perubahan barang tidak pernah masuk log | T3 |
| G8 | Tombol tambah/ubah/hapus/export dirender tanpa cek ability | Manager purchasing melihat tombol edit/hapus barang yang pasti 403 | T4 |
| G9 | `BranchController::destroy` hanya cek `users()`; belum ada placeholder untuk riwayat stok (tabel baru ada di P5) | Aturan FR-02 no.2 belum lengkap, rawan regresi saat P5 masuk | T5 |
| G10 | Belum ada test: link sidebar, scoping manager ops, log create/delete, guard tombol, isi kolom export | Gap di atas bisa balik lagi tanpa ketahuan | T1–T6 |

---

## 3. Arsitektur & Konvensi (diwarisi dari P0)

- **Stack**: Laravel 13, PHP 8.4, MySQL, Blade + Tailwind 4, Pest 5, `openspout` untuk XLSX.
- **Otorisasi**: Gate di `AppServiceProvider` untuk ability tanpa instance (`branch.viewAny`, `item.viewAny`, `user.viewAny`), policy untuk sisanya. `authorize()` di FormRequest **selalu** memakai Gate supaya gagal = 403, bukan redirect validasi.
- **Route**: nama tanpa prefix `admin.` (`branches.index`, dst). Semua route master data di `routes/web.php` dalam grup `middleware(['auth', 'role:admin,manager'])`.
- **View**: `@extends('layouts.app')` + `@include('components.ui.breadcrumb')` + komponen `<x-ui.form-input>`. Kartu: `rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3`. Tombol utama: `bg-brand-300 hover:bg-brand-400`.
- **Uang/stok**: `decimal(15,2)` / `decimal(12,3)`. Zona waktu `Asia/Jakarta`.
- **Bahasa**: semua pesan validasi, flash, label UI dalam Bahasa Indonesia.

**Global Constraints (tidak boleh dilanggar)**
1. `php artisan test` wajib 100% hijau sebelum tiap commit.
2. Tidak menambah dependency baru untuk P1.
3. Tidak memakai `localStorage` di UI (pakai session/cookie/Alpine store).
4. Perubahan skema hanya lewat migration baru; jangan edit migration yang sudah di-merge.
5. Setiap tabel yang tampil di UI wajib punya tombol export.

---

## 4. File Map

**Disentuh (edit):**

```
config/menu.php                              T1
config/exports.php                           T2, T6
app/Models/Concerns/LogsActivity.php         T3
app/Models/Item.php                          T3
app/Http/Controllers/Admin/UserController.php T2
app/Http/Controllers/Admin/BranchController.php T5
app/Http/Requests/Admin/UserRequest.php      T2
app/Policies/UserPolicy.php                  T2
resources/views/users/index.blade.php        T2, T4
resources/views/users/form.blade.php         T2, T4
resources/views/branches/index.blade.php     T4
resources/views/items/index.blade.php        T4
resources/views/items/form.blade.php         T4
prd_development_takana-coffee-project.md     T8
README.md                                    T8
```

**Dibuat (baru):**

```
tests/Feature/Admin/MasterMenuTest.php        T1
tests/Feature/Admin/UserScopeTest.php         T2
tests/Feature/Admin/ActivityLogTest.php       T3
tests/Feature/Admin/MasterGuardUiTest.php     T4
tests/Feature/Admin/MasterDeleteGuardTest.php T5
tests/Feature/Admin/ExportContentTest.php     T6
tests/Feature/Admin/P1AcceptanceTest.php      T7
```

---

## 5. Tasks

### Task 1 — Sidebar master data bisa diklik

**Masalah**: `config/menu.php` menunjuk route yang tidak ada. `sidebar.blade.php` memakai `Route::has()` lalu fallback `'#'`, jadi menu tampil tapi mati — tanpa error, tanpa test yang menangkap.

**Files**
- Modify: `config/menu.php`
- Modify: `resources/views/partials/sidebar.blade.php` (hanya jika perlu menjatuhkan fallback `'#'`)
- Create: `tests/Feature/Admin/MasterMenuTest.php`

**Langkah**

- [ ] 1.1 Tulis test merah: admin login, buka `/dashboard`, assert melihat link `route('branches.index')`, `route('users.index')`, `route('items.index')`.

```php
it('sidebar admin memuat tautan master data yang valid', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertSee(route('branches.index'), false)
        ->assertSee(route('users.index'), false)
        ->assertSee(route('items.index'), false);
});
```

- [ ] 1.2 Jalankan, pastikan **merah** (link `#`): `php artisan test --filter=MasterMenuTest` → expected `Failed asserting that ... contains "http://localhost/branches"`.
- [ ] 1.3 Perbaiki `config/menu.php`: ganti ketiga route jadi `branches.index`, `users.index`, `items.index`. Tambahkan `manager` ke `roles` menu *Master Pengguna*, **tetap tanpa** menu Master Cabang/Barang untuk manager.

```php
[
    'group' => 'Master Data',
    'items' => [
        ['label' => 'Cabang', 'route' => 'branches.index', 'icon' => 'store', 'roles' => ['admin']],
        ['label' => 'Pengguna', 'route' => 'users.index', 'icon' => 'users', 'roles' => ['admin', 'manager']],
        ['label' => 'Barang', 'route' => 'items.index', 'icon' => 'box', 'roles' => ['admin', 'manager']],
    ],
],
```

- [ ] 1.4 Tambah test kedua: manager **keuangan** tidak melihat link master data; manager **ops** & **purchasing** melihat link yang sesuai (ops: Pengguna; purchasing: Barang).
- [ ] 1.5 Hapus fallback `'#'` di sidebar supaya route yang salah gagal keras saat render (lebih baik 500 di test daripada link mati di produksi).
- [ ] 1.6 `php artisan test --filter=MasterMenuTest` → hijau. Lalu `php artisan test` → 49 + baru, semua hijau.
- [ ] 1.7 Commit: `git commit -am "fix: tautkan menu sidebar master data ke route yang benar"`

**Acceptance**: tidak ada lagi `href="#"` untuk menu master data; manager ops bisa klik "Pengguna".

---

### Task 2 — Batasi wewenang manager ops ke akun staf

**Masalah**: manager ops bisa **melihat** manager/admin di index dan **mengekspor** seluruh user. Form juga menawarkan role manager. FR-03 hanya memberi manager ops kekuasaan penuh atas akun **staf**.

**Files**
- Modify: `app/Policies/UserPolicy.php`, `app/Http/Controllers/Admin/UserController.php`, `config/exports.php`, `resources/views/users/index.blade.php`, `resources/views/users/form.blade.php`
- Create: `tests/Feature/Admin/UserScopeTest.php`

**Langkah**

- [ ] 2.1 Test merah: manager ops buka `/admin/users` (atau `/users` sesuai route) → hanya baris `staf` yang muncul; email manager lain tidak terlihat.

```php
it('manager ops hanya melihat akun staf', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);
    $staf = User::factory()->create(['role' => 'staf', 'branch_id' => Branch::factory()->create()->id]);
    $managerLain = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);

    $this->actingAs($ops)->get(route('users.index'))
        ->assertOk()
        ->assertSee($staf->email)
        ->assertDontSee($managerLain->email);
});
```

- [ ] 2.2 Test merah: manager ops `GET` export users → file hanya berisi staf. Assert isi sheet (baca pakai `OpenSpout\Reader\XLSX\Reader` di test) atau assert jumlah baris = staf + 1 header.

- [ ] 2.3 Test merah: manager ops tidak bisa membuka form edit manager (`/users/{manager}/edit` → 403). Test ini kemungkinan sudah hijau via `UserPolicy::update` — biarkan sebagai jaring regresi.

- [ ] 2.4 Implementasi `UserController::index`: batasi query berdasarkan role aktor.

```php
$query = User::query()->with('branch')->orderBy('name');

if ($request->user()->role === 'manager') {
    $query->where('role', 'staf');
}

$users = $query->paginate(15)->withQueryString();
```

- [ ] 2.5 Samakan scope di closure export `users` (`config/exports.php`): pakai `auth()->user()->role === 'manager' ? User::where('role','staf') : User::query()`.

- [ ] 2.6 Form pengguna: kirim daftar role yang boleh dibuat dan render hanya itu.

```php
// controller create/edit
$roles = $request->user()->role === 'admin' ? ['manager'] : ['staf'];
```
Di Blade: `@foreach ($roles as $role)` … hapus opsi hard-coded.

- [ ] 2.7 `php artisan test --filter=UserScopeTest` → hijau, lalu full suite.
- [ ] 2.8 Commit: `git commit -am "fix: batasi manager ops ke akun staf pada index, export, dan form"`

**Acceptance**: manager ops tidak bisa melihat/mengekspor akun manager & admin; form hanya menawarkan role yang sah.

---

### Task 3 — Log aktivitas untuk create/update/delete

**Masalah**: trait hanya mendengar `updated`, dan `Item` tidak memakai trait sama sekali → FR-14 tidak terpenuhi untuk master data.

**Files**
- Modify: `app/Models/Concerns/LogsActivity.php`
- Modify: `app/Models/Item.php` (tambah `use LogsActivity;`)
- Create: `tests/Feature/Admin/ActivityLogTest.php`

**Langkah**

- [ ] 3.1 Test merah: admin membuat cabang → `activity_logs` bertambah 1 baris `action = 'create'`, `subject_type = Branch::class`, `new_values.name` terisi.
- [ ] 3.2 Test merah: admin mengubah barang → baris `update` dengan `old_values.package_price` dan `new_values.package_price` berbeda.
- [ ] 3.3 Test merah: admin menghapus barang → baris `delete` dengan `old_values` berisi snapshot lengkap.
- [ ] 3.4 Perluas trait dengan tiga event (`created`, `updated`, `deleted`), tetap satu helper agar tidak duplikasi:

```php
protected static function bootLogsActivity(): void
{
    static::created(fn ($model) => $model->recordActivity('create', [], $model->getAttributes()));
    static::updated(fn ($model) => $model->recordActivity('update', ...));
    static::deleted(fn ($model) => $model->recordActivity('delete', $model->getOriginal(), []));
}

protected function recordActivity(string $action, array $old, array $new): void
{
    $old = collect($old)->except(['updated_at', 'created_at'])->all();
    $new = collect($new)->except(['updated_at', 'created_at'])->all();

    if ($action === 'update') {
        $changed = array_keys(collect($new)->diffAssoc(collect($old))->all());
        $old = array_intersect_key($old, array_flip($changed));
        $new = array_intersect_key($new, array_flip($changed));
        if ($new === []) { return; }
    }

    ActivityLog::create([
        'user_id' => auth()->id(),
        'action' => $action,
        'subject_type' => static::class,
        'subject_id' => $this->getKey(),
        'description' => class_basename($this).' '.match ($action) {
            'create' => 'dibuat', 'update' => 'diperbarui', 'delete' => 'dihapus',
        },
        'old_values' => $old ?: null,
        'new_values' => $new ?: null,
        'ip' => request()->ip(),
    ]);
}
```

- [ ] 3.5 Pasang trait di `Item`: `use HasFactory, LogsActivity;`
- [ ] 3.6 Pastikan seeding **tidak** membanjiri log: `DatabaseSeeder` sudah memakai `WithoutModelEvents` — verifikasi dengan `php artisan migrate:fresh --seed && php artisan tinker --execute="echo App\Models\ActivityLog::count();"` → expected `0`.
- [ ] 3.7 `php artisan test --filter=ActivityLogTest` → hijau, lalu full suite.
- [ ] 3.8 Commit: `git commit -am "feat: catat log create/update/delete untuk master data"`

**Acceptance**: create/update/delete pada Branch, User, Item menghasilkan baris log; nilai lama & baru terisi; seeder tetap bersih.

---

### Task 4 — Sembunyikan aksi yang tidak diizinkan

**Masalah**: manager purchasing melihat tombol edit/hapus barang, staf bisa menemukan tombol tambah jika URL ditebak — UI harus mencerminkan policy, bukan mengandalkan 403.

**Files**
- Modify: `resources/views/{branches,users,items}/index.blade.php`, `resources/views/{branches,users,items}/form.blade.php`
- Create: `tests/Feature/Admin/MasterGuardUiTest.php`

**Langkah**

- [x] 4.1 Test: manager purchasing membuka `/items` → tidak melihat teks "Tambah Barang", tidak melihat tombol hapus; admin melihat keduanya.
- [x] 4.2 Test: halaman `/users` untuk manager ops tidak menampilkan tombol hapus pada baris staf bila policy melarang (sesuaikan dengan aturan final: ops boleh hapus staf? PRD FR-03 → ya, ops penuh atas staf. Maka assert kebalikannya: **admin** tidak melihat tombol hapus untuk dirinya sendiri).
- [x] 4.3 Bungkus setiap aksi dengan Gate di Blade:

```blade
@can('create', App\Models\Item::class)
    <a href="{{ route('items.create') }}" class="...">Tambah Barang</a>
@endcan

@can('update', $item)
    <a href="{{ route('items.edit', $item) }}">Ubah</a>
@endcan

@can('delete', $item)
    <form method="POST" action="{{ route('items.destroy', $item) }}">…</form>
@endcan
```

- [x] 4.4 Tombol export: bungkus `@can('viewAny', App\Models\Item::class)`.
- [x] 4.5 Form: field `role`, `division`, `branch_id`, `staff_menus` dirender kondisional sesuai role aktor dan role target (manager: division, tanpa cabang/menu; staf: cabang + checklist, tanpa divisi).
- [x] 4.6 `php artisan test --filter=MasterGuardUiTest` → hijau, lalu full suite.
- [x] 4.7 Commit: `git commit -am "fix: sembunyikan aksi master data sesuai policy"`

**Catatan implementasi**: tombol Hapus belum ada di ketiga index sebelum task ini, jadi dibuat sekalian (dibungkus `@can('delete', $row)`). Field `role` dirender sebagai `<select>` hanya bila ada >1 peran yang boleh dipilih; bila tunggal → hidden input + label; bila peran target di luar kewenangan aktor (mis. admin mengubah akunnya sendiri) → tanpa input `role`, peran lama dipertahankan (`UserRequest` memakai `sometimes` saat update).

**Acceptance**: tidak ada tombol yang berujung 403 saat diklik oleh role yang sah; role terbatas tidak melihat aksi terlarang.

---

### Task 5 — Proteksi hapus yang eksplisit

**Files**
- Modify: `app/Http/Controllers/Admin/BranchController.php`
- Modify: `app/Policies/UserPolicy.php` (tidak bisa hapus diri sendiri)
- Create: `tests/Feature/Admin/MasterDeleteGuardTest.php`

**Langkah**

- [ ] 5.1 Test: hapus cabang yang masih punya staf → redirect back dengan error `Cabang masih punya karyawan aktif.` dan baris tetap ada (sudah ada di `BranchCrudTest`, tambahkan assert pesan).
- [ ] 5.2 Test: admin mencoba hapus akunnya sendiri → 403 / redirect dengan error, akun tetap ada.
- [ ] 5.3 Implementasi `UserPolicy::delete`: tolak bila `$user->is($target)`. Pesan flash: `Anda tidak dapat menghapus akun sendiri.`
- [ ] 5.4 Siapkan guard riwayat stok sebagai komentar terarah + test `markTestSkipped` agar P5 tidak lupa:

```php
// P5: tambahkan pengecekan StockMovement::where('branch_id', $branch->id)->exists()
```

- [ ] 5.5 `php artisan test --filter=MasterDeleteGuardTest` → hijau, lalu full suite.
- [ ] 5.6 Commit: `git commit -am "feat: guard hapus cabang dan akun sendiri"`

**Acceptance**: cabang berisi staf tidak bisa dihapus; admin tidak bisa menghapus dirinya; tidak ada cascade diam-diam.

---

### Task 6 — Export: isi kolom & hak akses

**Files**
- Modify: `config/exports.php` (bila perlu kolom tambahan)
- Create: `tests/Feature/Admin/ExportContentTest.php`

**Langkah**

- [ ] 6.1 Test: `/exports/branches` → header sheet `Nama, Alamat, Latitude, Longitude, Radius (m), Aktif`; jumlah baris = 4 (dari seeder) atau sesuai factory.
- [ ] 6.2 Test: `/exports/items` → header memuat `Harga Satuan`; nilai `Harga Satuan` = `package_price / package_qty` untuk baris pertama.
- [ ] 6.3 Test: `/exports/users` untuk admin memuat manager & staf; untuk manager ops hanya staf (lanjutan T2).
- [ ] 6.4 Test: role tanpa `viewAny` (mis. staf) → 403.
- [ ] 6.5 Sesuaikan `config/exports.php` bila nama kolom belum cocok; jangan ubah nama subject (`branches`, `users`, `items`) — sudah dipakai route dan view.
- [ ] 6.6 `php artisan test --filter=ExportContentTest` → hijau, lalu full suite.
- [ ] 6.7 Commit: `git commit -am "test: kunci isi dan hak akses export master data"`

**Acceptance**: isi file sesuai kolom yang dijanjikan UI; role terbatas tidak bisa mengunduh data di luar wewenangnya.

---

### Task 7 — Verifikasi end-to-end P1

**Files**
- Create: `tests/Feature/Admin/P1AcceptanceTest.php`

**Langkah**

- [ ] 7.1 Satu test alur penuh sebagai admin: buat cabang → buat manager purchasing (divisi purchasing, cabang null) → buat barang (qty 12, harga 120000) → assert `unit_price = 10000`.
- [ ] 7.2 Satu test alur penuh sebagai manager ops: buat staf di cabang dengan `staff_menus = ['pemakaian_stok','penilaian_karyawan']` + `is_leader = true` → staf login → sidebar hanya menampilkan menu yang dicentang.
- [ ] 7.3 Assert tiga baris `activity_logs` tercipta dari alur 7.1 dan 7.2.
- [ ] 7.4 Jalankan manual: `php artisan migrate:fresh --seed` lalu `php artisan serve`; cek dengan akun `admin@takana.test` / `password`:
  - sidebar master data bisa diklik,
  - tambah/ubah/hapus cabang & barang,
  - manager ops (`manager.ops@takana.test`) hanya melihat staf,
  - export terunduh dan bisa dibuka di Excel/LibreOffice.
- [ ] 7.5 `php artisan test` → seluruh suite hijau (target ≥ 60 test).
- [ ] 7.6 Commit: `git commit -am "test: verifikasi end-to-end fase P1"`

---

### Task 8 — Tutup fase: dokumentasi + PR

- [ ] 8.1 Update tabel status di PRD (§8.1): P0 `selesai`, P1 `selesai`, P2 `berikutnya`.
- [ ] 8.2 Update `README.md`: daftar fitur master data + akun demo (admin, manager ops, manager purchasing, staf leader).
- [ ] 8.3 Jalankan `php artisan test` sekali lagi; simpan output akhir di deskripsi PR.
- [ ] 8.4 Push branch `feature/p1-master-data`, buka PR ke `dev`:

```bash
git push -u origin feature/p1-master-data
gh pr create --base dev --head feature/p1-master-data \
  --title "feat: P1 master data (cabang, pengguna, barang)" \
  --body "Menutup gap P1: menu sidebar, scoping manager ops, activity log create/update/delete, guard UI & hapus, verifikasi export. Semua test hijau."
```

---

## 6. Definition of Done P1

1. `php artisan test` hijau seluruhnya (≥ 60 test), termasuk 7 file test baru.
2. Sidebar master data bisa diklik untuk role yang berhak; tidak ada `href="#"`.
3. Manager ops hanya melihat & mengekspor akun staf; form hanya menawarkan role yang sah.
4. Create/update/delete pada Branch, User, Item tercatat di `activity_logs` dengan diff; seeder tidak menghasilkan log.
5. Tombol tambah/ubah/hapus/export hanya muncul saat ability mengizinkan.
6. Cabang berisi staf tidak bisa dihapus; admin tidak bisa menghapus akun sendiri.
7. Export 3 subject terunduh, isi kolom sesuai, role terbatas dapat 403.
8. PR P1 merged ke `dev`; status PRD diperbarui.

---

## 7. Risiko & Catatan

- **Route tanpa prefix `admin.`**: jangan "membetulkan" test dengan mengganti nama route; yang salah adalah `config/menu.php`. Konsisten dengan plan P0.
- **Guard riwayat stok** baru bisa final di P5; di P1 cukup placeholder + test skip agar tidak terlupa.
- **`WithoutModelEvents` di seeder** wajib dipertahankan; kalau dihapus, log akan berisi ratusan baris palsu dan test `ActivityLogTest` gagal karena hitungan.
- **Manager purchasing** sengaja hanya `viewAny` (FR-04), jadi jangan tambahkan ability create/update lewat "biar konsisten".

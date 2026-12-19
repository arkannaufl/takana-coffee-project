# P0–P1: Fondasi & Master Data — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Semua role bisa login ke dashboard-nya sendiri, dan admin/manager ops bisa mengelola cabang, pengguna, dan barang di atas fondasi bersama (settings, activity log, attachment, export Excel, layout per role).

**Architecture:** Fondasi dibangun sekali sebagai lapisan lintas modul: enum + middleware role, tabel cabang, tabel settings, activity log lewat trait model, penyimpanan file privat dengan job retensi, dan satu service export xlsx yang dipakai semua tabel. Di atasnya, CRUD master data (cabang, pengguna, barang) dibangun dengan Policy per model — bukan pengecekan role di controller atau Blade.

**Tech Stack:** Laravel 13, PHP 8.4, MySQL, Blade + Tailwind 4 (Vite), Pest 5, `openspout/openspout`, `intervention/image`.

**Spec:** `docs/superpowers/specs/2026-12-19-takana-operational-system-design.md`

## Global Constraints

- PHP `^8.3` (host pakai 8.4), Laravel `^13.17`, MySQL `takana-coffee-db`, Tailwind 4 via Vite, Pest 5.
- Dependency baru **hanya** dua yang sudah disetujui: `openspout/openspout`, `intervention/image`. Selain itu pakai yang sudah terpasang.
- Zona waktu aplikasi `Asia/Jakarta`.
- Uang: `decimal(15,2)`. Tidak ada float untuk uang. Stok: `decimal(12,3)`.
- Foto/berkas privat di disk `local` (`storage/app/private`), disajikan lewat route bertanda tangan. Tidak pernah di `public/`.
- Setiap tabel yang tampil di UI punya tombol export xlsx lewat `ExcelExport`.
- Setiap perubahan data master tercatat di `activity_logs` (nilai lama → baru).
- Semua teks UI dan pesan validasi Bahasa Indonesia.
- Test dijalankan `php artisan test`. Blade yang berubah butuh `npm run build` sebelum dicek manual.
- Database dev hanya berisi seeder → `migrate:fresh --seed` boleh kapan saja.
- Commit per task, setelah test hijau.

## Review Focus

1. **Manager ops membuat staf tanpa memilih cabang** → validasi gagal dengan pesan, bukan 500 dari FK.
2. **Cabang dihapus padahal masih ada staf/riwayat di dalamnya** → ditolak dengan pesan, bukan cascade yang menghapus data.
3. **Admin mengedit pengguna tanpa mengubah email** → rule unique tidak menolak email miliknya sendiri.
4. **Request mengirim nilai `staff_menus` yang tidak dikenal** (misal `"hapus_semua"`) → ditolak validasi, bukan tersimpan lalu merusak sidebar.
5. **Upload berkas bukan gambar atau > 8 MB** → pesan validasi rapi, bukan error 500 dari `intervention/image`.

---

## File Structure

- `app/Enums/` — `Role.php`, `Division.php`, `StaffMenu.php`, `ItemUnit.php`, `AttachmentKind.php`
- `app/Support/` — `ExcelExport.php`, `helpers.php` (fungsi `setting()`)
- `app/Services/` — `AttachmentService.php`
- `app/Models/` — `Branch.php`, `Setting.php`, `ActivityLog.php`, `Attachment.php`, `Item.php` + tambahan di `User.php`
- `app/Models/Concerns/` — `LogsActivity.php`
- `app/Policies/` — `BranchPolicy.php`, `UserPolicy.php`, `ItemPolicy.php`
- `app/Http/Controllers/` — `Admin/BranchController.php`, `Admin/UserController.php`, `Admin/ItemController.php`, `Files/AttachmentController.php`, `Exports/ExportController.php`, `Manager/…`, `Staff/…`, `Compro/…` (dashboard saja di fase ini)
- `app/Http/Middleware/` — `EnsureRole.php` (dipakai alias `role`), `EnsureStaffMenu.php` (alias `staff-menu`)
- `app/Jobs/` — `PurgeExpiredAttachments.php`
- `app/Http/Requests/` — `Admin/BranchRequest.php`, `Admin/UserRequest.php`, `Admin/ItemRequest.php`
- `config/menu.php` — definisi sidebar per role
- `resources/views/layouts/` — `app.blade.php` (dipertahankan), `partials/sidebar.blade.php`
- `resources/views/branches/`, `users/`, `items/` — `index.blade.php`, `form.blade.php`
- `database/migrations/` — 5 migrasi baru (branches, users refactor, settings, activity_logs, attachments)
- `tests/Feature/` — mengikuti folder controller

---

### Task 1: Dependency dan konfigurasi dasar

**Files:**
- Modify: `composer.json` (via composer), `config/app.php`, `.env`, `.env.example`
- Test: `tests/Feature/Foundation/ConfigurationTest.php`

**Interfaces:**
- Produces: `config('app.timezone') === 'Asia/Jakarta'`, `config('filesystems.disks.local.root')` menunjuk `storage/app/private`.

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Foundation/ConfigurationTest.php
test('aplikasi memakai zona waktu Jakarta', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta');
});

test('berkas privat disimpan di disk local', function () {
    expect(config('filesystems.default'))->toBe('local');
});
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=ConfigurationTest`
Expected: FAIL — `app.timezone` masih `UTC`.

- [ ] **Step 3: Pasang dependency dan ubah konfigurasi**

```bash
composer require openspout/openspout intervention/image
```

`config/app.php`: `'timezone' => 'Asia/Jakarta'`, `'locale' => 'id'`.
`.env` + `.env.example`: `APP_NAME="Takana Coffee"`, `APP_TIMEZONE=Asia/Jakarta`, `FILESYSTEM_DISK=local`.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test --filter=ConfigurationTest`
Expected: PASS (2 tests).

- [ ] **Step 5: Commit**

```bash
git add composer.json composer.lock config/app.php .env.example tests/Feature/Foundation/ConfigurationTest.php
git commit -m "chore: pasang openspout + intervention, set zona waktu Jakarta"
```

---

### Task 2: Enum domain dan middleware role banyak-nilai

**Files:**
- Create: `app/Enums/Role.php`, `app/Enums/Division.php`, `app/Enums/StaffMenu.php`, `app/Enums/ItemUnit.php`, `app/Enums/AttachmentKind.php`, `app/Http/Middleware/EnsureRole.php`
- Modify: `bootstrap/app.php` (alias middleware)
- Test: `tests/Feature/Foundation/EnumsTest.php`, `tests/Feature/Foundation/RoleMiddlewareTest.php`

**Interfaces:**
- Produces:
  - `App\Enums\Role` (string backed): `Admin='admin'`, `Manager='manager'`, `Staf='staf'`, `AdminCompro='admin_compro'`; `label(): string`; `dashboardRoute(): string` mengembalikan `admin.dashboard|manager.dashboard|staff.dashboard|compro.dashboard`.
  - `App\Enums\Division`: `Operasional='operasional'`, `Keuangan='keuangan'`, `Purchasing='purchasing'`; `label(): string`.
  - `App\Enums\StaffMenu`: `PemakaianStok='pemakaian_stok'`, `PengajuanPembelian='pengajuan_pembelian'`, `TukarShift='tukar_shift'`, `LogAktivitas='log_aktivitas'`, `PenilaianKaryawan='penilaian_karyawan'`; `label(): string`.
  - `App\Enums\ItemUnit`: `Kg='kg'`, `Gram='gram'`, `Liter='liter'`, `Mililiter='ml'`, `Pcs='pcs'`, `Dus='dus'`, `Pack='pack'`; `label(): string`.
  - `App\Enums\AttachmentKind`: `Selfie='selfie'`, `Nota='nota'`, `FotoBarang='foto_barang'`, `BuktiTransfer='bukti_transfer'`, `SuratDokter='surat_dokter'`.
  - Middleware `role:admin,manager` — lolos kalau `request->user()` punya salah satu role, selain itu 403.

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Foundation/EnumsTest.php
use App\Enums\Role;
use App\Enums\StaffMenu;

test('setiap role menunjuk ke route dashboard-nya', function () {
    expect(Role::Admin->dashboardRoute())->toBe('admin.dashboard')
        ->and(Role::Manager->dashboardRoute())->toBe('manager.dashboard')
        ->and(Role::Staf->dashboardRoute())->toBe('staff.dashboard')
        ->and(Role::AdminCompro->dashboardRoute())->toBe('compro.dashboard');
});

test('menu staf punya label bahasa indonesia', function () {
    expect(StaffMenu::PemakaianStok->label())->toBe('Pemakaian Stok');
});
```

```php
// tests/Feature/Foundation/RoleMiddlewareTest.php
use App\Models\User;

test('middleware role menerima lebih dari satu role', function () {
    Route::middleware(['web', 'auth', 'role:admin,manager'])->get('/_uji-role', fn () => 'ok');

    $this->actingAs(User::factory()->create(['role' => 'manager']))->get('/_uji-role')->assertOk();
    $this->actingAs(User::factory()->create(['role' => 'staf']))->get('/_uji-role')->assertForbidden();
});
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter="EnumsTest|RoleMiddlewareTest"`
Expected: FAIL — class `App\Enums\Role` tidak ada.

- [ ] **Step 3: Implementasi enum dan middleware**

Enum string-backed dengan method `label()` memakai `match($this)` dan `dashboardRoute()` memakai `match($this)`. `EnsureRole::handle(Request $request, Closure $next, string ...$roles)` → `abort_unless(in_array($request->user()?->role, $roles, true), 403)`. Daftarkan alias `role` di `bootstrap/app.php` (`$middleware->alias([...])`).

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test --filter="EnumsTest|RoleMiddlewareTest"`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Enums app/Http/Middleware/EnsureRole.php bootstrap/app.php tests/Feature/Foundation
git commit -m "feat: enum domain + middleware role banyak-nilai"
```

---

### Task 3: Tabel dan model cabang

**Files:**
- Create: `database/migrations/2026_12_19_000100_create_branches_table.php`, `app/Models/Branch.php`, `database/factories/BranchFactory.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/Foundation/BranchModelTest.php`

**Interfaces:**
- Produces: `Branch` — kolom `name`, `address`, `latitude` (decimal 10,7), `longitude` (decimal 10,7), `radius_m` (default 150), `is_active`. Relasi `users(): HasMany`. Method `distanceTo(float $lat, float $lng): float` → jarak meter (haversine), dipakai modul presensi nanti.

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Foundation/BranchModelTest.php
use App\Models\Branch;

test('seeder mengisi empat cabang rawamangun', function () {
    $this->seed();

    expect(Branch::count())->toBe(4)
        ->and(Branch::where('radius_m', 150)->count())->toBe(4);
});

test('jarak dihitung dalam meter', function () {
    $branch = Branch::factory()->create(['latitude' => -6.1930, 'longitude' => 106.8800]);

    // ~111 m ke utara (0.001 derajat lintang)
    expect($branch->distanceTo(-6.1920, 106.8800))->toBeGreaterThan(100)->toBeLessThan(125);
});
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=BranchModelTest`
Expected: FAIL — tabel `branches` tidak ada.

- [ ] **Step 3: Implementasi migrasi, model, factory, seeder**

Migrasi: `id`, `name` unique, `address` nullable, `latitude` decimal(10,7), `longitude` decimal(10,7), `radius_m` unsignedSmallInteger default 150, `is_active` bool default true, timestamps.
`Branch::distanceTo()` memakai `6371000 * 2 * asin(sqrt(...))` dengan `deg2rad`.
Seeder: `Branch::updateOrCreate(['name' => ...], [...])` untuk 4 cabang Rawamangun dengan koordinat nyata di sekitar Rawamangun (lat −6.19xx, lng 106.88xx) dan alamat berbeda. Hapus array `$branches` lama yang memakai string Dago/Paskal dari seeder pengguna (pengguna staf di-seed di Task 12, sementara cukup manager + admin + compro).

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan migrate:fresh --seed && php artisan test --filter=BranchModelTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add database/migrations database/factories/BranchFactory.php app/Models/Branch.php database/seeders tests/Feature/Foundation/BranchModelTest.php
git commit -m "feat: tabel cabang + jarak geofence"
```

---

### Task 4: Refactor tabel pengguna (branch_id, divisi, menu staf, aktif)

**Files:**
- Create: `database/migrations/2026_12_19_000200_refactor_users_for_branches.php`
- Modify: `app/Models/User.php`, `database/factories/UserFactory.php`, `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/Foundation/UserModelTest.php`

**Interfaces:**
- Produces:
  - `users.branch_id` (FK `branches.id`, nullable, `nullOnDelete`), `users.staff_menus` (json, default `[]`), `users.is_active` (bool default true). Kolom `users.branch` di-drop.
  - `User::branch(): BelongsTo`, `User::hasStaffMenu(StaffMenu $menu): bool`, `User::isManagerOf(Division $division): bool`, `User::isBranchStaff(): bool` (role staf dan `branch_id !== null`).

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Foundation/UserModelTest.php
use App\Enums\Division;
use App\Enums\StaffMenu;
use App\Models\Branch;
use App\Models\User;

test('staf terhubung ke cabang, manager tidak', function () {
    $branch = Branch::factory()->create();
    $staf = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id]);
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'branch_id' => null]);

    expect($staf->branch->id)->toBe($branch->id)
        ->and($manager->branch)->toBeNull()
        ->and($manager->isManagerOf(Division::Operasional))->toBeTrue();
});

test('menu staf tersimpan sebagai array', function () {
    $staf = User::factory()->create([
        'role' => 'staf',
        'staff_menus' => [StaffMenu::PemakaianStok->value, StaffMenu::TukarShift->value],
    ]);

    expect($staf->fresh()->hasStaffMenu(StaffMenu::PemakaianStok))->toBeTrue()
        ->and($staf->fresh()->hasStaffMenu(StaffMenu::PenilaianKaryawan))->toBeFalse();
});
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=UserModelTest`
Expected: FAIL — kolom `staff_menus` belum ada.

- [ ] **Step 3: Implementasi migrasi dan model**

Migrasi `up()`: `$table->foreignId('branch_id')->nullable()->after('role')->constrained()->nullOnDelete();`, `$table->json('staff_menus')->nullable()->after('is_leader');`, `$table->boolean('is_active')->default(true)`, `$table->dropColumn('branch')`. `down()` mengembalikan `branch` string nullable.
`User`: tambah `branch_id`, `staff_menus`, `is_active` ke atribut fillable; cast `staff_menus => 'array'`; tambah relasi dan helper.
Factory: hapus `branch` dari definisi, tambah `staff_menus => []`, `is_active => true`.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan migrate:fresh --seed && php artisan test --filter=UserModelTest`
Expected: PASS.

- [ ] **Step 5: Perbaiki test lama yang memakai kolom `branch`**

`tests/Feature/Auth/AdminAuthenticationTest.php` baris `'branch' => null` dan `'branch' => 'Dago'` dihapus/diganti `'division' => 'operasional'`. Jalankan `php artisan test --filter=AdminAuthenticationTest`, Expected: PASS kecuali test "non admin account cannot login" — test itu dihapus di Task 5 karena aturannya berubah.

- [ ] **Step 6: Commit**

```bash
git add database/migrations app/Models/User.php database/factories/UserFactory.php database/seeders tests
git commit -m "refactor: users pakai branch_id, staff_menus, is_active"
```

---

### Task 5: Login semua role + dashboard per role

**Files:**
- Modify: `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `routes/web.php`
- Create: `app/Http/Controllers/Manager/DashboardController.php`, `app/Http/Controllers/Staff/DashboardController.php`, `app/Http/Controllers/Compro/DashboardController.php`, `resources/views/dashboards/manager.blade.php`, `resources/views/dashboards/staff.blade.php`, `resources/views/dashboards/compro.blade.php`
- Test: `tests/Feature/Auth/RoleLoginTest.php`

**Interfaces:**
- Produces: route bernama `admin.dashboard`, `manager.dashboard`, `staff.dashboard`, `compro.dashboard`. Route `/dashboard` mengarahkan ke `auth()->user()->role->dashboardRoute()` — dipakai Task 12 dan semua fase berikutnya.

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Auth/RoleLoginTest.php
use App\Models\User;

dataset('role-dashboards', [
    ['admin', '/admin/dashboard', 'Dashboard Admin'],
    ['manager', '/manager/dashboard', 'Dashboard Manager'],
    ['staf', '/staff/dashboard', 'Dashboard Staf'],
    ['admin_compro', '/compro/dashboard', 'Dashboard Company Profile'],
]);

test('setiap role login dan mendarat di dashboard-nya', function (string $role, string $path, string $heading) {
    $user = User::factory()->create(['role' => $role, 'password' => 'password']);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect($path);

    $this->get($path)->assertOk()->assertSee($heading);
})->with('role-dashboards');

test('role tidak bisa membuka dashboard role lain', function () {
    $staf = User::factory()->create(['role' => 'staf']);

    $this->actingAs($staf)->get('/admin/dashboard')->assertForbidden();
    $this->actingAs($staf)->get('/manager/dashboard')->assertForbidden();
});

test('root mengarahkan ke dashboard sesuai role', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin_compro']))
        ->get('/')->assertRedirect('/compro/dashboard');
});
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=RoleLoginTest`
Expected: FAIL — redirect login masih dibatasi admin.

- [ ] **Step 3: Implementasi**

`AuthenticatedSessionController`: hapus pengecekan `role === 'admin'`; setelah `Auth::attempt()` sukses → `redirect()->intended(route($request->user()->role->dashboardRoute()))`; tolak user `is_active === false` dengan pesan "Akun Anda tidak aktif."
`routes/web.php`: kelompokkan `Route::middleware('role:manager')`, `role:staf`, `role:admin_compro` dengan controller dashboard masing-masing. Route `/` → `redirect()->route(auth()->user()->role->dashboardRoute())` (casting `role` string ke enum).
Tiga Blade dashboard: judul sesuai test.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test --filter="RoleLoginTest|AdminAuthenticationTest"`
Expected: PASS — test lama "non admin account cannot login" sudah dihapus di Task 4 Step 5.

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers routes/web.php resources/views/dashboards tests/Feature/Auth
git commit -m "feat: login semua role + dashboard per role"
```

---

### Task 6: Tabel settings dan helper `setting()`

**Files:**
- Create: `database/migrations/2026_12_19_000300_create_settings_table.php`, `app/Models/Setting.php`, `app/Support/helpers.php`, `database/seeders/SettingsSeeder.php`
- Modify: `composer.json` (autoload files), `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/Foundation/SettingsTest.php`

**Interfaces:**
- Produces: `setting(string $key, mixed $default = null): mixed` dan `Setting::put(string $key, mixed $value): void` (menghapus cache). Kunci awal: `cuti_quota_days=12`, `approval_threshold=1000000`, `attendance_radius_default=150`, `photo_retention_months=2`, `late_tolerance_minutes=5`, `early_tolerance_minutes=5`, `auto_checkout_grace_minutes=30`, `evaluation_criteria` (JSON 5 aspek).

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Foundation/SettingsTest.php
use App\Models\Setting;

test('nilai default tersedia setelah seeder', function () {
    $this->seed();

    expect(setting('cuti_quota_days'))->toBe(12)
        ->and(setting('approval_threshold'))->toBe(1000000)
        ->and(setting('tidak_ada', 'cadangan'))->toBe('cadangan');
});

test('menyimpan setting menghapus cache', function () {
    $this->seed();
    expect(setting('cuti_quota_days'))->toBe(12);

    Setting::put('cuti_quota_days', 15);

    expect(setting('cuti_quota_days'))->toBe(15);
});
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=SettingsTest`
Expected: FAIL — fungsi `setting()` belum ada.

- [ ] **Step 3: Implementasi**

Migrasi: `key` unique, `value` text nullable, `group` string nullable, timestamps.
`setting()` di `app/Support/helpers.php`: `Cache::rememberForever("setting.$key", fn () => Setting::where('key',$key)->value('value'))`, cast angka/JSON lewat kolom `group` = `number|json|string`; default dipakai kalau hasil null.
Daftarkan `"files": ["app/Support/helpers.php"]` di `composer.json` autoload, `composer dump-autoload`.
`SettingsSeeder` mengisi 8 kunci di atas; panggil dari `DatabaseSeeder`.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `composer dump-autoload && php artisan migrate:fresh --seed && php artisan test --filter=SettingsTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Models/Setting.php app/Support/helpers.php database/migrations database/seeders composer.json tests/Feature/Foundation/SettingsTest.php
git commit -m "feat: tabel settings + helper setting()"
```

---

### Task 7: Activity log dan trait `LogsActivity`

**Files:**
- Create: `database/migrations/2026_12_19_000400_create_activity_logs_table.php`, `app/Models/ActivityLog.php`, `app/Models/Concerns/LogsActivity.php`
- Modify: `app/Models/User.php`, `app/Models/Branch.php`
- Test: `tests/Feature/Foundation/ActivityLogTest.php`

**Interfaces:**
- Produces: `ActivityLog` — kolom `user_id`, `action`, `subject_type`, `subject_id`, `description`, `old_values` json, `new_values` json, `ip`, `created_at`. Trait `LogsActivity` mencatat satu baris setiap model `updated`, hanya kolom yang berubah. `ActivityLog::forUser(User $user): Builder` / scope `visibleTo(User $user)` — admin lihat semua, role lain hanya `user_id` sendiri. Dipakai penuh di fase P10.

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Foundation/ActivityLogTest.php
use App\Models\ActivityLog;
use App\Models\User;

test('perubahan nomor telepon tercatat nilai lama dan baru', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $staf = User::factory()->create(['role' => 'staf', 'phone' => '08227281889']);

    $this->actingAs($admin);
    $staf->update(['phone' => '08123456789']);

    $log = ActivityLog::where('subject_id', $staf->id)->where('subject_type', User::class)->latest('id')->first();

    expect($log)->not->toBeNull()
        ->and($log->old_values['phone'])->toBe('08227281889')
        ->and($log->new_values['phone'])->toBe('08123456789')
        ->and($log->user_id)->toBe($admin->id);
});

test('log hanya terlihat oleh pemiliknya kecuali admin', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $staf = User::factory()->create(['role' => 'staf']);
    $lain = User::factory()->create(['role' => 'staf']);

    ActivityLog::create(['user_id' => $staf->id, 'action' => 'update', 'description' => 'uji']);

    expect(ActivityLog::visibleTo($admin)->count())->toBe(1)
        ->and(ActivityLog::visibleTo($staf)->count())->toBe(1)
        ->and(ActivityLog::visibleTo($lain)->count())->toBe(0);
});
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=ActivityLogTest`
Expected: FAIL — tabel `activity_logs` tidak ada.

- [ ] **Step 3: Implementasi**

Migrasi sesuai interface (index `(subject_type, subject_id)` dan `created_at`).
`ActivityLog` model: `$timestamps = false`, `$guarded = []`, cast json, scope `visibleTo`.
Trait `LogsActivity`: `static::updated(fn ($model) => ActivityLog::create([...]))` memakai `$model->getChanges()` dikurangi `updated_at`, `old_values` dari `getOriginal()` untuk kunci yang berubah, `user_id` dari `auth()->id()`, `ip` dari `request()->ip()`. Pasang trait di `User` dan `Branch`.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan migrate && php artisan test --filter=ActivityLogTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add database/migrations app/Models/ActivityLog.php app/Models/Concerns/LogsActivity.php app/Models/User.php app/Models/Branch.php tests/Feature/Foundation/ActivityLogTest.php
git commit -m "feat: activity log dengan diff nilai lama ke baru"
```

---

### Task 8: Attachment privat, resize gambar, retensi 2 bulan

**Files:**
- Create: `database/migrations/2026_12_19_000500_create_attachments_table.php`, `app/Models/Attachment.php`, `app/Services/AttachmentService.php`, `app/Jobs/PurgeExpiredAttachments.php`, `app/Http/Controllers/Files/AttachmentController.php`
- Modify: `routes/web.php`, `routes/console.php` (jadwal harian)
- Test: `tests/Feature/Foundation/AttachmentTest.php`

**Interfaces:**
- Produces:
  - `AttachmentService::store(UploadedFile $file, Model $attachable, AttachmentKind $kind, ?User $by = null, int $maxWidth = 1600): Attachment`
  - `Attachment::url(): string` → `URL::temporarySignedRoute('files.show', now()->addMinutes(10), ['attachment' => $this->id])`
  - `AttachmentService::purgeExpired(?int $months = null): int` → jumlah berkas dihapus.
  - Route `files.show` (nama), signed, hanya pemilik berkas, admin, atau manager ops.
  - Job `PurgeExpiredAttachments` dijadwalkan harian 02:00.

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Foundation/AttachmentTest.php
use App\Enums\AttachmentKind;
use App\Models\Attachment;
use App\Models\Branch;
use App\Models\User;
use App\Services\AttachmentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

test('gambar disimpan privat dengan lebar maksimum', function () {
    $branch = Branch::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);

    $attachment = app(AttachmentService::class)->store(
        UploadedFile::fake()->image('nota.jpg', 3000, 2000),
        $branch,
        AttachmentKind::Nota,
        $admin,
    );

    Storage::disk('local')->assertExists($attachment->path);
    expect($attachment->kind)->toBe(AttachmentKind::Nota)
        ->and($attachment->uploaded_by)->toBe($admin->id);
});

test('berkas lebih tua dari dua bulan dihapus job', function () {
    $branch = Branch::factory()->create();
    $baru = app(AttachmentService::class)->store(UploadedFile::fake()->image('a.jpg'), $branch, AttachmentKind::FotoBarang);
    $lama = app(AttachmentService::class)->store(UploadedFile::fake()->image('b.jpg'), $branch, AttachmentKind::FotoBarang);
    $lama->forceFill(['created_at' => now()->subMonths(3)])->save();

    $deleted = app(AttachmentService::class)->purgeExpired();

    expect($deleted)->toBe(1)
        ->and(Attachment::find($lama->id))->toBeNull()
        ->and(Attachment::find($baru->id))->not->toBeNull();
});

test('berkas tidak bisa diunduh tanpa tanda tangan sah', function () {
    $pemilik = User::factory()->create(['role' => 'staf']);
    $attachment = app(AttachmentService::class)->store(
        UploadedFile::fake()->image('c.jpg'),
        Branch::factory()->create(),
        AttachmentKind::Selfie,
        $pemilik,
    );

    $this->actingAs($pemilik)->get("/files/{$attachment->id}")->assertForbidden();
    $this->actingAs($pemilik)->get($attachment->url())->assertOk();
    $this->actingAs(User::factory()->create(['role' => 'staf']))->get($attachment->url())->assertForbidden();
});
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=AttachmentTest`
Expected: FAIL — class `AttachmentService` tidak ada.

- [ ] **Step 3: Implementasi**

Migrasi: morph `attachable`, `path`, `kind` enum, `uploaded_by` FK users nullable, `created_at`+`updated_at`.
`AttachmentService::store()`: `Image::read($file->getRealPath())->scaleDown(width: $maxWidth)` lalu `->toJpeg(75)` ke `Storage::disk('local')->put($path, ...)`; path `attachments/YYYY/MM/{uuid}.jpg`. Validasi tipe berkas dilakukan di Request pemanggil, bukan di service.
`purgeExpired()`: ambil `Attachment::where('created_at','<', now()->subMonths($months ?? setting('photo_retention_months')))`, hapus file, hapus baris, kembalikan jumlah.
Controller `show(Attachment $attachment)`: `abort_unless($request->hasValidSignature(), 403)` lalu cek pemilik/admin/manager ops, `return Storage::disk('local')->download($attachment->path)`.
`routes/console.php`: `Schedule::job(new PurgeExpiredAttachments)->dailyAt('02:00')`.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan migrate && php artisan test --filter=AttachmentTest`
Expected: PASS.

- [ ] **Step 5: Test berkas tidak sah (Review Focus #5)**

```php
test('service menolak berkas yang bukan gambar', function () {
    $file = UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf');

    expect(fn () => app(AttachmentService::class)->store($file, Branch::factory()->create(), AttachmentKind::Nota))
        ->toThrow(\Throwable::class);
});
```

Catat: `store()` hanya dipanggil setelah `mimes:jpg,jpeg,png,webp|max:8192` lolos di Request pemakai. Test ini memastikan input non-gambar gagal keras, bukan diam-diam tersimpan.

- [ ] **Step 6: Commit**

```bash
git add database/migrations app/Models/Attachment.php app/Services app/Jobs app/Http/Controllers/Files routes tests/Feature/Foundation/AttachmentTest.php
git commit -m "feat: attachment privat + resize + retensi 2 bulan"
```

---

### Task 9: Service export xlsx dan route export generik

**Files:**
- Create: `app/Support/ExcelExport.php`, `app/Http/Controllers/Exports/ExportController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Foundation/ExcelExportTest.php`

**Interfaces:**
- Produces: `ExcelExport::download(string $filename, array $headers, iterable $rows): StreamedResponse` — `$rows` berisi array nilai sejajar `$headers`. Route `exports.download` dengan parameter `subject` (`branches|users|items|...`) memakai registry `config('exports.php')` = `['branches' => [BranchExport::class, 'columns' => [...]]]`. Semua modul berikutnya menambah entri registry, bukan membuat controller baru.

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Foundation/ExcelExportTest.php
use App\Models\Branch;
use App\Models\User;

test('export cabang menghasilkan berkas xlsx', function () {
    $this->seed();
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->get('/exports/branches');

    $response->assertOk();
    expect($response->headers->get('content-type'))
        ->toContain('spreadsheetml.sheet')
        ->and(substr($response->streamedContent(), 0, 2))->toBe('PK');
});

test('role tanpa akses tidak bisa export', function () {
    $this->actingAs(User::factory()->create(['role' => 'staf']))
        ->get('/exports/branches')->assertForbidden();
});
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=ExcelExportTest`
Expected: FAIL — route `/exports/branches` tidak ada.

- [ ] **Step 3: Implementasi**

`ExcelExport::download()` memakai `OpenSpout\Writer\XLSX\Writer` ke `php://output`, header baris pertama, `StreamedResponse` dengan `Content-Disposition: attachment; filename="..."`.
`config/exports.php`: `'branches' => ['ability' => 'branch.viewAny', 'columns' => ['Nama','Alamat','Latitude','Longitude','Radius','Aktif'], 'query' => fn () => Branch::query()]` — bentuk `columns` dan `query` sebagai closure supaya tiap modul bisa menambah tanpa menyentuh controller.
`ExportController::download(string $subject)` membaca registry, `Gate::authorize($ability)`, lalu streaming.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test --filter=ExcelExportTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Support/ExcelExport.php app/Http/Controllers/Exports config/exports.php routes/web.php tests/Feature/Foundation/ExcelExportTest.php
git commit -m "feat: service export xlsx + registry per tabel"
```

---

### Task 10: Layout per role dan sidebar dari `config/menu.php`

**Files:**
- Create: `config/menu.php`, `resources/views/partials/sidebar.blade.php`
- Modify: `resources/views/layouts/app.blade.php`, `resources/views/dashboards/*.blade.php`
- Test: `tests/Feature/Foundation/SidebarTest.php`

**Interfaces:**
- Produces: entri menu `['label' => string, 'route' => string, 'icon' => string, 'menu' => StaffMenu::value|null, 'roles' => Role[]]`. Sidebar menyaring: role cocok, dan untuk role staf hanya menu yang ada di `staff_menus` (entri dengan `menu` non-null). Admin & manager ops melihat menu penuh modulnya.

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Foundation/SidebarTest.php
use App\Models\User;

test('staf hanya melihat menu yang di-checklist', function () {
    $staf = User::factory()->create(['role' => 'staf', 'staff_menus' => ['pemakaian_stok']]);

    $response = $this->actingAs($staf)->get('/staff/dashboard');

    $response->assertSee('Pemakaian Stok')
        ->assertDontSee('Tukar Shift');
});

test('admin melihat menu master data, staf tidak', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/dashboard')
        ->assertSee('Master Cabang')
        ->assertSee('Master Pengguna');
});
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=SidebarTest`
Expected: FAIL — menu belum dirender dari config.

- [ ] **Step 3: Implementasi**

`config/menu.php` berisi daftar grup: `Master Data` (cabang, pengguna, barang) untuk `admin`, `Staff` (jadwal, presensi, cuti, penilaian) untuk `staf` dengan kunci `menu`, dll. Hanya entri yang route-nya sudah ada yang dirender (`Route::has()`).
`sidebar.blade.php` memfilter dengan `collect(config('menu'))->filter(...)` dan menyorot item aktif via `request()->routeIs()`.
`layouts/app.blade.php` memanggil partial sidebar; hapus sidebar hardcoded yang ada sekarang.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test --filter=SidebarTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add config/menu.php resources/views tests/Feature/Foundation/SidebarTest.php
git commit -m "feat: sidebar per role dari config menu"
```

---

### Task 11: CRUD cabang (Policy + export)

**Files:**
- Create: `app/Policies/BranchPolicy.php`, `app/Http/Controllers/Admin/BranchController.php`, `app/Http/Requests/Admin/BranchRequest.php`, `resources/views/branches/index.blade.php`, `resources/views/branches/form.blade.php`
- Modify: `routes/web.php`, `config/exports.php`
- Test: `tests/Feature/Admin/BranchCrudTest.php`

**Interfaces:**
- Produces: route resource `admin.branches.*` (`index`, `create`, `store`, `edit`, `update`, `destroy`). `BranchPolicy`: `viewAny` → admin; `create/update/delete` → admin; `view` → admin atau manager (dipakai modul lain).
- Consumes: `Branch`, `ExcelExport`, sidebar entri `Master Cabang`.

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Admin/BranchCrudTest.php
use App\Models\Branch;
use App\Models\User;

test('admin bisa membuat cabang', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post('/admin/branches', [
        'name' => 'Rawamangun Utama',
        'address' => 'Jl. Ahmad Yani 1',
        'latitude' => -6.1930,
        'longitude' => 106.8800,
        'radius_m' => 150,
        'is_active' => true,
    ])->assertRedirect('/admin/branches');

    expect(Branch::where('name', 'Rawamangun Utama')->exists())->toBeTrue();
});

test('validasi menolak nama ganda', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Branch::factory()->create(['name' => 'Rawamangun Utama']);

    $this->actingAs($admin)->post('/admin/branches', [
        'name' => 'Rawamangun Utama',
        'latitude' => -6.1930,
        'longitude' => 106.8800,
        'radius_m' => 150,
    ])->assertSessionHasErrors('name');
});

test('cabang yang masih punya staf tidak bisa dihapus', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $branch = Branch::factory()->create();
    User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id]);

    $this->actingAs($admin)->delete("/admin/branches/{$branch->id}")
        ->assertSessionHasErrors('branch');

    expect(Branch::find($branch->id))->not->toBeNull();
});

test('manager tidak bisa menghapus cabang', function () {
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);

    $this->actingAs($manager)->delete('/admin/branches/1')->assertForbidden();
});
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=BranchCrudTest`
Expected: FAIL — route tidak ada (404).

- [ ] **Step 3: Implementasi**

`BranchRequest::rules()`: `name` `required|string|max:100|unique:branches,name,{id}`, `latitude` `required|numeric|between:-90,90`, `longitude` `required|numeric|between:-180,180`, `radius_m` `required|integer|min:50|max:1000`, `is_active` `boolean`. Pesan Bahasa Indonesia.
`BranchController`: `index` (paginate 15 + tombol export), `store/update` (log otomatis via trait), `destroy` menolak kalau `$branch->users()->exists()` dengan `back()->withErrors(['branch' => 'Cabang masih punya karyawan aktif.'])`.
Blade: tabel + form (komponen `ui/form-input` yang sudah ada).

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test --filter=BranchCrudTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Policies app/Http/Controllers/Admin app/Http/Requests resources/views/branches routes/web.php config/exports.php tests/Feature/Admin
git commit -m "feat: CRUD cabang dengan policy dan export"
```

---

### Task 12: CRUD pengguna — admin→manager, manager ops→staf

**Files:**
- Create: `app/Policies/UserPolicy.php`, `app/Http/Controllers/Admin/UserController.php`, `app/Http/Requests/Admin/UserRequest.php`, `resources/views/users/index.blade.php`, `resources/views/users/form.blade.php`
- Modify: `routes/web.php`, `config/exports.php`, `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/Admin/UserCrudTest.php`

**Interfaces:**
- Produces: route resource `admin.users.*`. `UserPolicy::createManager(User $actor)`, `createStaff(User $actor)`, `update`, `viewAny`.
  Aturan: admin membuat/mengedit **manager** (divisi wajib, cabang null); manager ops membuat/mengedit **staf** (cabang wajib, `staff_menus` dari checklist, `is_leader` boleh true). Admin tidak boleh membuat staf; manager tidak boleh membuat manager; tidak ada role yang bisa membuat `admin`/`admin_compro` lewat UI.

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Admin/UserCrudTest.php
use App\Models\Branch;
use App\Models\User;

test('admin membuat akun manager dengan divisi', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post('/admin/users', [
        'name' => 'Manager Baru',
        'email' => 'mgr.baru@takana.test',
        'phone' => '081200000099',
        'password' => 'password123',
        'role' => 'manager',
        'division' => 'purchasing',
    ])->assertRedirect('/admin/users');

    $manager = User::where('email', 'mgr.baru@takana.test')->first();
    expect($manager->role)->toBe('manager')
        ->and($manager->division)->toBe('purchasing')
        ->and($manager->branch_id)->toBeNull();
});

test('manager ops membuat staf dengan cabang dan checklist menu', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);
    $branch = Branch::factory()->create();

    $this->actingAs($ops)->post('/admin/users', [
        'name' => 'Staf Baru',
        'email' => 'staf.baru@takana.test',
        'phone' => '081200000098',
        'password' => 'password123',
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_leader' => true,
        'staff_menus' => ['pemakaian_stok', 'penilaian_karyawan'],
    ])->assertRedirect('/admin/users');

    $staf = User::where('email', 'staf.baru@takana.test')->first();
    expect($staf->branch_id)->toBe($branch->id)
        ->and($staf->is_leader)->toBeTrue()
        ->and($staf->staff_menus)->toContain('penilaian_karyawan');
});

test('staf tanpa cabang ditolak validasi', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);

    $this->actingAs($ops)->post('/admin/users', [
        'name' => 'Staf Tanpa Cabang', 'email' => 's@takana.test', 'phone' => '0812',
        'password' => 'password123', 'role' => 'staf',
    ])->assertSessionHasErrors('branch_id');
});

test('admin tidak bisa membuat akun staf', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post('/admin/users', [
        'name' => 'X', 'email' => 'x@takana.test', 'phone' => '0812', 'password' => 'password123',
        'role' => 'staf', 'branch_id' => Branch::factory()->create()->id,
    ])->assertForbidden();
});

test('menu staf dengan nilai tak dikenal ditolak', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);

    $this->actingAs($ops)->post('/admin/users', [
        'name' => 'Y', 'email' => 'y@takana.test', 'phone' => '0812', 'password' => 'password123',
        'role' => 'staf', 'branch_id' => Branch::factory()->create()->id,
        'staff_menus' => ['hapus_semua'],
    ])->assertSessionHasErrors('staff_menus.0');

    expect(User::where('email', 'y@takana.test')->exists())->toBeFalse();
});

test('mengedit pengguna tanpa mengubah email tidak ditolak unique', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);

    $this->actingAs($admin)->put("/admin/users/{$manager->id}", [
        'name' => 'Nama Baru', 'email' => $manager->email, 'phone' => '0812111',
        'role' => 'manager', 'division' => 'keuangan', 'is_active' => true,
    ])->assertRedirect('/admin/users');

    expect($manager->fresh()->name)->toBe('Nama Baru');
});
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=UserCrudTest`
Expected: FAIL — route tidak ada.

- [ ] **Step 3: Implementasi**

`UserRequest::rules()`: `role` `required|in:manager,staf`; `division` `required_if:role,manager|in:operasional,keuangan,purchasing`; `branch_id` `required_if:role,staf|exists:branches,id`; `staff_menus` `array`; `staff_menus.*` `in:` semua nilai `StaffMenu`; `email` `required|email|unique:users,email,{id}`; `password` `nullable|min:8` saat update. `is_leader` hanya relevan untuk staf.
`UserPolicy`: `createManager` → `$actor->role === Role::Admin`; `createStaff` → `$actor->role === 'manager' && $actor->division === 'operasional'`; `update` → admin (target manager/admin_compro) atau manager ops (target staf). `before()` memberi admin semua kecuali dua ability pembuatan di atas (dicek eksplisit lebih dulu).
`UserController`: `index` filter role/cabang + export; `store` set `branch_id = null` untuk manager; `update` log otomatis. Manager ops hanya melihat staf cabangnya? Tidak — manager ops lintas cabang, jadi melihat semua staf.
Seeder: isi 1 manager per divisi + 1 admin compro + 12 staf tersebar di 4 cabang, 1 leader per cabang.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan migrate:fresh --seed && php artisan test --filter=UserCrudTest`
Expected: PASS (6 tests).

- [ ] **Step 5: Commit**

```bash
git add app/Policies/UserPolicy.php app/Http/Controllers/Admin/UserController.php app/Http/Requests/Admin/UserRequest.php resources/views/users routes/web.php config/exports.php database/seeders tests/Feature/Admin/UserCrudTest.php
git commit -m "feat: CRUD pengguna dengan wewenang admin vs manager ops"
```

---

### Task 13: CRUD barang dengan harga satuan turunan

**Files:**
- Create: `database/migrations/2026_12_19_000600_create_items_table.php`, `app/Models/Item.php`, `database/factories/ItemFactory.php`, `app/Policies/ItemPolicy.php`, `app/Http/Controllers/Admin/ItemController.php`, `app/Http/Requests/Admin/ItemRequest.php`, `resources/views/items/index.blade.php`, `resources/views/items/form.blade.php`
- Modify: `routes/web.php`, `config/exports.php`, `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/Admin/ItemCrudTest.php`

**Interfaces:**
- Produces: `items` — `name`, `unit` (ItemUnit), `package_qty` decimal(12,3), `package_price` decimal(15,2), `unit_price` decimal(15,2), `min_stock` decimal(12,3) default 0, `is_active`. `Item::recalculateUnitPrice(): void` → `unit_price = package_qty > 0 ? package_price / package_qty : 0`, dipanggil di observer `saving`. Route `admin.items.*`.

- [ ] **Step 1: Tulis test yang gagal**

```php
// tests/Feature/Admin/ItemCrudTest.php
use App\Models\Item;
use App\Models\User;

test('harga satuan dihitung dari harga kemasan', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post('/admin/items', [
        'name' => 'Susu UHT',
        'unit' => 'liter',
        'package_qty' => 12,
        'package_price' => 120000,
        'min_stock' => 6,
    ])->assertRedirect('/admin/items');

    $item = Item::where('name', 'Susu UHT')->first();
    expect((float) $item->unit_price)->toBe(10000.0);
});

test('harga satuan ikut berubah saat harga kemasan diedit', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $item = Item::factory()->create(['package_qty' => 12, 'package_price' => 120000]);

    $this->actingAs($admin)->put("/admin/items/{$item->id}", [
        'name' => $item->name, 'unit' => $item->unit->value,
        'package_qty' => 12, 'package_price' => 240000, 'min_stock' => 6,
    ])->assertRedirect('/admin/items');

    expect((float) $item->fresh()->unit_price)->toBe(20000.0);
});

test('package_qty nol ditolak', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post('/admin/items', [
        'name' => 'Kopi', 'unit' => 'kg', 'package_qty' => 0, 'package_price' => 100000,
    ])->assertSessionHasErrors('package_qty');
});

test('staf tidak bisa menambah barang', function () {
    $this->actingAs(User::factory()->create(['role' => 'staf']))
        ->post('/admin/items', ['name' => 'X'])->assertForbidden();
});
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=ItemCrudTest`
Expected: FAIL — tabel `items` tidak ada.

- [ ] **Step 3: Implementasi**

Migrasi sesuai interface (`unit` enum dari `ItemUnit::cases()`), index `is_active`.
`Item`: cast `unit => ItemUnit::class`, `package_qty/package_price/unit_price/min_stock => 'decimal:3'` (harga `decimal:2`), `booted()` → `static::saving(fn ($item) => $item->recalculateUnitPrice())`.
`ItemRequest`: `package_qty` `required|numeric|gt:0`, `package_price` `required|numeric|min:0`, `unit` `required|in:...`, `min_stock` `required|numeric|min:0`.
`ItemPolicy`: admin penuh; manager purchasing `viewAny`+`view` saja (dipakai P5).
Seeder: 8 bahan nyata (susu UHT, biji arabika, cup 12oz, gula, sirup, matcha, es batu, plastik takeaway) dengan kemasan realistis.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan migrate:fresh --seed && php artisan test --filter=ItemCrudTest`
Expected: PASS.

- [ ] **Step 5: Jalankan seluruh test suite**

Run: `php artisan test`
Expected: PASS semua. Kalau ada yang merah karena test lama memakai kolom `branch`, perbaiki di task ini dan sebutkan di commit.

- [ ] **Step 6: Commit**

```bash
git add database/migrations app/Models/Item.php database/factories/ItemFactory.php app/Policies/ItemPolicy.php app/Http/Controllers/Admin/ItemController.php app/Http/Requests/Admin/ItemRequest.php resources/views/items routes/web.php config/exports.php database/seeders tests
git commit -m "feat: master barang dengan harga satuan turunan"
```

---

## Ringkasan Deliverable P0–P1

Setelah 13 task: 4 role bisa login ke dashboard masing-masing, sidebar mengikuti role dan checklist menu staf, admin punya CRUD cabang + manager + barang, manager ops punya CRUD staf, semua perubahan master ter-log, semua tabel punya export xlsx, dan setiap berkas yang diunggah privat serta otomatis terhapus setelah 2 bulan.

Modul berikutnya (P2 shift & jadwal, P3 presensi, P4 cuti, P5 stok & pengadaan, P6 kas, P7 audit, P8 penilaian, P9 SOP, P10 log aktivitas, P11 compro) ditulis sebagai plan terpisah di atas fondasi ini.
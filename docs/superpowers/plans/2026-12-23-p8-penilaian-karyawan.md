# P8 — Penilaian Karyawan — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` atau `superpowers:executing-plans` untuk mengeksekusi plan ini task-by-task. Setiap langkah memakai checkbox (`- [ ]`) untuk tracking.
>
> **Status awal**: P7 (audit 12 bulan) selesai + perbaikan pasca-audit sudah di `dev` = `041e98b`, sinkron `origin/dev`. Suite saat ini: **427 tests, 426 passed, 1 skipped, 2016 assertions**; `--filter='Cash'` 124 passed / 716 assertions. Working tree bersih.
>
> **Cara pakai**: kerjakan Task 1–8 berurutan. Setiap task wajib TDD (test merah → implementasi → hijau), lalu commit sendiri. Jangan lompat task.

**Goal:** Membangun modul **penilaian karyawan** (PRD FR-12): leader cabang menilai staf cabangnya per periode (`2026-12`) dengan skor 1–5 per kriteria dari `settings.evaluation_criteria` plus catatan, sistem menyimpan rata-rata sebagai `total_score`, admin & manager operasional mendapat rekap + export, dan **yang dinilai tidak bisa melihat skornya**.

**Architecture:** Satu tabel baru (`employee_evaluations`) menyimpan hasil, dengan skor per kriteria di kolom JSON — bukan tabel pivot — karena himpunan kriteria kecil, berasal dari satu setting, dan tidak pernah di-query massal (alasan sama seperti `users.staff_menus` di design doc §7). Kriteria **tidak disalin** ke tabel: selalu dibaca dari `settings.evaluation_criteria` saat form dibuka, sedangkan hasil yang sudah tersimpan menyimpan kunci kriteria apa adanya supaya penilaian lama tetap terbaca setelah admin mengubah daftar kriteria. Wewenang ditegakkan di `EmployeeEvaluationPolicy` + middleware `role:`/`staff-menu:`; Blade hanya menyembunyikan. Tidak ada perhitungan di controller: satu kelas baca `EvaluationQuery` melayani daftar leader, rekap, dan export.

**Tech Stack:** Laravel 13, PHP 8.4, MySQL (test: SQLite `:memory:`), Blade + Tailwind 4 via Vite, Pest 5, OpenSpout, vanilla JS.

**Spec:** `prd_development_takana-coffee-project.md` §2.3 (baris "Penilaian karyawan" + catatan `*`), §3 (checklist menu staf), §6.12 (FR-12), §8.1–§8.2; `docs/superpowers/specs/2026-12-19-takana-operational-system-design.md` §8.9; plan P7 (`docs/superpowers/plans/2026-12-23-p7-audit.md`) sebagai pola fase.

## Sumber acuan

- **FR-12.1**: "Leader mengisi penilaian staf cabangnya per periode (`2026-12`), skor 1–5 per kriteria dari `settings.evaluation_criteria` (default 5 aspek), plus catatan. **Tidak bisa menilai diri sendiri atau manager.**"
- **FR-12.2**: "`total_score` = rata-rata skor. **Unique per evaluator+subject+periode.**"
- **FR-12.3**: "Hasil hanya terlihat admin & manager ops. **Yang dinilai tidak bisa melihat skornya.**"
- **§2.3 matriks**: `Penilaian karyawan` → admin **lihat**, manager operasional **lihat**, manager keuangan/purchasing/compro **–**, staf **isi**, staf non-leader **–**.
- **§3 (checklist menu)**: "`penilaian_karyawan` (**hanya muncul kalau staf ditandai leader**). Menu tidak dicentang = tidak dirender di sidebar **dan** ditolak middleware, bukan disembunyikan saja."
- **design doc §8.9**: kolom `evaluator_id`, `subject_id`, `period`, `scores` JSON, `total_score`, `note`, unique(evaluator,subject,period); "Leader hanya bisa menilai staf **di cabangnya**, bukan dirinya, bukan manager."
- **§8.1**: "export Excel di semua tabel" → rekap penilaian juga diekspor, walau FR-12 tidak menyebut eksplisit.
- Reuse P0–P7: pola Gate+Policy di `AppServiceProvider`, `config/menu.php` + `partials/sidebar.blade.php` (ikon `star` sudah ada), `config/exports.php` + `ExportController`, `setting()` helper (`app/Support/helpers.php`), `LogsActivity` trait, komponen `x-ui.breadcrumb`/`x-ui.form-input`, helper test `readXlsxRows()`, pola controller `Staff\*` + `Manager\*`.

## Goal yang dapat dilakukan lewat UI

1. Staf leader membuka **Penilaian Karyawan** dari sidebar, melihat daftar penilaian yang pernah ia isi per periode.
2. Leader memilih periode (default bulan berjalan), melihat daftar staf cabangnya, lalu mengisi skor 1–5 untuk setiap kriteria (dari setting) + catatan; rata-rata dihitung sistem.
3. Leader membuka detail penilaian yang sudah ia isi dan memperbaikinya (satu baris per evaluator+subject+periode, bukan duplikat).
4. Leader **tidak** melihat dirinya sendiri atau manager di daftar subjek, dan **tidak** bisa menilai staf cabang lain (403).
5. Admin dan manager operasional membuka **Rekap Penilaian**: filter periode & cabang, melihat skor per kriteria, rata-rata, penilai, dan catatan; tanpa tombol "isi".
6. Admin/manager operasional mengunduh XLSX rekap yang angkanya identik dengan layar.
7. Staf yang dinilai membuka `/staff/evaluations` → **tidak** menemukan skornya; memanggil URL penilaian orang lain → 403. Manager keuangan/purchasing dan admin compro → 403.

## Kondisi saat ini — hasil penelitian

Sudah tersedia dan dipakai ulang:

| Bagian | Bukti |
|---|---|
| Menu staf sudah dideklarasikan | `app/Enums/StaffMenu.php` — `PenilaianKaryawan = 'penilaian_karyawan'`, label `Penilaian Karyawan` |
| Entri sidebar sudah ada | `config/menu.php` grup **Menu Staf** baris 52: `['label' => StaffMenu::PenilaianKaryawan->label(), 'route' => 'staff.evaluations.index', 'icon' => 'star', 'roles' => ['staf'], 'menu' => penilaian_karyawan]` — **route belum ada**, dirender `aria-disabled` oleh sidebar |
| Whitelist rute belum ada | `tests/Feature/Cash/CashMenuTest.php:32-41` memuat `staff.evaluations.index`, dan baris 144 memaku `toHaveCount(5)` |
| Kriteria default | `database/seeders/SettingsSeeder.php:21` — `evaluation_criteria` = JSON `["Kedisiplinan","Kualitas Kerja","Kerja Sama","Inisiatif","Kehadiran"]`, group `json` |
| Pembacaan setting | `app/Support/helpers.php` — `setting('evaluation_criteria', [])` otomatis `json_decode` untuk group `json` |
| Flag leader & cabang | `app/Models/User.php` — `is_leader` (cast bool), `branch_id`, `role`, `hasStaffMenu()`, `isBranchStaff()` |
| Middleware menu staf | `app/Http/Middleware/EnsureStaffMenu.php` — staf tanpa menu → 403; role lain diteruskan (wewenang tetap di Policy) |
| Pola audit log | `app/Models/Concerns/LogsActivity.php` — create/update/delete menulis `activity_logs` |
| Pola export | `config/exports.php` (subject `attendances` pakai `query`, `audit_monthly` pakai `rows`), `ExportController`, `readXlsxRows()` di `tests/Pest.php` |
| Ikon sidebar | `resources/views/partials/sidebar.blade.php` — `$sidebarIcons['star']` sudah ada |
| Pola halaman staf | `resources/views/stock-usages/{index,form}.blade.php`, `resources/views/leaves/{index,form,show}.blade.php` |
| Referensi waktu | `routes/web.php` grup `role:staf` baris 88–91 & 190–200; grup `role:admin,manager` untuk rekap |

Gap yang wajib dibereskan:

| ID | Gap | Dampak | Task |
|---|---|---|---|
| B1 | Tidak ada tabel/model `employee_evaluations` | Fitur tidak punya tempat menyimpan | T1 |
| B2 | Tidak ada cara membaca kriteria sebagai daftar tervalidasi | Form tidak tahu aspek apa yang dinilai | T1 |
| B3 | Tidak ada aturan siapa boleh menilai siapa | Leader bisa menilai diri sendiri / staf cabang lain / manager | T2 |
| B4 | Tidak ada validasi skor 1–5 terhadap kriteria aktif | Skor liar masuk JSON, rata-rata menyesatkan | T2 |
| B5 | Tidak ada halaman/route leader (index/create/store/show/edit/update) | FR-12.1 tidak bisa dipakai | T3 |
| B6 | Tidak ada rekap admin & manager ops | FR-12.3 (sisi "admin & manager ops") tidak terpenuhi | T4 |
| B7 | Menu `staff.evaluations.index` masih `aria-disabled`, whitelist masih 5 | Fitur tidak bisa dijangkau dari sidebar | T5 |
| B8 | Menu `penilaian_karyawan` bisa dicentang untuk staf non-leader | Beda dengan §3 "hanya muncul kalau staf ditandai leader" | T2 (validasi) |
| B9 | Tidak ada export rekap | §8.1 "export Excel di semua tabel" belum terpenuhi | T6 |
| B10 | Belum ada test yang membuktikan yang dinilai tidak bisa melihat skornya | Risiko wewenang bocor (§9) | T7 |

---

### Task 1 — Skema, model, dan kriteria penilaian

**Masalah:** belum ada tempat menyimpan penilaian, dan belum ada satu sumber tunggal untuk daftar kriteria + periode.

**Files:**

- Create: `database/migrations/2026_12_23_000100_create_employee_evaluations_table.php`, `app/Models/EmployeeEvaluation.php`, `app/Support/EvaluationQuery.php`, `tests/Feature/Evaluation/EvaluationModelTest.php`.
- Modify: `database/seeders/SettingsSeeder.php` **hanya bila** baris `evaluation_criteria` ternyata belum ada (saat ini sudah ada — jangan diubah nilainya).

**Interfaces:**

- Migration `employee_evaluations`:
  - `id`, `evaluator_id` (FK `users`, `restrictOnDelete`), `subject_id` (FK `users`, `cascadeOnDelete`), `period` (`string(7)` — `Y-m`), `scores` (`json`), `total_score` (`decimal(4,2)`), `note` (`text`, nullable), `timestamps`.
  - `unique(['evaluator_id','subject_id','period'])`, index `['subject_id','period']`, index `['period']`.
  - Tidak ada `branch_id`: cabang dibaca dari `subject.branch_id` (design doc §8.9 tidak mencantumkannya; menyimpannya akan menjadi salinan yang bisa basi saat staf pindah cabang).
- `EmployeeEvaluation` — `$fillable` (`evaluator_id`, `subject_id`, `period`, `scores`, `total_score`, `note`), cast `scores => array`, `total_score => float`, relasi `evaluator()`, `subject()` (keduanya `belongsTo(User::class, ...)`), `periodLabel(): string` (`Carbon::parse($period.'-01')->translatedFormat('M Y')` → `Des 2026`), `static averageFor(array $scores): float` (`round(array_sum/ count, 2)`, 0 bila kosong), `use LogsActivity`.
- `EvaluationQuery::criteria(): array` — daftar kriteria aktif dari `setting('evaluation_criteria', [])`, dinormalisasi: `array_values(array_unique(array_filter(array_map('trim', (array) $value))))`; bila kosong/rusak → fallback 5 kriteria default yang sama dengan seeder. **Satu-satunya** tempat kriteria dibaca.
- `EvaluationQuery::period(?string $period): string` — `Y-m` valid (`^\d{4}-(0[1-9]|1[0-2])$`) dan tidak di masa depan; selain itu `now()->format('Y-m')`. (Pola sama `AuditQuery::window()`, tapi tanpa jendela 12 bulan.)
- `EvaluationQuery::periods(): array` — daftar `Y-m` untuk dropdown: 12 bulan terakhir sampai bulan berjalan, urut menurun.
- `EvaluationQuery::subjectsFor(User $leader, string $period): Collection` — staf aktif di `$leader->branch_id`, `id != $leader->id`, `role = 'staf'`, dengan flag `evaluated` (sudah ada baris evaluator+subject+periode) lewat `withExists`. Urut `name`.
- `EvaluationQuery::forLeader(User $leader, Request $request): Builder` — `where('evaluator_id', $leader->id)`, filter `period` (default bulan berjalan) & `subject_id`, urut `period` desc lalu `subject.name`.
- `EvaluationQuery::recap(Request $request): Builder` — semua baris untuk admin/manager ops, `with(['evaluator','subject.branch'])`, filter `period` (kosong = semua), `branch_id` (via `whereHas('subject', ...)`), `user_id` (subject), urut `period` desc lalu `subject.name`.
- `EvaluationQuery::columns(): array` — kolom tabel **dan** export: `Periode`, `Cabang`, `Karyawan`, `Penilai`, {setiap kriteria}, `Rata-rata`, `Catatan`. Kunci kriteria dinamis dari `criteria()`.

**Langkah:**

- [x] 1.1 Tulis `EvaluationModelTest`: `criteria()` mengembalikan 5 default saat setting kosong dan mengembalikan nilai setting saat diisi (mis. 3 aspek) **tanpa duplikat/spasi**; `period('2026-06')` = `2026-06`, `period('2026-13')`/`period('2027-01')`/`period('abc')` = bulan berjalan; `periodLabel()` = `Jun 2026`; `averageFor([4,5,3])` = `4.0` dan `averageFor([])` = `0.0`; unique(evaluator,subject,period) menolak baris kedua (`QueryException`); `subjectsFor()` tidak memuat leader sendiri, tidak memuat manager, tidak memuat staf cabang lain, dan menandai `evaluated = true` untuk yang sudah dinilai di periode itu.
- [x] 1.2 Jalankan `php artisan test --filter='EvaluationModelTest'`; expected **RED**.
- [x] 1.3 Buat migration + model + `EvaluationQuery` (bagian kriteria/periode/subjek saja).
- [x] 1.4 Jalankan `--filter='EvaluationModelTest'`; expected **PASS**. Full suite + `vendor/laravel/pint/builds/pint` pada file yang berubah.
- [x] 1.5 Commit `feat: tambah skema dan kriteria penilaian karyawan`.

**Acceptance:** satu tempat membaca kriteria; periode selalu tervalidasi; rata-rata dihitung dari skor; kombinasi evaluator+subject+periode dijamin unik oleh database, bukan oleh controller.

---

### Task 2 — Wewenang, request validation, dan penjagaan checklist menu

**Masalah:** belum ada aturan siapa boleh menilai siapa, dan menu `penilaian_karyawan` masih bisa dicentang untuk staf non-leader.

**Files:**

- Create: `app/Policies/EmployeeEvaluationPolicy.php`, `app/Http/Requests/Staff/EvaluationRequest.php`, `tests/Feature/Evaluation/EvaluationPolicyTest.php`.
- Modify: `app/Providers/AppServiceProvider.php` (gate `evaluation.*`), `app/Http/Requests/Admin/UserRequest.php` (aturan leader-only), `tests/Feature/Admin/UserCrudTest.php` (test tambahan, assertion lama tidak dilonggarkan).

**Interfaces:**

- `EmployeeEvaluationPolicy`:
  - `viewAny(User $user): bool` — `admin` **atau** manager operasional **atau** (`staf` && `is_leader` && `hasStaffMenu(PenilaianKaryawan)`).
  - `create(User $user, User $subject): bool` — `staf` && `is_leader` && `hasStaffMenu(...)` && `subject->role === 'staf'` && `subject->branch_id === $user->branch_id` && `subject->id !== $user->id` && `subject->is_active`.
  - `view(User $user, EmployeeEvaluation $evaluation): bool` — `admin` **atau** manager operasional **atau** `evaluation->evaluator_id === $user->id`. **Yang dinilai selalu `false`** — termasuk bila ia kebetulan leader di cabang lain.
  - `update(User $user, EmployeeEvaluation $evaluation): bool` — hanya `evaluation->evaluator_id === $user->id` (admin "lihat" saja, manager ops "lihat" saja — tidak boleh menyunting hasil orang lain).
  - `report(User $user): bool` — `admin` **atau** manager operasional.
- Gate: `evaluation.viewAny`, `evaluation.create`, `evaluation.view`, `evaluation.update`, `evaluation.report` → method policy di atas, diletakkan setelah blok `cash.*` di `AppServiceProvider`.
- `EvaluationRequest`:
  - `authorize()`: `create` → `Gate::allows('create', [EmployeeEvaluation::class, User::find($this->input('subject_id'))])`; `update` → `Gate::allows('update', $this->route('evaluation'))`.
  - `rules()`: `subject_id` (`required`,`integer`,`exists:users,id`), `period` (`required`,`regex:/^\d{4}-(0[1-9]|1[0-2])$/`), `scores` (`required`,`array`,`min:1`), `scores.*` (`required`,`integer`,`between:1,5`), `note` (`nullable`,`string`,`max:1000`).
  - `withValidator()`/`after()`: setiap kriteria dari `EvaluationQuery::criteria()` **wajib** ada di `scores` (`scores.<kriteria>.required` dengan pesan "Skor <kriteria> wajib diisi."); kunci `scores` di luar kriteria aktif ditolak ("Kriteria tidak dikenal."); `period` tidak boleh masa depan ("Periode tidak boleh masa depan.").
  - Pesan Bahasa Indonesia untuk semua aturan.
- `Admin\UserRequest` — tambahan `after()`: bila `role === 'staf'` dan `staff_menus` memuat `penilaian_karyawan` tetapi `is_leader` tidak dicentang → error `staff_menus` "Menu Penilaian Karyawan hanya untuk staf yang ditandai leader cabang."

**Langkah:**

- [x] 2.1 Tulis `EvaluationPolicyTest`: matriks lengkap `viewAny`/`report` (admin `true`, manager operasional `true`, manager keuangan & purchasing `false`, staf leader+menu `true`, staf non-leader `false`, staf leader tanpa menu `false`, admin_compro `false`); `create` (leader→staf cabangnya `true`; leader→diri sendiri `false`; leader→staf cabang lain `false`; leader→manager `false`; leader→staf nonaktif `false`; non-leader→staf `false`); `view` (penilai `true`, admin `true`, manager ops `true`, **yang dinilai `false`**, manager keuangan `false`); `update` (hanya penilai).
- [x] 2.2 Tulis `EvaluationRequest` test di file yang sama: skor kurang dari 5 kriteria → error per kriteria; skor `0`/`6`/`"4"` string → ditolak; kunci liar `scores[Keramahan]` → ditolak; `period` `2027-01` → ditolak; catatan >1000 karakter → ditolak; payload sah → lolos.
- [x] 2.3 Tambah test di `UserCrudTest`: staf dengan `staff_menus: ['penilaian_karyawan']` tanpa `is_leader` → `assertSessionHasErrors('staff_menus')` dan user tidak dibuat; dengan `is_leader: true` → lolos.
- [x] 2.4 Jalankan `php artisan test --filter='EvaluationPolicyTest|UserCrudTest'`; expected **RED** (gate belum ada = error, bukan lulus).
- [x] 2.5 Buat policy + gate + `EvaluationRequest` + aturan `UserRequest`.
- [x] 2.6 Jalankan ulang; expected **PASS**. Full suite + Pint.
- [x] 2.7 Commit `feat: tambah wewenang dan validasi penilaian karyawan`.

**Acceptance:** wewenang diuji per role, bukan hanya disembunyikan; "yang dinilai tidak bisa melihat" terbukti di level policy; menu penilaian hanya sah untuk leader.

**Ruling 1 — admin & manager operasional hanya *melihat*, tidak mengisi.** Matriks §2.3 menulis "lihat" untuk keduanya dan "isi" hanya untuk staf; FR-12.1 hanya menyebut leader yang mengisi. Karena itu `create`/`update` dibatasi ke leader penilai. Konsekuensi: admin yang ingin mengoreksi hasil harus lewat leader cabang, bukan menyunting langsung — kalau owner menghendaki lain, itu perubahan PRD + policy + test, bukan tambalan di controller.

**Ruling 2 — kriteria tidak disalin ke tabel, kunci skor disimpan apa adanya.** Bila admin mengubah `settings.evaluation_criteria` (mis. mengganti "Keramahan" jadi "Kualitas Kerja"), penilaian lama tetap menampilkan aspek yang dulu dinilai; aspek baru muncul sebagai "–" pada rekap periode lama. Alternatif (menyalin kriteria ke tiap baris) menciptakan dua sumber kebenaran dan membuat rekap antar periode tidak bisa dibandingkan. Form hanya meminta kriteria **aktif**; halaman detail/rekap membaca kunci dari `scores` tersimpan.

---

### Task 3 — Halaman leader (daftar, isi, detail, perbaiki)

**Masalah:** aturan sudah ada, tetapi leader belum punya jalan untuk mengisi.

**Files:**

- Create: `app/Http/Controllers/Staff/EvaluationController.php`, `resources/views/evaluations/index.blade.php`, `resources/views/evaluations/form.blade.php`, `resources/views/evaluations/show.blade.php`, `tests/Feature/Evaluation/EvaluationFormTest.php`.
- Modify: `routes/web.php` (grup `role:staf` + `staff-menu:penilaian_karyawan`), `app/Models/User.php` (`evaluationsGiven()` / `evaluationsReceived()` hasMany, opsional tapi dipakai view).

**Interfaces:**

- Route (di grup `['role:staf', 'staff-menu:penilaian_karyawan']`, **rute statis `create` sebelum wildcard `{evaluation}`**, beri komentar penanda seperti blok kas):
  - `GET staff/evaluations` → `staff.evaluations.index`
  - `GET staff/evaluations/create` → `staff.evaluations.create`
  - `POST staff/evaluations` → `staff.evaluations.store`
  - `GET staff/evaluations/{evaluation}` → `staff.evaluations.show`
  - `GET staff/evaluations/{evaluation}/edit` → `staff.evaluations.edit`
  - `PUT staff/evaluations/{evaluation}` → `staff.evaluations.update`
- `EvaluationController::index(Request $request): View` — `Gate::authorize('viewAny', EmployeeEvaluation::class)`; kirim `evaluations` (paginate 15, `withQueryString`), `periods`, `filters` (`period`, `subject_id`), `criteria` (untuk kolom dinamis).
- `create(Request $request)` — `Gate::authorize('viewAny', ...)`; `period = EvaluationQuery::period($request->input('period'))`; kirim `subjects` (`subjectsFor`), `criteria`, `periods`, `period`.
- `store(EvaluationRequest $request)` — `EmployeeEvaluation::updateOrCreate(['evaluator_id' => auth()->id(), 'subject_id' => …, 'period' => …], ['scores' => …, 'total_score' => EmployeeEvaluation::averageFor($scores), 'note' => …])` di dalam `DB::transaction`; redirect `staff.evaluations.show` + `status` "Penilaian tersimpan."
- `show(EmployeeEvaluation $evaluation)` — `Gate::authorize('view', $evaluation)`; kirim `evaluation` (`load(['evaluator','subject.branch'])`) + `criteria`.
- `edit(EmployeeEvaluation $evaluation)` — `Gate::authorize('update', $evaluation)`; kirim `evaluation`, `criteria`, `subjects` (agar subjek/periode tetap terlihat, tidak bisa diubah).
- `update(EvaluationRequest $request, EmployeeEvaluation $evaluation)` — `Gate::authorize('update', ...)`; subjek & periode **tidak** diubah; `scores`/`total_score`/`note` diperbarui; redirect `show`.
- View mengikuti gaya `stock-usages/index.blade.php` (breadcrumb, kartu putih, tabel, filter GET):
  - `index`: filter periode (select dari `periods`) + tombol "Isi Penilaian"; tabel `Periode | Karyawan | Rata-rata | Catatan | Aksi`; empty state "Belum ada penilaian pada periode ini."
  - `form`: header subjek (dropdown staf cabang; yang sudah dinilai untuk periode terpilih tampil `disabled` + label "sudah dinilai") + periode; satu baris input `number` 1–5 per kriteria dari `criteria` dengan label kriteria; textarea catatan; tombol Simpan/Batal. Semua error validasi dirender di bawah field terkait.
  - `show`: kartu identitas (karyawan, cabang, penilai, periode, rata-rata besar), tabel kriteria→skor (dari `scores` tersimpan), catatan, tombol "Perbaiki" di dalam `@can('update', $evaluation)`.
- Tidak ada JS baru; tidak ada `localStorage`.

**Langkah:**

- [x] 3.1 Tulis `EvaluationFormTest`: leader+menu → `GET staff.evaluations.index` 200 memuat nama staf cabangnya; `create` 200 memuat 5 kriteria dari setting dan **tidak** memuat nama leader sendiri/manager/staf cabang lain; `POST` sah → baris dibuat, `total_score` = rata-rata (mis. `4.33`), redirect `show`, `activity_logs` bertambah; `POST` kedua untuk subjek+periode sama → tetap **satu** baris dan nilainya diperbarui (bukan 422/duplikat); `PUT` oleh penilai → skor berubah, `subject_id`/`period` tidak berubah walau dikirim di payload; staf leader **tanpa** menu → 403 semua rute; staf non-leader+menu → 403; manager keuangan/purchasing → 403; admin → 403 untuk `create`/`store` (Ruling 1) tetapi **200** untuk `show` penilaian siapa pun; yang dinilai membuka `show` penilaian dirinya → 403.
- [x] 3.2 Jalankan `--filter='EvaluationFormTest'`; expected **RED**.
- [x] 3.3 Buat controller + 3 view + route; `php artisan route:list --name=evaluations` untuk memastikan urutan `create` di atas `{evaluation}`.
- [x] 3.4 Jalankan ulang; expected **PASS**. Full suite + Pint + `npm run build` (Blade berubah).
- [x] 3.5 Commit `feat: tambah halaman penilaian untuk leader cabang`.

**Acceptance:** leader bisa mengisi, melihat, dan memperbaiki penilaian; satu kombinasi subjek+periode hanya punya satu baris; role lain ditolak sesuai matriks, dan penolakan terjadi di server (403), bukan hanya menu tersembunyi.

---

### Task 4 — Rekap admin & manager operasional

**Masalah:** hasil penilaian belum bisa dibaca pihak yang berhak.

**Files:**

- Create: `app/Http/Controllers/Manager/EvaluationRecapController.php`, `resources/views/evaluations/recap.blade.php`, `tests/Feature/Evaluation/EvaluationRecapTest.php`.
- Modify: `routes/web.php` (grup `role:admin,manager` — wewenang divisi ditegakkan policy).

**Interfaces:**

- Route: `GET evaluations` → `evaluations.index` (nama route sengaja di luar prefiks `staff.` karena dipakai dua role; jangan bertabrakan dengan `staff.evaluations.*`).
- `EvaluationRecapController::index(Request $request): View` — `Gate::authorize('evaluation.report')`; kirim `rows` (`EvaluationQuery::recap($request)->paginate(20)->withQueryString()`), `criteria`, `branches` (`Branch::orderBy('name')`), `periods`, `filters` (`period`, `branch_id`, `user_id`), `summary` (`count`, `average` dari halaman yang sama — bukan query kedua).
- View `recap.blade.php`: breadcrumb + judul "Rekap Penilaian Karyawan" + keterangan "Hanya admin dan manager operasional. Karyawan yang dinilai tidak dapat melihat skornya."; filter periode/cabang/nama; kartu ringkasan (jumlah penilaian, rata-rata); tabel dengan kolom dari `EvaluationQuery::columns()` minus kolom `Catatan` di layar (catatan tampil di tooltip/`<details>` supaya tabel tetap terbaca); empty state.

**Langkah:**

- [x] 4.1 Tulis `EvaluationRecapTest`: admin 200 melihat baris dari beberapa cabang & periode; manager operasional 200; manager keuangan & purchasing 403; staf leader 403; admin_compro 403; filter `period` mempersempit, filter `branch_id` hanya memuat subjek cabang itu, filter `user_id` hanya baris subjek itu; kolom kriteria dirender sesuai setting aktif; halaman **tidak** memuat tombol/link "Isi Penilaian"; rata-rata di kartu = rata-rata baris di halaman.
- [x] 4.2 Jalankan `--filter='EvaluationRecapTest'`; expected **RED**.
- [x] 4.3 Buat controller + view + route.
- [x] 4.4 Jalankan ulang; expected **PASS**. Full suite + Pint + `npm run build`.
- [x] 4.5 Commit `feat: tambah rekap penilaian untuk admin dan manager operasional`.

**Acceptance:** rekap hanya terbuka untuk admin & manager operasional; filter bekerja di server; angkanya berasal dari `EvaluationQuery::recap()` (tidak ada query rekap kedua di Blade).

---

### Task 5 — Menu & penjagaan menu

**Masalah:** leader belum bisa menemukan halaman penilaian di sidebar, dan admin/manager ops belum punya rekap.

**Files:**

- Modify: `config/menu.php`, `tests/Feature/Cash/CashMenuTest.php` (whitelist 5 → 4), `tests/Feature/Evaluation/EvaluationMenuTest.php` (baru).

**Interfaces:**

- `config/menu.php`:
  - Grup **Operasional**, setelah `Transfer Stok`: `['label' => 'Penilaian Karyawan', 'route' => 'evaluations.index', 'icon' => 'star', 'roles' => ['admin','manager'], 'divisions' => ['operasional']]`.
  - Grup **Menu Staf** baris 52 **tidak berubah** (sudah benar: `roles [staf]`, `menu penilaian_karyawan`).
- `CashMenuTest::menuRoutesBelumAda()` — hapus `'staff.evaluations.index'`; assertion `toHaveCount(5)` → `toHaveCount(4)`. Tidak ada assertion lain yang dilonggarkan.
- `EvaluationMenuTest`: `Route::has('staff.evaluations.index')` dan `Route::has('evaluations.index')` = true; sidebar staf leader dengan menu → tautan `Penilaian Karyawan` hidup (bukan `aria-disabled`); staf non-leader → tidak dirender; admin & manager operasional → melihat `Penilaian Karyawan` di grup Operasional, manager keuangan/purchasing tidak; label `Segera hadir` tidak muncul untuk kedua entri itu.

**Langkah:**

- [x] 5.1 Tulis `EvaluationMenuTest` + ubah whitelist/`toHaveCount`; jalankan `--filter='EvaluationMenuTest|CashMenuTest'`; expected **RED**.
- [x] 5.2 Tambah entri menu; jalankan ulang; expected **PASS**. Full suite + Pint.
- [x] 5.3 Commit `feat: tambah menu penilaian karyawan`.

**Acceptance:** leader & admin/manager ops mencapai fitur dari sidebar; tidak ada tautan mati; whitelist rute masa depan menyusut tepat satu dan jumlahnya dipaku.

---

### Task 6 — Export XLSX rekap penilaian

**Masalah:** §8.1 menuntut export Excel di semua tabel; rekap penilaian belum bisa diunduh.

**Files:**

- Modify: `config/exports.php` (subject `evaluations`), `resources/views/evaluations/recap.blade.php` (tombol di dalam `@can('evaluation.report')`), Create: `tests/Feature/Evaluation/EvaluationExportTest.php`.

**Interfaces:**

- Subject `evaluations`: `ability => 'evaluation.report'`, `columns => EvaluationQuery::columns()` (kolom dinamis termasuk setiap kriteria + `Rata-rata` + `Catatan`), `query => fn () => EvaluationQuery::recap(request())` — **tanpa** `paginate()`.
- Tombol di rekap: `route('exports.download', 'evaluations')` + query string filter yang sedang aktif (pola `cash/flow.blade.php`).
- Filter export = filter layar (`period`, `branch_id`, `user_id`) karena `EvaluationQuery::recap(request())` membaca request.
- Angka `total_score` dikirim sebagai float mentah (bukan string berformat Indonesia), sama seperti `audit_monthly`.

**Langkah:**

- [x] 6.1 Tulis `EvaluationExportTest`: admin download `evaluations` → header memuat `Periode, Cabang, Karyawan, Penilai, …kriteria…, Rata-rata, Catatan`; jumlah baris = 1 + jumlah data; nilai `Rata-rata` = `total_score` baris; filter `period`/`branch_id` mengubah isi file; manager operasional 200; manager keuangan/purchasing/staf/admin_compro → 403; tombol export **tidak** muncul di halaman rekap untuk role non-admin/manager ops (halaman mereka sudah 403, diuji lewat `@can` di HTML admin vs manager keuangan yang tidak bisa membuka halaman).
- [x] 6.2 Jalankan `--filter='EvaluationExportTest'`; expected **RED**.
- [x] 6.3 Tambah subject export + tombol.
- [x] 6.4 Jalankan ulang; expected **PASS**. Full suite + Pint + `npm run build`.
- [x] 6.5 Commit `feat: tambah export rekap penilaian`.

**Acceptance:** XLSX tersedia untuk admin & manager ops; angka file = angka layar; filter sama; role lain 403.

---

### Task 7 — Acceptance end-to-end P8

**Masalah:** belum ada satu test yang membuktikan alur FR-12 utuh, terutama larangan "yang dinilai tidak bisa melihat skornya".

**Files:**

- Create: `tests/Feature/Evaluation/P8AcceptanceTest.php`.

**Langkah:**

- [x] 7.1 Tulis `P8AcceptanceTest` — satu alur penuh pada waktu tetap (`Carbon::setTestNow('2026-12-15 09:00:00')`): cabang A & B, leader A (menu penilaian, `is_leader`), staf A1 & A2, staf B1, manager operasional. (a) leader A `POST staff.evaluations` untuk A1 periode `2026-12` dengan 5 skor → 1 baris, `total_score` = rata-rata persis; (b) leader A menilai A1 lagi periode sama → tetap 1 baris, `activity_logs` mencatat update; (c) leader A mencoba A2 periode `2027-01` → 422 pesan "Periode tidak boleh masa depan"; (d) leader A mencoba B1 → 403; (e) **A1 (yang dinilai) membuka `staff.evaluations`** → halaman tidak memuat namanya sebagai subjek skor (halaman 403 bila bukan leader; bila A1 juga leader cabang lain, ia hanya melihat penilaian yang ia tulis sendiri) dan `GET staff.evaluations.show` atas penilaian dirinya → **403**; (f) admin membuka `evaluations.index` → 200 dan melihat rata-rata A1 sama dengan `EvaluationQuery::recap()['rows']`; (g) manager operasional → 200, manager keuangan → 403; (h) admin `exports/download?subject=evaluations&period=2026-12` → 200, `readXlsxRows()` berisi baris A1 dan `Rata-rata` = `total_score`; (i) setelah admin mengubah `evaluation_criteria` menjadi 3 aspek, rekap periode `2026-12` **masih** menampilkan skor 5 aspek lama (Ruling 2) — baris tidak hilang dan rata-rata tidak berubah.
- [x] 7.2 Jalankan `--filter='P8AcceptanceTest'`; expected **PASS** (kalau merah, perbaiki task yang bocor lebih dulu, jangan melemahkan assertion).
- [x] 7.3 Jalankan `--filter='Evaluation'`; expected seluruh test penilaian hijau.
- [x] 7.4 Jalankan `php artisan test`; expected full suite hijau (427 + test baru).
- [x] 7.5 Commit `test: tambah acceptance penilaian karyawan end-to-end`.

**Acceptance:** alur leader→rekap→export terbukti satu tarikan; larangan menilai diri sendiri/cabang lain/manager dan larangan subjek melihat skor terkunci test; perubahan kriteria tidak merusak riwayat.

---

### Task 8 — Tutup fase + dokumentasi

**Files:**

- Modify: `prd_development_takana-coffee-project.md` (§8.1, §8.2, baris Porting UI), plan ini (checkbox + catatan deviasi), `.superpowers/sdd/2026-12-23-p8-penilaian-karyawan/progress.md` (baru, gitignored).

**Langkah:**

- [ ] 8.1 Update PRD §8.1: baris `**P8 — Penilaian karyawan** | **selesai** — …`; perbarui baris "Porting UI" (penilaian ikut jalan, sisa P9–P12).
- [ ] 8.2 Update PRD §8.2: heading `**P8 — Penilaian karyawan** *(selesai)*` + paragraf "Aturan tetap: kriteria dibaca dari `settings.evaluation_criteria` tanpa disalin ke tabel, satu baris per evaluator+subject+periode, leader hanya menilai staf aktif di cabangnya (bukan dirinya, bukan manager), `total_score` = rata-rata skor, hasil hanya untuk admin & manager operasional, yang dinilai tidak bisa melihat skornya"; lalu ubah `**P9 — SOP & resep** *(berikutnya)*`.
- [ ] 8.3 Centang 1.1–8.x di plan ini dan tulis section `## Catatan Implementasi P8 (deviasi dari plan)` — kosongkan hanya bila benar-benar tidak ada deviasi.
- [ ] 8.4 Final gate: `php artisan migrate:fresh --seed`, `php artisan test`, `npm run build`, `vendor/laravel/pint/builds/pint --test app database/seeders tests routes config`, `git diff --check`.
- [ ] 8.5 Commit `docs: tutup fase P8 penilaian karyawan`.
- [ ] 8.6 Push ke `dev` **setelah aba-aba user**, lalu verifikasi `git ls-remote --heads origin dev` == HEAD. Jangan nyatakan merged sebelum GitHub melaporkan commitnya.

**Acceptance:** dokumentasi menyebut P8 selesai dan P9 berikutnya; suite hijau; `origin/dev` memuat commit P8.

---

## Catatan Implementasi P8 (deviasi dari plan)

1. **Rute `show` dipisah dari grup `role:staf`.** Plan menempatkan keenam rute di grup `['role:staf','staff-menu:penilaian_karyawan']`, padahal admin & manager operasional harus bisa membuka detail. `EnsureRole` menolak di level grup, sehingga `show` diletakkan di grup `role:admin,manager,staf` tanpa `staff-menu`, dan wewenang ditegakkan `Gate::authorize('view', $evaluation)`. Dikunci `EvaluationFormTest` ("role di luar staf ditolak … admin dan manager ops boleh melihat detail") + `EvaluationPolicyTest`.
2. **`scores` divalidasi terhadap kriteria aktif.** `EvaluationRequest::rules()` menambah `scores.<kriteria>` untuk setiap kriteria dari `EvaluationQuery::criteria()`, sehingga skor kurang lengkap menghasilkan pesan per kriteria ("Skor <kriteria> wajib diisi."), bukan satu pesan generik.
3. **Uji daftar subjek memakai `viewData('subjects')`, bukan `assertDontSee`.** Nama leader sendiri muncul di header/sidebar layout sehingga assertion teks tidak bisa membedakan; yang diuji adalah isi daftar subjek yang dikirim controller.
4. **Uji isi tabel rekap memakai `viewData('rows')`, bukan `assertDontSee`.** Dropdown filter sengaja memuat semua staf, sehingga `assertDontSee` selalu gagal. Urutan hasil juga dipaku: `period` desc lalu `id` asc (tanpa `orderBy(subject.name)` karena `with()` tidak menghasilkan join).
5. **`columns` subject `evaluations` berupa closure, bukan array.** `config/exports.php` dimuat sebelum aplikasi boot, sementara `EvaluationQuery::columns()` membaca `settings.evaluation_criteria` lewat facade `Cache` → `A facade root has not been set`. `ExportController` sekarang menerima `columns` array **atau** closure (`is_callable`), pola yang sama dengan `rows`.
6. **`EvaluationQuery::columns()` menggabungkan kriteria aktif dengan kriteria tersimpan (`storedCriteria()`).** Tanpa ini Ruling 2 hanya benar di atas kertas: begitu admin mengubah `settings.evaluation_criteria`, kolom aspek lama hilang dari rekap dan skor lama tidak terbaca lagi. Acceptance (i) mengunci perilaku ini.
7. **Audit pasca-Task 7 — `view`/`update` ikut memeriksa menu & flag leader.** Rute `show` berada di luar grup `staff-menu` (deviasi 1), sehingga `view()` hanya membandingkan `evaluator_id`. Akibatnya leader yang menunya dicabut atau `is_leader` dimatikan tetap bisa membuka detail penilaiannya sendiri — bertentangan dengan §3 ("menu tidak dicentang = ditolak middleware, bukan disembunyikan saja"). Fix: `canEvaluate()` dipakai di `viewAny`/`create`/`view`/`update`.
8. **Audit pasca-Task 7 — `forLeader()` memakai periode berjalan sebagai default dan urut `subject.name`.** Plan T1 menyebut default bulan berjalan + urutan `period desc` lalu `subject.name`; implementasi awal menampilkan semua periode dan urut `id`. Perbaikan menambah join `users as subjects` (`withSubjectName()`) karena `with()` tidak menghasilkan join sehingga `orderBy('subject_name')` perlu kolom hasil select. Dropdown periode di halaman daftar tidak lagi punya opsi "Semua periode".
9. **Audit pasca-Task 7 — periode dipilih lewat GET di form isi.** Sebelumnya periode hanya `<select>` di dalam form POST, sehingga daftar staf (dan label "sudah dinilai") tidak ikut berubah saat periode diganti — pemilihan periode tidak berfungsi. Sekarang form isi memuat blok GET `staff.evaluations.create?period=Y-m` lebih dulu; periode di form POST menjadi `hidden`.
10. **Audit pasca-Task 7 — subjek kosong/tidak dikenal menghasilkan 422, bukan 403.** `EvaluationRequest::authorize()` mengembalikan `false` saat `User::find(subject_id)` null, sehingga kesalahan isian tampil sebagai 403. Sekarang authorize jatuh ke `viewAny`, dan rule `required`/`exists` yang menolak dengan pesan Indonesia.

---

## Definition of Done P8

1. `php artisan test` hijau seluruhnya, termasuk test model, policy, form, rekap, menu, export, dan acceptance.
2. Satu baris `employee_evaluations` per kombinasi evaluator+subject+periode, dijamin `unique` di database; pengisian ulang memperbarui baris, tidak menduplikasi.
3. Kriteria selalu dibaca dari `settings.evaluation_criteria` (satu tempat: `EvaluationQuery::criteria()`), skor divalidasi 1–5 dan hanya untuk kriteria aktif; penilaian lama tetap terbaca setelah kriteria diubah.
4. `total_score` = rata-rata skor, dihitung `EmployeeEvaluation::averageFor()`, bukan di Blade/controller.
5. Leader hanya bisa menilai staf aktif di cabangnya, bukan dirinya, bukan manager, bukan staf cabang lain — diuji per kasus.
6. Halaman leader: staf leader+menu 200, staf non-leader 403, role lain 403 (kecuali `show` untuk admin/manager ops).
7. Rekap: admin 200, manager operasional 200, manager keuangan/purchasing/staf/admin_compro 403; filter periode/cabang/nama bekerja di server.
8. Yang dinilai tidak bisa melihat skornya — dibuktikan test acceptance, bukan hanya tidak ada tautan.
9. Export `evaluations`: admin & manager ops 200, role lain 403; angka file = angka layar; kolom kriteria dinamis.
10. Menu `Penilaian Karyawan` hidup untuk staf leader (checklist) dan untuk admin/manager operasional; whitelist `menuRoutesBelumAda()` menyusut ke 4 dan jumlahnya dipaku.
11. PRD §8.1/§8.2 menyebut P8 selesai dan P9 berikutnya; plan ini memuat catatan deviasi.
12. `dev` (dan `origin/dev`) memuat commit P8; status push dilaporkan apa adanya.

## Risiko & Catatan

- **Ruling 1 — admin/manager ops "lihat".** Jangan menaikkan admin ke "isi" tanpa mengubah PRD §2.3 + FR-12.1 + policy + test. Bila owner butuh koreksi langsung oleh admin, opsi yang benar adalah menambah flag `is_admin_override` yang tercatat di `activity_logs`, bukan membuka `update()` diam-diam.
- **Ruling 2 — kriteria tidak disalin.** Mengubah setting mengganti aspek yang diminta pada penilaian **baru**; penilaian lama tetap menampilkan aspek lamanya. Ini disengaja: rekap harus bisa dibaca lintas periode. Jangan "membersihkan" skor lama saat kriteria berubah.
- **Skor disimpan sebagai JSON.** Himpunan kriteria kecil dan tetap per periode (design doc §8.9). Jangan menormalkan ke tabel pivot tanpa kebutuhan query agregat per kriteria yang nyata — belum ada di PRD.
- **Rata-rata dibulatkan 2 desimal** (`decimal(4,2)`); pembulatan terjadi sekali di `averageFor()`. Jangan membulatkan ulang di layar/export, supaya tiga tempat tidak berbeda.
- **Tidak ada `branch_id` di tabel.** Cabang dibaca dari subjek. Konsekuensi: staf pindah cabang membuat rekap periode lama ikut berpindah cabang saat difilter; ini konsekuensi data historis `users.branch_id` (warisan P1) dan dicatat di sini. Kalau owner butuh cabang saat penilaian, itu kolom baru + backfill, bukan tambalan query.
- **Waktu & periode.** Semua tanggal `Asia/Jakarta`; `period` adalah `Y-m` tanpa hari. "Masa depan" dibandingkan pada tingkat bulan: `2026-12` sah sepanjang Desember 2026.
- **Jangan pakai `localStorage`** (aturan proyek). Filter halaman memakai query string GET; state form tidak disimpan di klien.
- **Blade hanya menyembunyikan.** Setiap gate yang dipakai Blade wajib punya uji server-side 403 di task yang sama.
- **Tanpa dependency baru.** Tidak ada paket npm/composer tambahan; tidak ada chart di P8 (tidak diminta PRD) — jangan menambah ApexCharts ke halaman rekap.
- **Satu baris per subjek per periode.** `updateOrCreate` dipanggil di dalam transaksi dengan kunci unik yang sama seperti index database; jangan mengandalkan urutan request.
- **Test memakai SQLite `:memory:`** (`phpunit.xml`); jangan memakai fungsi MySQL-spesifik (mis. `JSON_EXTRACT` di query) — agregasi per kriteria dilakukan di PHP.

## Urutan & ketergantungan

```text
T1 skema + model + kriteria
 └── T2 policy + request + penjagaan checklist
      ├── T3 halaman leader ── T5 menu
      └── T4 rekap ── T6 export
T7 acceptance butuh T1–T6 hijau
T8 tutup fase setelah semua hijau + aba-aba push
```

T1 wajib lebih dulu karena semua task membaca model/kriteria. T2 sebelum T3 supaya halaman tidak menegakkan wewenang sendiri. T5 setelah T3 & T4 supaya menu menunjuk route yang sudah nyata (bukan `aria-disabled`). T6 setelah T4 karena tombol export hidup di view rekap. T7 terakhir dari sisi kode; T8 hanya dokumentasi + push.
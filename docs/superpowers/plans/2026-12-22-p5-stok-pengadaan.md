# P5 — Stok & Pengadaan — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` or `superpowers:executing-plans` to implement this plan task-by-task. Setiap langkah memakai checkbox (`- [ ]`) untuk tracking.
>
> **Status awal**: P4 (cuti & izin) sudah selesai dan merged ke `dev` (`05d7219`). Suite: 208 passed, 1 skipped, 209 tests, 787 assertions.
>
> **Cara pakai**: kerjakan Task 1–9 berurutan. Setiap task wajib TDD (test merah → implementasi → hijau), lalu commit sendiri. Jangan lompat task.

**Goal:** Membangun modul stok dan pengadaan end-to-end: ledger stok per cabang, pemakaian harian staf, pengajuan pembelian berjenjang dengan approval sebagian, penerimaan barang berbukti + draft kas, transfer antar cabang, rekap dan export XLSX sesuai PRD FR-08, FR-09, FR-10, FR-16.

**Architecture:** Stok tidak disimpan sebagai kolom angka; `stock_movements` adalah satu-satunya sumber kebenaran dan stok berjalan = `SUM(qty)` per cabang+barang. Semua penulisan qty lewat satu `StockService` yang menormalkan tanda (keluar negatif), sehingga pemakaian, penerimaan, transfer, dan penyesuaian tidak bisa menghasilkan angka yang bertentangan. Pengadaan dipisah tegas menjadi tiga tabel: `purchase_requests` (status berjalan), `purchase_request_items` (qty per tahap), dan `purchase_decisions` (riwayat keputusan immutable). Stok hanya bergerak di tahap penerimaan, dan draft kas dibuat di titik yang sama.

**Tech Stack:** Laravel 13, PHP 8.4, MySQL, Blade + Tailwind 4 via Vite, Pest 5, OpenSpout, Intervention Image, vanilla JS.

**Spec:** `prd_development_takana-coffee-project.md` §2.1–2.3, §5.2–5.4, §5.7, §6.8–6.10, §6.16, §7, §8.2; `docs/superpowers/specs/2026-12-19-takana-operational-system-design.md` §8.2–8.5; plan P0–P4.

## Sumber acuan

- PRD FR-08: stok = `SUM(stock_movements.qty)`; pemakaian langsung memotong stok tanpa approval; qty > stok ditolak; koreksi fisik hanya lewat `penyesuaian` + alasan; dashboard stok menipis per cabang.
- PRD FR-09: tiga tahap terpisah (pengajuan → keputusan → penerimaan); kode `PR-YYYYMM-NNN`; threshold `settings.approval_threshold` (default 1.000.000) membagi wewenang admin vs manager purchasing; keputusan sebagian/ditolak wajib `reason`; bukti (foto barang / nota) wajib di tahap **penerimaan**, bukan keputusan; stok masuk hanya saat penerimaan sebesar `qty_received × unit_price`; draft `cash_transactions` dibuat di tahap penerimaan.
- PRD FR-10: transfer disetujui ≠ stok pindah; dua `stock_movements` dibuat saat **diterima**; transfer tidak menyentuh kas.
- PRD FR-16: setiap tabel yang tampil di UI punya export XLSX; upload privat + signed URL; teks UI Bahasa Indonesia.
- Reuse P0–P4: `LogsActivity`, `AttachmentService` + signed `files.show`, `ExcelExport` + `ExportController` + `config/exports.php`, `config/menu.php`, middleware `role` dan `staff-menu`, pola FormRequest + Policy + Gate.
- `StaffMenu::PemakaianStok` dan `StaffMenu::PengajuanPembelian` sudah ada, dan `config/menu.php` sudah menunjuk route `staff.stock-usage.index` serta `staff.purchase-requests.index`. Nama route itu **wajib dipakai apa adanya** di plan ini.

## Goal yang dapat dilakukan lewat UI

1. Staf dengan menu `pemakaian_stok` mencatat pemakaian harian per cabang; sistem menolak qty melebihi stok dan menulis `stock_movements` tipe `pemakaian`.
2. Admin dan manager purchasing melihat stok semua cabang, riwayat pergerakan, dan daftar barang di bawah `min_stock`.
3. Manager purchasing mencatat penyesuaian stok fisik dengan alasan wajib.
4. Staf dengan menu `pengajuan_pembelian` dan manager purchasing mengajukan pembelian berkode `PR-YYYYMM-NNN`.
5. Admin (nilai ≥ threshold) atau manager purchasing (nilai < threshold) memutuskan pengajuan; keputusan sebagian/ditolak wajib alasan; satu pengajuan hanya punya satu keputusan final.
6. Manager purchasing menerima barang dengan qty aktual + minimal satu bukti; stok bertambah dan draft kas keluar terbentuk.
7. Manager purchasing mengajukan transfer antar cabang; setelah disetujui dan diterima, dua pergerakan tercatat tanpa menyentuh kas.
8. Semua tabel stok dan pengadaan dapat diexport XLSX.

## Kondisi saat ini — hasil audit

Sudah tersedia dan dipakai ulang:

| Bagian | Bukti |
|---|---|
| Master barang + harga satuan tersimpan | `app/Models/Item.php` (`unit_price`, `recalculateUnitPrice()`), migration `2026_12_20_000000_create_items_table.php` |
| Cabang + relasi user | `app/Models/Branch.php`, `User::branch()` |
| Attachment privat + resize | `AttachmentService::store()`, `AttachmentKind::FotoBarang|Nota`, signed `files.show` |
| Export generik | `ExportController::download()`, `config/exports.php`, `ExcelExport`, helper test `readXlsxRows()` |
| Log aktivitas ber-diff | `app/Models/Concerns/LogsActivity.php` |
| Menu + middleware | `config/menu.php`, `EnsureRole`, `EnsureStaffMenu` (`staff-menu:`) |
| Settings | `setting('approval_threshold', 1000000)` sudah ada di `SettingsSeeder` |
| Pola Policy/Gate/FormRequest/Blade | `ItemPolicy`, `AttendancePolicy`, `AttendanceCorrectionRequest`, `resources/views/items/*` |

Gap yang wajib dibereskan:

| ID | Gap | Dampak | Task |
|---|---|---|---|
| G1 | Tabel `branch_item_stocks` dan `stock_movements` belum ada | Tidak ada sumber kebenaran stok | T1 |
| G2 | Belum ada service qty/koreksi stok terpusat | Tanda qty dan validasi stok bisa berbeda antar modul | T1 |
| G3 | Belum ada pemakaian stok harian | Stok tidak pernah berkurang oleh operasional | T2 |
| G4 | Belum ada halaman stok, ledger, penyesuaian, dan dashboard menipis | Admin/purchasing tidak bisa memantau atau mengoreksi | T3 |
| G5 | Tabel dan alur pengajuan pembelian belum ada | Belanja tidak terkontrol | T4 |
| G6 | Tabel keputusan immutable + aturan threshold belum ada | Siapa pun bisa approve nilai berapa pun | T5 |
| G7 | Penerimaan barang, bukti wajib, dan draft kas belum ada | Stok masuk tanpa bukti; kas tidak punya draft pengeluaran | T6 |
| G8 | Transfer antar cabang belum ada | Barang pindah tanpa jejak, stok asal/tujuan tidak sinkron | T7 |
| G9 | Belum ada export/tombol/menu untuk tabel stok & pengadaan | Melanggar FR-16 | T8 |
| G10 | `PurchaseStatus`, `StockMovementType`, `StockTransferStatus` belum ada | Status workflow tidak konsisten string | T1/T4/T7 |

## Arsitektur & konvensi

- **Ledger, bukan cache.** `branch_item_stocks` hanya menyimpan `min_stock` per cabang (nullable, fallback `items.min_stock`) dan unique `(branch_id, item_id)`. Tidak ada kolom `qty`.
- **Tanda qty.** Semua pemanggil mengirim qty **positif**; `StockService::record()` yang mengalikan dengan `StockMovementType::sign()` (`pemakaian` dan `transfer_keluar` = −1, sisanya +1). Tidak ada modul yang boleh menulis `StockMovement` langsung.
- **Presisi.** `qty` = `decimal(12,3)`, harga/nilai = `decimal(15,2)`. Perbandingan stok memakai `round($x, 3)`; tampilan qty memakai `number_format($qty, 3, ',', '.')` tanpa nol tak perlu.
- **Kode dokumen.** `PR-YYYYMM-NNN`, `SU-YYYYMM-NNN`, `TR-YYYYMM-NNN`; NNN tiga digit, urut per bulan, dibuat di dalam transaksi dengan `lockForUpdate()` pada baris terakhir bulan tersebut.
- **Threshold.** Selalu dari `setting('approval_threshold', 1000000)` dan selalu dibandingkan dengan `total_requested` / `total_value` (bukan nilai yang disetujui), sesuai PRD §9 risiko "pembelian campuran".
- **Keputusan immutable.** `purchase_decisions` tidak punya route update/delete dan model menolak `updating`/`deleting` dengan `RuntimeException`.
- **Stok bergerak hanya di penerimaan/transfer diterima.** Approval pembelian maupun transfer tidak menulis `stock_movements`.
- **Bukti.** Wajib minimal satu file pada penerimaan; jenis `AttachmentKind::FotoBarang` atau `AttachmentKind::Nota`; disimpan privat lewat `AttachmentService`, dibaca lewat signed URL `Attachment::url()`.
- **Draft kas di P5.** PRD §8.2 menempatkan "draft kas" di P5, tetapi tabel `cash_accounts`, `expense_categories`, `cash_transactions` belum ada. P5 membuat ketiga tabel + model + seeder minimal (akun kas saldo awal 0, kategori sistem `1.2 Beli Barang`), karena draft penerimaan tidak bisa dibuat tanpa itu. P6 tetap pemilik CRUD, saldo berjalan, laba rugi, dan grafik.
- **Seeder stok awal.** Ledger tidak punya tipe "saldo awal", jadi seeder demo menulis `stock_movements` tipe `penyesuaian` dengan catatan "Stok awal demo" di dalam `WithoutModelEvents`.
- **Wewenang.** Policy + Gate untuk semua aksi; Blade hanya `@can`. Middleware `role` + `staff-menu` untuk rute staf.
- **Bahasa.** Semua label, flash, dan pesan validasi Bahasa Indonesia.

## Global Constraints

1. `php artisan test` wajib hijau sebelum setiap commit.
2. Tidak menambah dependency baru.
3. Tidak memakai `localStorage`.
4. Perubahan skema hanya lewat migration baru; jangan mengedit migration yang sudah merged.
5. Setiap tabel yang tampil di UI pada fase ini wajib punya export XLSX lewat `exports.download`.
6. Wewenang ditegakkan lewat policy + Gate/middleware; Blade hanya menyembunyikan elemen.
7. Setiap task mengikuti TDD: test merah → implementasi minimal → hijau → Pint/build bila relevan → full suite → commit per task.
8. PHP yang berubah diformat Pint; Blade/JS yang berubah diverifikasi dengan `npm run build`.
9. Branch fitur dibuat dari `dev` dengan nama `feature/p5-stok-pengadaan`.
10. Tidak ada penulisan `stock_movements` di luar `StockService`; tidak ada pembacaan stok di luar `StockService::qtyFor()`.

## Review Focus

1. Pemakaian qty tepat sama dengan stok tersisa → diterima; lebih 0,001 → ditolak dengan pesan nominal sisa, bukan stok minus.
2. Dua pemakaian/penerimaan pada cabang+barang yang sama diproses hampir bersamaan → `SUM(qty)` akhir benar dan tidak ada qty hilang.
3. Pengajuan bernilai tepat Rp 1.000.000 → hanya admin; Rp 999.999,99 → hanya manager purchasing; role lain 403 di kedua sisi.
4. Keputusan sebagian dengan `qty_approved = 0` pada semua item → status `ditolak`, bukan `disetujui_sebagian`.
5. Penerimaan tanpa satu pun bukti, atau dengan file bukan gambar → ditolak 422 dan tidak ada `stock_movements`/draft kas yang terbentuk.
6. Penerimaan dengan `qty_received` 0 untuk semua item → ditolak; `qty_received < qty_approved` → stok masuk hanya sebesar yang diterima, selisih tercatat di activity log.
7. Transfer yang disetujui tapi belum diterima, lalu stok asal terpakai habis → penerimaan transfer ditolak saat qty asal tidak cukup, bukan membuat stok asal minus.

Setiap butir di atas punya test di task pemiliknya: (1)(2) T2, (3)(4) T5, (5)(6) T6, (7) T7.

---

## File Map

**Create:**

```text
database/migrations/2026_12_22_000100_create_branch_item_stocks_table.php        T1
database/migrations/2026_12_22_000200_create_stock_movements_table.php           T1
database/migrations/2026_12_22_000300_create_stock_usages_table.php              T2
database/migrations/2026_12_22_000400_create_purchase_requests_table.php         T4
database/migrations/2026_12_22_000500_create_purchase_decisions_table.php        T5
database/migrations/2026_12_22_000600_create_cash_tables.php                     T6
database/migrations/2026_12_22_000700_create_stock_transfers_table.php           T7
app/Enums/StockMovementType.php                                                  T1
app/Enums/PurchaseStatus.php                                                     T4
app/Enums/PurchaseDecisionAction.php                                             T5
app/Enums/StockTransferStatus.php                                                T7
app/Enums/CashTransactionType.php                                                T6
app/Enums/CashTransactionStatus.php                                              T6
app/Models/BranchItemStock.php                                                   T1
app/Models/StockMovement.php                                                     T1
app/Models/StockUsage.php                                                        T2
app/Models/StockUsageItem.php                                                    T2
app/Models/PurchaseRequest.php                                                   T4
app/Models/PurchaseRequestItem.php                                               T4
app/Models/PurchaseDecision.php                                                  T5
app/Models/CashAccount.php                                                       T6
app/Models/ExpenseCategory.php                                                   T6
app/Models/CashTransaction.php                                                   T6
app/Models/StockTransfer.php                                                     T7
app/Models/StockTransferItem.php                                                 T7
app/Services/StockService.php                                                    T1
app/Policies/StockPolicy.php                                                      T1
app/Policies/StockUsagePolicy.php                                                 T2
app/Policies/PurchaseRequestPolicy.php                                           T4
app/Policies/PurchaseDecisionPolicy.php                                          T5
app/Policies/CashTransactionPolicy.php                                           T6
app/Policies/StockTransferPolicy.php                                             T7
app/Http/Controllers/Stock/StockController.php                                   T3
app/Http/Controllers/Stock/StockUsageController.php                              T2
app/Http/Controllers/Stock/StockTransferController.php                           T7
app/Http/Controllers/Purchase/PurchaseRequestController.php                      T4
app/Http/Controllers/Purchase/PurchaseDecisionController.php                     T5
app/Http/Controllers/Purchase/PurchaseReceiptController.php                      T6
app/Http/Requests/Manager/StockAdjustmentRequest.php                             T3
app/Http/Requests/Staff/StockUsageRequest.php                                    T2
app/Http/Requests/Staff/PurchaseRequestStoreRequest.php                           T4
app/Http/Requests/Manager/PurchaseDecisionRequest.php                            T5
app/Http/Requests/Manager/PurchaseReceiptRequest.php                             T6
app/Http/Requests/Manager/StockTransferRequest.php                               T7
app/Http/Requests/Manager/StockTransferDecisionRequest.php                       T7
database/seeders/CashSeeder.php                                                  T6
resources/views/stock/index.blade.php                                            T3
resources/views/stock/movements.blade.php                                        T3
resources/views/stock-usages/index.blade.php                                     T2
resources/views/stock-usages/form.blade.php                                      T2
resources/views/stock-usages/show.blade.php                                      T2
resources/views/purchases/index.blade.php                                        T4
resources/views/purchases/form.blade.php                                         T4
resources/views/purchases/show.blade.php                                         T5
resources/views/purchases/receive.blade.php                                      T6
resources/views/transfers/index.blade.php                                        T7
resources/views/transfers/form.blade.php                                         T7
resources/views/transfers/show.blade.php                                         T7
tests/Feature/Stock/StockLedgerTest.php                                          T1
tests/Feature/Stock/StockUsageTest.php                                           T2
tests/Feature/Stock/StockDashboardTest.php                                       T3
tests/Feature/Purchase/PurchaseRequestTest.php                                   T4
tests/Feature/Purchase/PurchaseDecisionTest.php                                  T5
tests/Feature/Purchase/PurchaseReceiptTest.php                                   T6
tests/Feature/Stock/StockTransferTest.php                                        T7
tests/Feature/Stock/StockReportTest.php                                          T8
tests/Feature/Purchase/P5AcceptanceTest.php                                      T9
```

**Modify:**

```text
app/Providers/AppServiceProvider.php        T1/T2/T4/T5/T6/T7
app/Models/Branch.php                       T1
app/Models/Item.php                         T1
routes/web.php                              T2–T7
config/exports.php                          T2/T8
config/menu.php                             T3/T8
database/seeders/DatabaseSeeder.php         T6/T9
README.md                                   T9
prd_development_takana-coffee-project.md    T9
docs/superpowers/plans/2026-12-22-p5-stok-pengadaan.md   T9
```

---

### Task 1 — Ledger stok, enum, model, service, policy

**Masalah:** belum ada tabel stok, pergerakan, maupun satu pintu penulisan qty.

**Files:**

- Create: migration `2026_12_22_000100`, migration `2026_12_22_000200`, `StockMovementType`, `BranchItemStock`, `StockMovement`, `StockService`, `StockPolicy`, `StockLedgerTest`.
- Modify: `Branch`, `Item`, `AppServiceProvider`.

**Interfaces:**

- `branch_item_stocks`: `branch_id` (FK restrict), `item_id` (FK restrict), `min_stock` decimal(12,3) nullable, timestamps, unique `(branch_id, item_id)`.
- `stock_movements`: `branch_id` FK restrict, `item_id` FK restrict, `type` enum(`penerimaan`,`pemakaian`,`transfer_keluar`,`transfer_masuk`,`penyesuaian`), `qty` decimal(12,3) signed, `unit_cost` decimal(15,2) nullable, `source_type` string nullable + `source_id` unsignedBigInteger nullable (morph `source()`), `user_id` FK nullOnDelete, `note` text nullable, timestamps; index `(branch_id, item_id)`, `(source_type, source_id)`, `(type, created_at)`.
- `StockMovementType::sign(): int` → `-1` untuk `pemakaian` dan `transfer_keluar`, `1` lainnya; `label(): string` Bahasa Indonesia.
- `StockService::qtyFor(int $branchId, int $itemId): string` → `number_format((float) StockMovement::query()->where(...)->sum('qty'), 3, '.', '')`.
- `StockService::record(int $branchId, int $itemId, StockMovementType $type, float $qty, ?float $unitCost, Model $source, ?User $by, ?string $note = null): StockMovement` — `$qty` selalu positif, tanda diterapkan di dalam.
- `StockService::assertAvailable(int $branchId, int $itemId, float $qty): void` — melempar `ValidationException` dengan key `items` dan pesan `"Stok {nama} di cabang ini hanya {sisa}; tidak boleh minus."`.
- `StockService::adjust(int $branchId, int $itemId, float $qty, string $direction, string $note, User $by): StockMovement` — `$direction` in `tambah,kurang`; `kurang` memanggil `assertAvailable()` lebih dulu.
- `StockPolicy::viewAny(User $user): bool` → admin, manager purchasing, atau staf dengan `hasStaffMenu(StaffMenu::PemakaianStok)`; `adjust` → manager purchasing saja; `report` → admin atau manager purchasing saja.
- Gate: `stock.viewAny`, `stock.adjust`, `stock.report`.

> Kenapa `stock.report` terpisah: `stock.viewAny` sengaja mengizinkan staf ber-menu `pemakaian_stok` membuka halaman stok cabangnya, tetapi export harus lintas cabang sehingga hanya admin dan manager purchasing. Tanpa ability terpisah, staf bisa mengexport seluruh cabang.

**Langkah:**

- [x] 1.1 Tulis `StockLedgerTest`: `qtyFor()` menjumlahkan beberapa movement; `record()` dengan tipe `pemakaian` menyimpan qty negatif dan `penerimaan` positif; `assertAvailable()` menolak qty melebihi sisa dan menerima qty tepat sama dengan sisa; unique `(branch_id, item_id)` menolak duplikat; staf tanpa menu `pemakaian_stok` mendapat 403 pada `stock.viewAny`, manager keuangan juga 403, admin dan purchasing lolos.
- [x] 1.2 Jalankan `php artisan test --filter=StockLedgerTest`; expected RED karena tabel, enum, service, dan policy belum ada.
- [x] 1.3 Buat dua migration, `StockMovementType`, `BranchItemStock`, `StockMovement` (fillable + `casts()` + `source()` morphTo + `branch()`, `item()`, `user()`), `StockService` dengan empat method di atas, `StockPolicy`, relasi `Branch::itemStocks()`, `Item::stocks()`, `Item::movements()`, dan registrasi Gate.
- [x] 1.4 Jalankan `php artisan migrate:fresh --seed` dan `php artisan test --filter=StockLedgerTest`; expected PASS.
- [x] 1.5 Jalankan full suite + `vendor/laravel/pint/builds/pint` pada file PHP yang berubah.
- [x] 1.6 Commit `feat: tambah ledger stok per cabang`.

**Acceptance:** stok hanya bisa dibaca lewat `StockService::qtyFor()`; semua tipe movement punya tanda benar; role tanpa wewenang 403; unique cabang+barang menjaga `branch_item_stocks` tidak ganda.

---

### Task 2 — Pemakaian stok harian staf

**Masalah:** stok tidak pernah berkurang karena belum ada jalur pemakaian.

**Files:**

- Create: migration `2026_12_22_000300`, `StockUsage`, `StockUsageItem`, `StockUsagePolicy`, `StockUsageController`, `StockUsageRequest`, `StockUsageTest`, view `stock-usages/index|form|show`.
- Modify: `AppServiceProvider`, `routes/web.php`, `config/exports.php` (subject `stock_usages`).

**Interfaces:**

- `stock_usages`: `code` string unique, `branch_id` FK restrict, `usage_date` date, `submitted_by` FK users restrict, `note` text nullable, timestamps; index `(branch_id, usage_date)`.
- `stock_usage_items`: `stock_usage_id` FK cascade, `item_id` FK restrict, `qty` decimal(12,3), `unit_cost` decimal(15,2), `subtotal` decimal(15,2), timestamps.
- `StockUsage::nextCode(CarbonInterface $at): string` → `SU-YYYYMM-NNN` (nnn = count kode bulan itu + 1, tiga digit, di dalam transaksi pemanggil).
- `StockUsageController::store(StockUsageRequest $request, StockService $stock): RedirectResponse` — satu transaksi: buat header, untuk setiap item `assertAvailable()` lalu `record(Pemakaian)`, `unit_cost = item.unit_price`, `subtotal = qty × unit_cost`; redirect `staff.stock-usage.show` dengan flash "Pemakaian stok tersimpan.".
- `StockUsageRequest` rules: `usage_date` required date `before_or_equal:today`; `note` nullable string max 500; `items` required array min 1; `items.*.item_id` required exists items,id; `items.*.qty` required numeric `gt:0`; pesan Indonesia termasuk `items.*.qty.gt` = "Jumlah pemakaian harus lebih besar dari 0.".
- Route (di dalam grup `auth`): `['role:staf,manager', 'staff-menu:pemakaian_stok']` → `GET staff/stock-usages` `staff.stock-usage.index`, `GET staff/stock-usages/create` `staff.stock-usage.create`, `POST staff/stock-usages` `staff.stock-usage.store`, `GET staff/stock-usages/{stockUsage}` `staff.stock-usage.show`.
- `StockUsagePolicy::create(User $user, int $branchId): bool` → staf dengan menu `pemakaian_stok` pada cabangnya sendiri, atau manager purchasing; `view` → pemilik, manager purchasing, admin.

**Langkah:**

- [x] 2.1 Tulis `StockUsageTest`: staf dengan menu mencatat dua item → dua `stock_movements` negatif dan `qtyFor()` turun tepat; qty lebih besar dari stok → 422 dengan pesan sisa dan **tidak ada** header/`stock_movements` yang tersimpan; staf tanpa menu `pemakaian_stok` → 403; staf cabang lain → 403; `usage_date` di masa depan → 422; dua pemakaian berurutan dengan total melebihi stok → yang kedua ditolak (bukti Review Focus 1–2).
- [x] 2.2 Jalankan `php artisan test --filter=StockUsageTest`; expected RED karena tabel/route/controller belum ada.
- [x] 2.3 Buat migration, dua model, policy, FormRequest, controller (transaksi + `lockForUpdate()` pada baris `branch_item_stocks` cabang+item sebagai mutex — lihat Risiko & Catatan "Race pada stok"), gate, route, dan tiga view mobile-first (form satu kolom: tanggal, catatan, baris item dinamis Alpine minimal tanpa `localStorage`).
- [x] 2.4 Tambahkan subject export `stock_usages` di `config/exports.php` (ability `stock.report`, kolom Kode, Tanggal, Cabang, Item, Qty, Harga Satuan, Subtotal, Dicatat oleh) dan tombol Export XLSX di `stock-usages/index`.
- [x] 2.5 Jalankan focused test, full suite, Pint, `npm run build`; expected PASS.
- [x] 2.6 Commit `feat: tambah pemakaian stok harian`.

**Acceptance:** pemakaian memotong stok tanpa approval; stok tidak pernah minus; qty > stok ditolak dengan pesan nominal sisa; route langsung dari staf tanpa menu 403.

---

### Task 3 — Halaman stok, ledger, penyesuaian, dashboard menipis

**Masalah:** admin/purchasing belum bisa melihat stok, riwayat, atau mengoreksi stok fisik.

**Files:**

- Create: `StockController`, `StockAdjustmentRequest`, `StockDashboardTest`, view `stock/index`, `stock/movements`.
- Modify: `config/menu.php`, `config/exports.php` (subject `stocks`, `stock_movements`), `routes/web.php`.

**Interfaces:**

- `StockController::index(Request $request): View` — gate `stock.viewAny`; filter `branch_id`, `low` (`1` = hanya stok < min_stock), `q` (nama barang); baris = `branch × item` dengan `qty` dari `qtyFor()` dan `min_stock` efektif `branch_item_stocks.min_stock ?? items.min_stock`; paginate 20.
- `StockController::movements(Request $request): View` — filter `branch_id`, `item_id`, `type`, `from`, `to`; with `branch`, `item`, `user`; order `created_at` desc; paginate 25.
- `StockController::adjust(StockAdjustmentRequest $request, StockService $stock): RedirectResponse` — gate `stock.adjust`; `branch_id` required exists, `item_id` required exists, `direction` in `tambah,kurang`, `qty` numeric `gt:0`, `note` required `min:10`; flash "Penyesuaian stok tersimpan.".
- Route: `['role:admin,manager']` → `GET stock` `stock.index`, `GET stock/movements` `stock.movements`; `['role:manager']` + policy → `POST stock/adjustments` `stock.adjustments.store`.
- Menu `config/menu.php` grup Operasional: `['label' => 'Stok Cabang', 'route' => 'stock.index', 'icon' => 'box', 'roles' => ['admin', 'manager'], 'divisions' => ['purchasing']]` dan `['label' => 'Pergerakan Stok', 'route' => 'stock.movements', 'icon' => 'list', 'roles' => ['admin', 'manager'], 'divisions' => ['purchasing']]`.

**Langkah:**

- [x] 3.1 Tulis `StockDashboardTest`: halaman stok admin 200 dan memuat qty benar hasil `SUM`; filter `low=1` hanya menampilkan barang di bawah min_stock (termasuk override `branch_item_stocks.min_stock`); manager purchasing 200; manager keuangan 403; staf 403; penyesuaian `kurang` melebihi stok 422; penyesuaian dengan catatan < 10 karakter 422; penyesuaian tersimpan tercatat di `activity_logs` dengan `subject_type` `App\Models\StockMovement`; export `stocks` mengembalikan header sesuai.
- [x] 3.2 Jalankan `php artisan test --filter=StockDashboardTest`; expected RED (404 route/controller/view).
- [x] 3.3 Implementasikan controller, request, dua view (tabel + filter GET, tombol Export XLSX, form penyesuaian dengan `@can('stock.adjust')`), route, dan entri menu.
- [x] 3.4 Tambahkan subject export `stocks` dan `stock_movements` di `config/exports.php`; `stocks` memakai agregasi `StockMovement::query()->selectRaw('branch_id, item_id, SUM(qty) as qty')->groupBy(...)`.
- [x] 3.5 Jalankan focused test, full suite, Pint, `npm run build`; expected PASS.
- [x] 3.6 Commit `feat: tambah halaman stok dan penyesuaian`.

**Acceptance:** stok per cabang dan daftar menipis dapat dilihat admin/purchasing; penyesuaian hanya purchasing dan wajib alasan; ledger bisa difilter dan diexport.

---

### Task 4 — Pengajuan pembelian berkode

**Masalah:** belum ada jalur pengajuan beli, sehingga tidak ada yang bisa diputuskan.

**Files:**

- Create: migration `2026_12_22_000400`, `PurchaseStatus`, `PurchaseRequest`, `PurchaseRequestItem`, `PurchaseRequestPolicy`, `PurchaseRequestController`, `PurchaseRequestStoreRequest`, `PurchaseRequestTest`, view `purchases/index|form`.
- Modify: `AppServiceProvider`, `routes/web.php`, `config/exports.php` (subject `purchase_requests`).

**Interfaces:**

- `purchase_requests`: `code` string unique, `branch_id` FK restrict, `requested_by` FK users restrict, `status` enum default `menunggu`, `total_requested` decimal(15,2) default 0, `total_approved` decimal(15,2) default 0, `needed_at` date nullable, `submitted_at` datetime nullable, `received_at` datetime nullable, `note` text nullable, timestamps; index `(status, submitted_at)`, `(branch_id, status)`.
- `purchase_request_items`: `purchase_request_id` FK cascade, `item_id` FK restrict, `qty_requested` decimal(12,3), `qty_approved` decimal(12,3) default 0, `qty_received` decimal(12,3) nullable, `unit_price` decimal(15,2), `subtotal` decimal(15,2), timestamps.
- `PurchaseStatus`: `Menunggu='menunggu'`, `DisetujuiSebagian='disetujui_sebagian'`, `Disetujui='disetujui'`, `Ditolak='ditolak'`, `Diterima='diterima'`, `Dibatalkan='dibatalkan'`; `label(): string`; `isFinal(): bool` (semua kecuali `menunggu`).
- `PurchaseRequest::nextCode(CarbonInterface $at): string` → `PR-YYYYMM-NNN`.
- `PurchaseRequestController::store(PurchaseRequestStoreRequest $request): RedirectResponse` — satu transaksi, snapshot `unit_price` dari `Item::unit_price`, `subtotal = qty_requested × unit_price`, `total_requested` = sum, `status = menunggu`, `submitted_at = now()`; redirect `purchases.show` flash "Pengajuan pembelian dikirim.".
- Request rules: `branch_id` required exists; `needed_at` required date `after_or_equal:today`; `note` nullable max 500; `items` required array min 1; `items.*.item_id` required exists; `items.*.qty_requested` required numeric `gt:0`.
- Route: staf grup `['role:staf,manager', 'staff-menu:pengajuan_pembelian']` → `staff.purchase-requests.index|create|store|show` (path `staff/purchase-requests`); purchasing grup `['role:admin,manager']` → `purchases.index`, `purchases.show`.
- `PurchaseRequestPolicy::create(User $user): bool` → staf dengan menu `pengajuan_pembelian` atau manager purchasing; `viewAny` → admin, manager purchasing, staf (index discoped ke miliknya); `view` → pemilik, purchasing, admin; `report` → admin atau manager purchasing saja.
- Gate: `purchase.viewAny`, `purchase.create`, `purchase.view`, `purchase.report`.

**Langkah:**

- [x] 4.1 Tulis `PurchaseRequestTest`: staf dengan menu membuat pengajuan dua item → kode `PR-YYYYMM-001`, `total_requested` = sum subtotal, `unit_price` = snapshot `items.unit_price`, status `menunggu`; pengajuan kedua di bulan sama → `-002`; staf tanpa menu 403; `needed_at` kemarin 422; item qty 0 422; staf hanya melihat pengajuannya sendiri di index, purchasing melihat semua; export `purchase_requests` memuat kode dan total.
- [x] 4.2 Jalankan `php artisan test --filter=PurchaseRequestTest`; expected RED (tabel/route/controller belum ada).
- [x] 4.3 Implementasikan migration, enum, dua model (`items()`, `requester()`, `branch()`, `decisions()`), policy, FormRequest, controller `index|create|store|show`, gate, route, dua view.
- [x] 4.4 Tambahkan subject export `purchase_requests` (ability `purchase.report`).
- [x] 4.5 Jalankan focused test, full suite, Pint, `npm run build`; expected PASS.
- [x] 4.6 Commit `feat: tambah pengajuan pembelian`.

**Acceptance:** pengajuan tersimpan dengan kode unik berurutan dan total benar; harga satuan terkunci pada saat pengajuan; staf hanya melihat miliknya.

---

### Task 5 — Keputusan pembelian immutable dan aturan threshold

**Masalah:** belum ada mekanisme keputusan, sehingga pengajuan tidak bisa menjadi persetujuan yang mengikat.

**Files:**

- Create: migration `2026_12_22_000500`, `PurchaseDecisionAction`, `PurchaseDecision`, `PurchaseDecisionPolicy`, `PurchaseDecisionController`, `PurchaseDecisionRequest`, `PurchaseDecisionTest`, view `purchases/show`.
- Modify: `PurchaseRequest`, `AppServiceProvider`, `routes/web.php`.

**Interfaces:**

- `purchase_decisions`: `purchase_request_id` FK cascade, `actor_id` FK users restrict, `action` enum(`setuju`,`setuju_sebagian`,`tolak`), `amount_approved` decimal(15,2), `reason` text nullable, timestamps; index `(purchase_request_id, created_at)`.
- `PurchaseDecision` menolak perubahan: di `booted()` tambahkan `static::updating(fn () => throw new RuntimeException('Keputusan pembelian tidak dapat diubah.'))` dan penanganan serupa untuk `deleting`.
- `PurchaseDecisionPolicy::decide(User $user, PurchaseRequest $request): bool` → `total_requested >= setting('approval_threshold', 1000000)` ? `role === 'admin'` : `role === 'manager' && division === 'purchasing'`.
- `PurchaseDecisionRequest` rules: `action` required in `setuju,setuju_sebagian,tolak`; `reason` required `min:10` bila `action !== 'setuju'`, selain itu nullable; `items` required array; `items.*.id` required exists di request itu; `items.*.qty_approved` required numeric `min:0` dan `lte:qty_requested` item terkait (validasi manual di `after()`).
- `PurchaseDecisionController::store(PurchaseDecisionRequest $request, PurchaseRequest $purchaseRequest): RedirectResponse` — satu transaksi + `lockForUpdate()` pada header; tolak bila status bukan `menunggu` dengan error `action` = "Pengajuan ini sudah diputuskan."; hitung `total_approved`; status: semua `qty_approved == qty_requested` → `disetujui`, semua `0` → `ditolak`, sisanya → `disetujui_sebagian`; tulis satu baris `purchase_decisions`; redirect `purchases.show`.
- Route: `POST purchases/{purchaseRequest}/decide` → `purchases.decide` di grup `['role:admin,manager']`.

**Langkah:**

- [x] 5.1 Tulis `PurchaseDecisionTest`: admin menyetujui penuh pengajuan ≥ 1.000.000 → status `disetujui`, `total_approved` benar; manager purchasing 403 pada nilai ≥ threshold; manager purchasing menyetujui nilai < threshold; admin 403 pada nilai < threshold; keputusan sebagian tanpa `reason` 422; keputusan sebagian dengan `qty_approved` 0 semua → status `ditolak`; `qty_approved` melebihi `qty_requested` 422; keputusan kedua → 422 "sudah diputuskan" dan `purchase_decisions` tetap satu baris (Review Focus 3–4).
- [x] 5.2 Jalankan `php artisan test --filter=PurchaseDecisionTest`; expected RED.
- [x] 5.3 Implementasikan migration, enum, model immutable, policy, request, controller, route, dan `purchases/show.blade.php` (ringkasan, item, riwayat keputusan, form keputusan `@can('decide', $purchaseRequest)`).
- [x] 5.4 Jalankan focused test, full suite, Pint, `npm run build`; expected PASS.
- [x] 5.5 Commit `feat: tambah keputusan pembelian berjenjang`.

**Acceptance:** wewenang mengikuti threshold `total_requested`; keputusan final tidak dapat ditimpa; alasan wajib pada keputusan sebagian/ditolak; tidak ada stok yang bergerak pada tahap ini.

---

### Task 6 — Penerimaan barang, bukti wajib, dan draft kas

**Masalah:** barang datang tanpa jalur pencatatan, sehingga stok dan kas tidak pernah bertambah.

**Files:**

- Create: migration `2026_12_22_000600` (tiga tabel kas), `CashTransactionType`, `CashTransactionStatus`, `CashAccount`, `ExpenseCategory`, `CashTransaction`, `CashTransactionPolicy`, `CashSeeder`, `PurchaseReceiptController`, `PurchaseReceiptRequest`, `PurchaseReceiptTest`, view `purchases/receive`.
- Modify: `PurchaseRequest` (relasi `attachments()` morphMany, `cashTransaction()` morphOne), `DatabaseSeeder`, `config/exports.php` (subject `cash_transactions`), `AppServiceProvider`, `routes/web.php`.

**Interfaces:**

- `cash_accounts`: `name` unique, `type` string, `opening_balance` decimal(15,2) default 0, `opening_date` date, `is_active` bool default true, timestamps.
- `expense_categories`: `code` string unique, `name`, `is_system` bool default false, `is_active` bool default true, timestamps.
- `cash_transactions`: `date` date, `type` enum(`masuk`,`keluar`), `cash_account_id` FK restrict, `expense_category_id` FK nullable restrict, `amount` decimal(15,2), `status` enum(`draft`,`final`) default `draft`, `source_type`/`source_id` nullable morph, `created_by` FK users restrict, `confirmed_by` FK users nullable nullOnDelete, `confirmed_at` datetime nullable, `note` text nullable, timestamps; index `(date, type)`, `(status, date)`.
- `CashSeeder::run()` membuat kategori sistem `['code' => '1.2', 'name' => 'Beli Barang', 'is_system' => true]` dan tiga akun (`BCA`, `BRI`, `Cash`, `opening_balance` 0, `opening_date` hari ini).
- `PurchaseReceiptRequest` rules: `received_at` required date `before_or_equal:today`; `cash_account_id` required exists; `items` required array; `items.*.id`, `items.*.qty_received` numeric `min:0` dan `lte:qty_approved`; `foto_barang` nullable array; `foto_barang.*` image mimes jpg,jpeg,png,webp max 8192; `nota` nullable array dengan aturan file sama; `after()` menolak bila total file bukti = 0 dengan pesan "Wajib melampirkan minimal satu bukti: foto barang atau nota." dan menolak bila semua `qty_received` = 0.
- `PurchaseReceiptController::store(PurchaseReceiptRequest $request, PurchaseRequest $purchaseRequest, AttachmentService $attachments, StockService $stock): RedirectResponse` — satu transaksi: hanya status `disetujui`/`disetujui_sebagian`; set `qty_received`, `received_at`, status `diterima`; per item `record(Penerimaan, qty_received, unit_cost = unit_price)`; simpan file lewat `AttachmentService` (`FotoBarang`, `Nota`, max width 1600); buat `CashTransaction` draft (`type = keluar`, kategori kode `1.2`, amount = sum `qty_received × unit_price`, `source` = purchase request); tulis `ActivityLog::create()` bila ada item dengan `qty_received < qty_approved` dengan deskripsi menyebut selisih.
- Route: `GET purchases/{purchaseRequest}/receive` → `purchases.receive.create`, `POST purchases/{purchaseRequest}/receive` → `purchases.receive`, grup `['role:manager']` + policy `receive` (manager purchasing).
- `CashTransactionPolicy::viewAny(User $user): bool` → admin atau manager keuangan (dipakai export P6; di P5 hanya untuk export `cash_transactions`).

**Langkah:**

- [x] 6.1 Tulis `PurchaseReceiptTest`: penerimaan tanpa bukti 422 dan tidak ada movement/draft; bukti bukan gambar 422; penerimaan penuh → `qtyFor()` naik tepat, status `diterima`, satu draft `cash_transactions` amount = total diterima, kategori `1.2`, status `draft`; penerimaan sebagian (`qty_received < qty_approved`) → stok naik sebesar diterima dan satu baris `activity_logs` menyebut selisih; penerimaan saat status masih `menunggu` 422; role selain purchasing 403 (Review Focus 5–6).
- [x] 6.2 Jalankan `php artisan test --filter=PurchaseReceiptTest`; expected RED.
- [x] 6.3 Implementasikan tiga migration kas, tiga model, `CashSeeder` + panggil dari `DatabaseSeeder`, policy, request, controller, route, dan view penerimaan (per item qty diterima, dua input file `multiple`, ringkasan total).
- [x] 6.4 Tambahkan subject export `cash_transactions` (ability `cash.viewAny`) dan tombol Export XLSX di halaman penerimaan bila daftar draft ditampilkan.
- [x] 6.5 Jalankan focused test, full suite, Pint, `npm run build`; expected PASS.
- [x] 6.6 Commit `feat: tambah penerimaan barang dan draft kas`.

**Acceptance:** stok hanya bertambah di penerimaan; setiap penerimaan punya minimal satu bukti privat; draft kas terbentuk tepat satu per penerimaan dan belum dihitung sebagai kas final; selisih qty tercatat.

---

### Task 7 — Transfer stok antar cabang

**Masalah:** barang tidak bisa dipindahkan antar cabang tanpa merusak ledger.

**Files:**

- Create: migration `2026_12_22_000700`, `StockTransferStatus`, `StockTransfer`, `StockTransferItem`, `StockTransferPolicy`, `StockTransferController`, `StockTransferRequest`, `StockTransferDecisionRequest`, `StockTransferTest`, view `transfers/index|form|show`.
- Modify: `AppServiceProvider`, `routes/web.php`, `config/exports.php` (subject `stock_transfers`).

**Interfaces:**

- `stock_transfers`: `code` unique, `from_branch_id` FK restrict, `to_branch_id` FK restrict, `status` enum default `menunggu`, `total_value` decimal(15,2), `requested_by` FK restrict, `decided_by` FK nullable, `decided_at` nullable, `reason` text nullable, `received_at` nullable, `note` text nullable, timestamps; index `(status, total_value)`.
- `stock_transfer_items`: `stock_transfer_id` FK cascade, `item_id` FK restrict, `qty` decimal(12,3), `unit_cost` decimal(15,2), `subtotal` decimal(15,2), timestamps.
- `StockTransferStatus`: `Menunggu`, `Disetujui`, `Ditolak`, `Diterima`; `label()`, `isFinal()`.
- `StockTransfer::nextCode(CarbonInterface $at): string` → `TR-YYYYMM-NNN`.
- `StockTransferController::store(StockTransferRequest $request, StockService $stock): RedirectResponse` — `from_branch_id !== to_branch_id`; `assertAvailable()` per item pada cabang asal; `unit_cost = item.unit_price`; `total_value` = sum; status `menunggu`.
- `StockTransferController::decide(StockTransferDecisionRequest $request, StockTransfer $stockTransfer): RedirectResponse` — `decision` in `setuju,tolak`; `reason` required min 10 saat `tolak`; wewenang: `total_value >= setting('approval_threshold', 1000000)` → admin, di bawah → manager purchasing; keputusan kedua 422; **tidak** menulis movement.
- `StockTransferController::receive(StockTransfer $stockTransfer, StockService $stock): RedirectResponse` — hanya status `disetujui`; transaksi + lock; `assertAvailable()` ulang di cabang asal; dua movement per item (`TransferKeluar` negatif di asal, `TransferMasuk` positif di tujuan, `unit_cost` sama); set `received_at` + status `diterima`; tidak membuat `cash_transactions`.
- Route: grup `['role:admin,manager']` → `transfers.index|create|store|show`, `transfers.decide`, `transfers.receive`.

**Langkah:**

- [x] 7.1 Tulis `StockTransferTest`: pengajuan transfer menyimpan `total_value` benar dan tidak mengubah stok; approve tidak mengubah stok; receive membuat dua movement dan stok asal turun serta tujuan naik; tidak ada `cash_transactions` baru; transfer < threshold oleh manager purchasing berhasil, ≥ threshold oleh manager purchasing 403, ≥ threshold oleh admin berhasil; transfer dengan cabang asal = tujuan 422; stok asal terpakai habis setelah approve lalu receive → 422 dan stok tidak minus (Review Focus 7).
- [x] 7.2 Jalankan `php artisan test --filter=StockTransferTest`; expected RED.
- [x] 7.3 Implementasikan migration, enum, dua model, policy, dua FormRequest, controller, gate, route, dan tiga view.
- [x] 7.4 Tambahkan subject export `stock_transfers`.
- [x] 7.5 Jalankan focused test, full suite, Pint, `npm run build`; expected PASS.
- [x] 7.6 Commit `feat: tambah transfer stok antar cabang`.

**Acceptance:** stok berpindah hanya saat diterima; transfer tidak pernah membuat baris kas; nilai threshold menentukan approver; stok asal tidak bisa minus.

---

### Task 8 — Rekap, export, dan navigasi stok

**Masalah:** tabel stok/pengadaan belum bisa diexport dan menu belum lengkap, sehingga FR-16 belum terpenuhi.

**Files:**

- Create: `StockReportTest`.
- Modify: `config/exports.php`, `config/menu.php`, view `stock/index` (tombol export), `purchases/index`, `transfers/index`.

**Interfaces:**

- Subject export baru: `stocks` (`stock.report`), `stock_movements` (`stock.report`), `stock_usages` (`stock.report`), `purchase_requests` (`purchase.report`), `stock_transfers` (`transfer.report`), `cash_transactions` (`cash.viewAny`).
- Gate tambahan yang wajib didefinisikan: `transfer.viewAny`, `transfer.report`, `cash.viewAny`. `StockTransferPolicy::viewAny` → admin atau manager purchasing; `report` → sama. `CashTransactionPolicy::viewAny` → admin atau manager keuangan.
- Setiap subject memakai filter request yang sama dengan UI-nya (`from`, `to`, `branch_id`, `status`, `item_id` sesuai ketersediaan).
- Menu final grup Operasional (urutan setelah "Cuti & Izin"): `Stok Cabang` (`stock.index`, admin + manager purchasing), `Pergerakan Stok` (`stock.movements`, idem), `Pengajuan Pembelian` (`purchases.index`, admin + manager purchasing), `Transfer Stok` (`transfers.index`, admin + manager purchasing).
- Menu staf sudah ada (`staff.stock-usage.index`, `staff.purchase-requests.index`) dan tidak diubah namanya.

**Langkah:**

- [x] 8.1 Tulis `StockReportTest`: setiap subject export mengembalikan 200 + header benar untuk role berwenang; role tanpa wewenang 403; filter `branch_id` mempersempit baris export; `stock_usages` export memuat kode dan subtotal; tidak ada subject yang membocorkan `storage/app/private` path (kolom lampiran hanya URL signed).
- [x] 8.2 Jalankan `php artisan test --filter=StockReportTest`; expected RED untuk subject yang belum ada.
- [x] 8.3 Lengkapi `config/exports.php`, tambahkan tombol Export XLSX di tiap halaman index, dan entri menu yang belum ada.
- [x] 8.4 Jalankan focused test, full suite, Pint, `npm run build`; expected PASS.
- [x] 8.5 Commit `feat: tambah rekap dan export stok`.

**Acceptance:** enam subject export bekerja dengan filter sama seperti UI; tidak ada halaman tabel baru tanpa tombol export; sidebar hanya merender route yang benar-benar ada.

---

### Task 9 — Verifikasi end-to-end, dokumentasi, dan PR

**Masalah:** belum ada bukti alur utuh berjalan dan dokumentasi masih menyebut P5 sebagai "berikutnya".

**Files:**

- Create: `P5AcceptanceTest`.
- Modify: `DatabaseSeeder` (stok awal demo + akun pembelian demo bila perlu), `README.md`, `prd_development_takana-coffee-project.md`, plan ini.

**Interfaces:**

- `P5AcceptanceTest` alur penuh: staf mencatat pemakaian (stok turun) → staf mengajukan pembelian → manager purchasing memutuskan sebagian dengan alasan → manager purchasing menerima dengan bukti → stok naik sebesar qty diterima + satu draft kas → manager purchasing mengajukan transfer → admin/purchasing menyetujui → menerima → dua movement + stok tujuan naik → semua halaman index/show 200 untuk role berwenang dan 403 untuk yang tidak.
- `DatabaseSeeder` menulis stok awal demo via `StockMovement` tipe `penyesuaian` catatan `"Stok awal demo"` per cabang+item; tidak membuat pemakaian/pengajuan/penerimaan palsu.

**Langkah:**

- [x] 9.1 Tulis `P5AcceptanceTest` (alur penuh + guard flow + render smoke untuk `stock.index`, `stock.movements`, `stock-usages.index`, `purchases.index`, `purchases.show`, `transfers.index`).
- [x] 9.2 Jalankan `php artisan test --filter=P5AcceptanceTest`; perbaiki temuan sampai hijau.
- [x] 9.3 Tambahkan stok awal demo di `DatabaseSeeder`, jalankan `php artisan migrate:fresh --seed`.
- [x] 9.4 Update `README.md` (fitur P5, alur stok & pengadaan, batasan: draft kas belum punya UI konfirmasi sampai P6) dan PRD §8.1/§8.2 (P5 `selesai`, P6 `berikutnya`).
- [x] 9.5 Centang Task 1–9 di plan ini dan tambahkan section "## Catatan Implementasi P5 (deviasi dari plan)".
- [x] 9.6 Final gate: `php artisan migrate:fresh --seed`, `php artisan test`, `npm run build`, `vendor/laravel/pint/builds/pint --test app database/seeders tests routes config`, `git diff --check`.
- [x] 9.7 Commit `docs: tutup fase P5 stok dan pengadaan`.
- [x] 9.8 Push `feature/p5-stok-pengadaan` dan buka PR ke `dev`. Jangan menyatakan merged sebelum GitHub melaporkan `mergedAt`.

**Acceptance:** alur stok → pengajuan → keputusan → penerimaan → draft kas → transfer terbukti lewat test; dokumentasi menyebut P5 selesai; branch ter-push dan PR menargetkan `dev`.

---

## Definition of Done P5

1. `php artisan test` hijau seluruhnya, termasuk ledger, pemakaian, dashboard, pengajuan, keputusan, penerimaan, transfer, export, dan acceptance.
2. Stok tiap cabang hanya berasal dari `SUM(stock_movements.qty)`; tidak ada kolom qty yang bisa bertentangan.
3. Pemakaian staf langsung memotong stok, menolak qty > stok dengan menyebut sisa, dan tidak butuh approval.
4. Penyesuaian stok hanya oleh manager purchasing, wajib alasan min 10 karakter, tercatat di activity log.
5. Dashboard stok menipis bekerja dengan `branch_item_stocks.min_stock` sebagai override `items.min_stock`.
6. Pengajuan pembelian berkode `PR-YYYYMM-NNN` unik dan berurutan per bulan, dengan snapshot harga satuan.
7. Wewenang keputusan mengikuti `total_requested` terhadap `approval_threshold`: ≥ threshold hanya admin, < threshold hanya manager purchasing.
8. Keputusan immutable: tidak ada route/model yang bisa mengubah atau menghapus `purchase_decisions`; keputusan kedua ditolak.
9. Keputusan sebagian atau ditolak wajib `reason`; status mengikuti qty yang disetujui.
10. Penerimaan barang wajib minimal satu bukti (foto barang atau nota), stok masuk sebesar `qty_received × unit_price`, selisih tercatat.
11. Tepat satu draft `cash_transactions` kategori `1.2` per penerimaan, status `draft`, tidak menyentuh saldo final.
12. Transfer stok: approve tidak memindahkan stok, receive membuat dua movement, tidak ada baris kas, stok asal tidak minus.
13. Semua tabel stok/pengadaan punya export XLSX dengan filter yang sama seperti UI; tidak ada path privat di output.
14. PR P5 dibuka terhadap `dev`; status merge dilaporkan terpisah setelah `mergedAt` ada.

## Risiko & Catatan

- **Skema kas masuk ke P5.** Draft kas pada penerimaan menuntut `cash_accounts`, `expense_categories`, dan `cash_transactions` lebih awal dari P6. P5 hanya membuat skema + model + seeder minimal; CRUD, konfirmasi draft, saldo berjalan, laba rugi, dan grafik tetap milik P6. Kalau P6 ingin mengubah kolom kas, harus lewat migration baru.
- **Konflik design doc vs PRD soal bukti.** `2026-12-19-takana-operational-system-design.md` §8.4 menyebut bukti wajib sebelum status `disetujui`; PRD revisi 1.1 §6.9 menempatkan bukti di tahap penerimaan. **PRD menang**: keputusan boleh disetujui tanpa bukti, penerimaan wajib bukti.
- **Race pada stok.** `StockService` melakukan `lockForUpdate()` pada baris `stock_movements` cabang+item yang terlibat sebelum validasi. Pada MySQL, `SELECT ... FOR UPDATE` tanpa baris tidak mengunci apa pun; karena itu pemakaian dan penerimaan juga mengunci baris `branch_item_stocks` (unique per cabang+item) sebagai mutex, dan baris itu dibuat `firstOrCreate` sebelum validasi.
- **Presisi desimal.** SUM MySQL mengembalikan string; semua perbandingan memakai `round($x, 3)` dan `bccomp` tidak dipakai (ekstensi tidak dijamin). Selisih pembulatan di bawah 0,001 dianggap nol.
- **Stok awal hanya lewat penyesuaian.** Tidak ada tipe `saldo_awal`; seeder demo memakai `penyesuaian` dengan catatan eksplisit. Kalau audit P7 butuh membedakan, tambahkan penanda di `note` atau tipe baru lewat keputusan plan P7.
- **Pembatalan pengajuan.** Status `dibatalkan` disediakan di enum tetapi belum punya route di P5; pembatalan hanya boleh saat `menunggu` dan tidak menyentuh stok. Bila dibutuhkan, tambahkan di task lanjutan dengan test.
- **Transfer lintas cabang tanpa penerima per cabang.** PRD menyebut "cabang tujuan menandai diterima" tetapi role yang ada tidak terikat cabang untuk purchasing; P5 memakai manager purchasing sebagai penerima. Bila nanti leader cabang perlu menerima, tambahkan policy `receive` per cabang.
- **Draft kas belum punya UI konfirmasi.** Sampai P6, draft hanya bisa dilihat lewat export `cash_transactions`; jangan menampilkan tombol konfirmasi di P5.

## Urutan & ketergantungan

```text
T1 ledger stok
 └── T2 pemakaian ── T3 dashboard/penyesuaian ── T8 export & menu
 └── T4 pengajuan ── T5 keputusan ── T6 penerimaan + draft kas
                                  └── T7 transfer ── T8
T9 acceptance setelah T1–T8 hijau
```

T2 dan T4 bisa dikerjakan paralel setelah T1 karena tidak berbagi file. T5 butuh T4; T6 butuh T5 dan skema kasnya sendiri; T7 butuh T1 (dan `CashTransaction` hanya untuk memastikan tidak ada baris kas yang dibuat).

## Perbaikan Pasca-Audit P5

Audit kesesuaian plan vs kode menemukan tiga ketidaksesuaian; semuanya sudah diperbaiki.

1. **Langkah 6.4 — daftar draft kas di halaman penerimaan.** `PurchaseReceiptController::create()` kini memuat `drafts` (query morph ke `purchases`), dan `purchases/receive.blade.php` menampilkan tabel "Draft Kas Terkait" berisi tanggal, akun, kategori, status, jumlah. Tombol Export XLSX dipasang di blok itu dengan `@can('cash.viewAny')`, sehingga praktis tidak tampil untuk penerima karena ability itu hanya dimiliki admin dan manager keuangan. Akses export untuk role berwenang dipindah ke `purchases/show.blade.php` (blok "Draft Kas") yang memang bisa dibuka admin.
2. **Langkah 2.3 — objek yang dikunci.** Teks langkah dikoreksi: mutex-nya `branch_item_stocks` (`lockBranchItem()` → `firstOrCreate` + `lockForUpdate`), bukan `stock_movements`. Alasannya sudah tertulis di Risiko & Catatan: `SELECT ... FOR UPDATE` tanpa baris tidak mengunci apa pun, jadi baris unik per cabang+item dipakai sebagai mutex.
3. **Langkah 8.3 — filter yang sama seperti UI.** `stock-usages/index.blade.php` kini punya dropdown `branch_id` (hanya dirender untuk non-staf, karena staf terkunci cabangnya) sehingga filter export `stock_usages` punya padanan di layar. `StockUsageController::index()` mengirim `$branches` (kosong untuk staf) dan tetap menyaring `branch_id` di query.

Test penjaga: `PurchaseReceiptTest` ("halaman penerimaan menampilkan daftar draft kas terkait", "admin melihat ringkasan draft kas dan tombol export pada detail pengajuan") dan `StockUsageTest` ("halaman pemakaian menampilkan filter cabang bagi purchasing").

Catatan yang tidak diubah karena bukan cacat: menu **Kas Kecil** di `config/menu.php` belum punya route, tetapi `partials/sidebar.blade.php` merendernya sebagai `<span aria-disabled title="Segera hadir">` — bukan tautan mati. Slot itu memang disiapkan untuk P6.

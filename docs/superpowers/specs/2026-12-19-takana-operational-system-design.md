# Sistem Operasional Takana Coffee — Design

Tanggal: 2026-12-19
Status: draft untuk approval
Repo: `C:\Users\Arkan Naufal\Documents\Kerjaan\VS Code\takana-coffee-project` (Laravel 13, PHP 8.4, MySQL)
Acuan visual: `C:\Users\Arkan Naufal\Documents\Kerjaan\VS Code\takana-demo-ui` (TailAdmin HTML, localStorage — hanya referensi tampilan)

## 1. Intent dan kenapa

Takana Coffee punya 4 cabang (semua di Rawamangun) yang operasionalnya sekarang jalan tanpa sistem: presensi manual, stok bahan tidak terlacak, belanja tidak ada kontrol, kas dicatat terpisah, penilaian karyawan lisan. Owner tidak punya satu sumber kebenaran untuk kehadiran, stok, dan uang.

Yang dibangun: satu aplikasi web (satu database) berisi dua dunia — **sistem operasional** (admin, manager, staf) dan **company profile** (admin compro). Sistem operasional harus menjawab tiga pertanyaan owner tiap hari: siapa masuk hari ini di cabang mana, stok bahan apa yang mau habis, dan uang masuk-keluar hari ini berapa.

## 2. Goals

- Presensi berbasis HP: selfie + geofence radius cabang, tercatat jam & jarak, otomatis alpha kalau tidak absen, auto-checkout kalau lupa.
- Stok bahan per cabang terlacak dari pengajuan beli → barang datang → pemakaian harian → transfer antar cabang.
- Belanja dan transfer terkontrol: nilai ≥ Rp 1.000.000 di-approve admin, di bawah itu manager purchasing; approval boleh sebagian dengan alasan wajib.
- Kas harian per akun (BCA/BRI/cash) dengan kode pengeluaran, laba rugi harian/bulanan, audit 1 periode (12 bulan).
- Penilaian karyawan oleh leader staf, hasilnya hanya ke admin & manager operasional.
- Semua tabel bisa export Excel. Semua aktivitas ter-log (nilai lama → baru). Semua role punya menu sendiri.

## 3. Non-goals

- Payroll/penggajian. Sistem hanya menyediakan data kehadiran; hitung gaji di luar.
- POS/kasir per cup. Pemasukan diinput manual oleh manager keuangan.
- Face recognition. Verifikasi = selfie tersimpan + geofence, direview manusia.
- Mode offline. Absen butuh sinyal; foto disimpan ulang kalau upload gagal.
- Push notification / WhatsApp. Notifikasi hanya in-app (tabel `login_notifications` yang sudah ada dipakai ulang jadi `notifications`).
- Multi-tenant / jual ke coffee shop lain. Satu owner, satu tenant.

## 4. Anti-goals (kalau ini terjadi, buildnya gagal)

- Absen bisa dipalsukan dari rumah (geofence longgar atau foto bisa diunggah tanpa kamera).
- Angka stok dan angka kas saling bertentangan karena ada jalur edit langsung tanpa jejak.
- Manager bisa melihat laba rugi atau audit (bocor wewenang).
- Tabel baru ditambah tanpa export dan tanpa activity log.

## 5. Constraints

- Laravel 13 + PHP 8.4, MySQL (Laragon), Tailwind 4 via Vite, Pest 5. Yang sudah jadi: login, profil, avatar, ubah password, logout, dashboard admin kosong, `role:admin` middleware, seeder akun semua role.
- Kamera & Geolocation **wajib HTTPS** di production. Dev pakai `http://localhost` (diizinkan browser). Deploy: domain + SSL, bukan IP.
- HP kelas bawah Android + sinyal cabang tidak stabil → halaman absen harus < 200 KB JS, tanpa framework JS.
- Foto: 2 bulan retensi otomatis. DB simpan path, file di disk, job harian yang hapus.
- 4 cabang, ~10-15 karyawan per cabang. Skala kecil, tidak perlu optimasi query agresif.

## 6. Approaches yang dipertimbangkan

**A. Port semua Blade dulu, backend belakangan.** 40 halaman demo jadi Blade statis, lalu diisi. Ditolak: bentuk data belum pasti, tiap halaman akan dibongkar ulang saat migrasi nyata muncul — kerja dua kali, persis kesalahan yang sudah terjadi di demo localStorage.

**B. Fondasi dulu, lalu modul end-to-end satu per satu. (DIPILIH)** Fondasi bersama dibangun sekali (role & menu, cabang, activity log, export, storage foto + retensi, settings, layout per role, komponen tabel). Setelah itu tiap modul diselesaikan penuh: migrasi → model → policy → controller → Blade → test Pest → commit. Modul yang selesai langsung bisa dipakai, dan modul berikutnya makin cepat karena fondasi tidak diulang.

**C. Selesaikan per role (admin 100%, lalu manager, lalu staf).** Ditolak: presensi, inventory, dan approval dipakai lintas role. Tiap role akan membangun ulang modul yang sama, dan aturan wewenang gampang bocor karena diputuskan tiga kali.

Alasan B menang: modul terberat (presensi geofence, approval bertingkat, arus kas) semuanya bergantung ke fondasi yang identik. Fondasi yang sama juga yang membuat aturan "admin hanya view only di X" bisa ditegakkan satu tempat (policy), bukan di tiap controller.

## 7. Stack decisions (call dari builder)

- **Blade + Tailwind 4** (sudah ada), tanpa framework JS. Interaktif pakai vanilla JS kecil di per halaman.
- **ApexCharts** (npm) untuk grafik arus kas & laba rugi — sama dengan yang dipakai TailAdmin.
- **`openspout/openspout`** untuk export xlsx (streaming, tanpa wrapper). Satu kelas `ExcelExport` dipakai semua tabel: query builder + peta kolom.
- **`intervention/image`** untuk resize foto (selfie maks 800px, bukti maks 1600px, JPEG q75) sebelum simpan.
- **Activity log ditulis sendiri** (`activity_logs` + trait `LogsActivity` yang dipanggil di model event `updated`), bukan `spatie/laravel-activitylog`. Satu tabel, satu trait, tidak perlu package.
- **Penyimpanan foto**: disk `local` (`storage/app/private`), disajikan lewat route bertanda tangan (`/files/{attachment}`) yang cek otorisasi. Bukan `public/` supaya foto selfie tidak bisa diakses tanpa login.
- **Chart & angka uang**: simpan `decimal(15,2)`, tampil `Rp 1.200.000`. Tidak pakai float.
- **Zona waktu** `Asia/Jakarta` di `config/app.php`.

## 8. Skema data

Konvensi: semua tabel punya `id`, `timestamps`, dan soft delete hanya di tabel master (users, items, branches, cash_accounts, expense_categories).

### 8.1 Fondasi
- **`branches`** — name, address, latitude (decimal 10,7), longitude (decimal 10,7), radius_m (default 150), is_active.
- **`users`** (ubah tabel yang ada) — tambah `branch_id` (FK nullable, **wajib hanya untuk staf/leader**), `division` enum(`operasional`,`keuangan`,`purchasing`) nullable, `is_active`. Manager dan admin selalu `branch_id = null` karena wewenangnya lintas 4 cabang. Kolom `branch` (string) dan enum cabang lama (`Rawamangun|Dago|Paskal`) di-drop.
  Migrasi data: database dev hanya berisi hasil seeder, jadi skema dibangun dengan **`migrate:fresh`**. Tidak ada data produksi yang perlu dipetakan. Seeder baru mengisi 4 cabang Rawamangun dengan koordinat nyata.
- **`staff_menus`** (JSON di `users.staff_menus`, cast array) — daftar menu yang di-checklist manager ops saat bikin akun staf. Nilai valid dari enum PHP `StaffMenu`: `pemakaian_stok`, `pengajuan_pembelian`, `tukar_shift`, `log_aktivitas`, `penilaian_karyawan` (yang terakhir hanya muncul kalau staf ditandai leader). JSON dipilih daripada tabel pivot karena himpunannya kecil, tetap, dan tidak pernah di-query massal.
- **`settings`** — key, value, group. Isi awal: `cuti_quota_days` (12), `approval_threshold` (1000000), `attendance_radius_default` (150), `photo_retention_months` (2), `evaluation_criteria` (JSON), `late_tolerance_minutes` (5), `early_tolerance_minutes` (5), `auto_checkout_grace_minutes` (30).
- **`activity_logs`** — user_id, action, subject_type, subject_id, description, old_values JSON, new_values JSON, ip, created_at. Satu baris per perubahan. Admin lihat semua; role lain hanya `user_id = dirinya`.
- **`attachments`** — morph (`attachable_type`,`attachable_id`), path, kind enum(`selfie`,`nota`,`foto_barang`,`bukti_transfer`,`surat_dokter`), uploaded_by, created_at.
- **`notifications`** — dipakai ulang dari `login_notifications`, tambah kolom `type`, `payload` JSON.

### 8.2 Master data
- **`items`** — name, unit enum(`kg`,`gram`,`liter`,`ml`,`pcs`,`dus`,`pack`), package_qty (isi per kemasan), package_price (harga total kemasan), unit_price (harga satuan, diturunkan = package_price / package_qty), min_stock (global), is_active.
  Harga satuan disimpan, bukan dihitung saat query, karena dipakai untuk nilai transfer dan HPP; dihitung ulang saat `package_price` atau `package_qty` disimpan.
- Min stok global (bukan per cabang): keempat cabang punya menu yang sama. Kalau nanti beda, tambah `branch_item_stocks.min_stock` (kolom sudah disiapkan nullable).

### 8.3 Stok
- **`branch_item_stocks`** — branch_id, item_id, min_stock nullable, unique(branch,item). **Kolom `qty` tidak disimpan**; stok berjalan = SUM(`stock_movements.qty`) per cabang+barang. Ledger jadi satu-satunya sumber kebenaran, tidak ada angka yang bisa bertentangan. Kalau nanti lambat, tambah kolom cache yang di-update di observer.
- **`stock_movements`** — branch_id, item_id, type enum(`penerimaan`,`pemakaian`,`transfer_keluar`,`transfer_masuk`,`penyesuaian`), qty (signed: keluar negatif), unit_cost, ref_type, ref_id (morph), user_id, note, created_at.
- **`stock_usages`** — code, branch_id, usage_date, submitted_by, note, timestamps. Header pemakaian stok harian oleh staf.
- **`stock_usage_items`** — stock_usage_id, item_id, qty, unit_cost, subtotal.
  Pemakaian **langsung memotong stok** (tidak ada approval). Validasi: qty tidak boleh melebihi stok cabang saat itu; kalau stok fisik ternyata beda, koreksi lewat `stock_movements` tipe `penyesuaian` oleh manager purchasing — bukan lewat edit pemakaian.

### 8.4 Pengadaan
- **`purchase_requests`** — code (`PR-202612-001`), branch_id, requested_by, status enum(`menunggu`,`disetujui_sebagian`,`disetujui`,`ditolak`,`diterima`,`dibatalkan`), total_requested, total_approved, submitted_at, needed_at, received_at, timestamps.
- **`purchase_request_items`** — purchase_request_id, item_id, qty_requested, qty_approved, qty_received nullable, unit_price, subtotal.
- **`purchase_decisions`** — purchase_request_id, actor_id, action enum(`setuju`,`setuju_sebagian`,`tolak`), amount_approved, reason (nullable, **wajib** kalau action = setuju_sebagian), created_at. Tabel sendiri supaya riwayat keputusan tidak bisa ditimpa.
- Aturan wewenang nilai: `total_requested >= settings.approval_threshold` → hanya **admin**; di bawah → hanya **manager purchasing**. Admin tidak bisa approve di bawah threshold, purchasing tidak bisa di atas. Bukti (nota/foto barang) wajib ≥ 1 file sebelum status bisa jadi disetujui.
- Aturan **penerimaan**: manager purchasing menandai `diterima` dengan `qty_received` per item (boleh kurang dari `qty_approved`), wajib foto barang, mengisi `received_by` dan `received_at`. Stok masuk = `qty_received × unit_price`, bukan qty yang disetujui. Selisih kurang otomatis tercatat di activity log.

### 8.5 Transfer stok
- **`stock_transfers`** — code, from_branch_id, to_branch_id, status enum(`menunggu`,`disetujui`,`ditolak`,`diterima`), total_value, requested_by, decided_by, decided_at, reason, received_at, timestamps.
- **`stock_transfer_items`** — stock_transfer_id, item_id, qty, unit_cost, subtotal.
- Aturan: nilai transfer (`qty × item.unit_price`) ≥ threshold → admin; di bawah → manager purchasing. Transfer disetujui → dua baris `stock_movements` (keluar dari asal, masuk ke tujuan) saat `diterima`, bukan saat disetujui, supaya barang yang belum sampai tidak menaikkan stok tujuan.
- Transfer antar cabang **tidak menyentuh kas**: itu perpindahan barang internal, bukan pengeluaran.

### 8.6 Shift & jadwal
- **`shifts`** — name (`Pagi`,`Siang`,`Malam`), start_time, end_time, crosses_midnight bool. Manager ops boleh bikin/edit (nama & jam). Shift malam 20:00–24:00 sesuai kesepakatan; kalau jadi 20:00–00:30, `crosses_midnight` menangani.
- **`shift_schedules`** — user_id, shift_id, branch_id nullable (null untuk manager), work_date, created_by, unique(user_id, work_date).
  Staf di-assign manager ops (dan hanya di cabangnya sendiri). Manager di-assign **admin** (semua divisi), karena manager tidak terplot cabang.
- **`shift_swap_requests`** — requester_schedule_id, target_schedule_id, requester_id, target_user_id, status enum(`menunggu`,`disetujui`,`ditolak`,`dibatalkan`), note, decided_by, decided_at, decision_note.
  Validasi: kedua jadwal di masa depan, `requester` dan `target` **role sama** dan **cabang sama** (untuk manager: divisi sama), tidak ada jadwal lain di tanggal tujuan. Approve = tukar `user_id` di dua baris `shift_schedules`. Approve oleh manager ops.

### 8.7 Presensi
- Cakupan: **hanya manager dan staf** (termasuk leader). Admin dan admin compro tidak punya menu absen. Manager tidak terplot cabang, jadi saat check-in ia **memilih cabang** dari 4 cabang; `attendances.branch_id` menyimpan cabang yang dipilih dan radiusnya yang dipakai.
- **`attendances`** — user_id, branch_id, shift_schedule_id nullable, work_date, check_in_at, check_in_lat, check_in_lng, check_in_distance_m, check_in_photo_path, check_in_reason (alasan kalau telat/datang duluan), check_out_at, check_out_distance_m, check_out_photo_path, check_out_reason, status enum(`hadir`,`terlambat`,`pulang_cepat`,`alpha`,`izin`,`cuti`,`sakit`), is_auto_checkout, late_minutes, early_minutes, unique(user_id, work_date).
  Aturan:
  - Check-in hanya dari dalam radius cabang (jarak haversine dihitung server dari lat/lng yang dikirim; kalau > radius, ditolak dengan jarak aktual).
  - Selfie wajib, diambil langsung dari kamera (`capture` di input file), bukan pilih dari galeri.
  - Telat > 5 menit atau datang > 5 menit lebih awal → `reason` wajib (min 10 karakter).
  - Check-out memakai prosedur yang sama dengan check-in: **wajib dalam radius cabang dan wajib selfie**. Jam checkout bebas; kalau lewat 30 menit dari jam pulang shift → `AutoCheckoutAttendance` job mengisi check_out_at = jam pulang shift, `is_auto_checkout = true`.
  - **Koreksi presensi**: manager ops dan admin boleh mengubah/membatalkan baris presensi (misal staf lupa checkout dan tidak kena auto), wajib mengisi alasan, tercatat di `activity_logs`. Kalau status `alpha` dibatalkan, `leave_balances.used_days` dikembalikan 1 hari. Tidak ada role lain yang boleh mengoreksi.
  - Job `MarkAbsentAttendance` tiap jam 23:55: siapa yang punya jadwal hari itu tapi tidak punya baris `attendances` → status `alpha`, dan memotong saldo cuti 1 hari.
  - Tukar shift tidak mengubah presensi yang sudah tercatat; presensi mengikuti `shift_schedule_id` saat check-in.

### 8.8 Cuti & izin
- **`leave_requests`** — user_id, type enum(`cuti`,`izin`,`sakit`), start_date, end_date, days_count, reason, attachment (via `attachments`, `surat_dokter`), status enum(`menunggu`,`disetujui`,`ditolak`,`dibatalkan`), decided_by, decided_at, decision_note, is_beyond_balance.
- **`leave_balances`** — user_id, year, quota_days (salinan `settings.cuti_quota_days` saat baris dibuat, admin boleh ubah per karyawan), used_days, unique(user_id,year).
  Aturan: cuti & izin & alpha memotong `used_days` (1 hari penuh; setengah hari dihitung 1). Rentang dihitung **hari kalender**, bukan hari kerja, karena Takana buka tiap hari — `days_count = end_date - start_date + 1`. Sakit dengan surat dokter tidak memotong. Saldo habis → pengajuan tetap boleh, ditandai `is_beyond_balance` (dipotong gaji manual di luar sistem).
  Approve: manager ops **atau** admin (siapa pun yang lebih dulu). 1 level, tanpa berjenjang.
  Disetujui → sistem membuat/menandai baris `attendances` tanggal tsb dengan status sesuai tipe, sehingga rekap tidak menghitungnya alpha.

### 8.9 Penilaian karyawan
- **`employee_evaluations`** — evaluator_id (leader), subject_id (staf), period (`2026-12`), scores JSON (`{kedisiplinan: 4, keramahan: 5, ...}`), total_score (rata-rata), note, created_at. Unique(evaluator, subject, period).
- Kriteria dari `settings.evaluation_criteria` (default 5 aspek, skala 1–5, bisa diubah admin).
- Leader hanya bisa menilai staf **di cabangnya**, bukan dirinya, bukan manager.
- Hasil terlihat oleh admin & manager ops saja. Yang dinilai tidak bisa melihat skornya.

### 8.10 Kas & keuangan
- **`cash_accounts`** — name (`BCA`,`BRI`,`Cash`), type enum(`bank`,`cash`), opening_balance, opening_date, is_active. Saldo berjalan = `opening_balance` + masuk − keluar sampai tanggal tersebut. Admin boleh mengubah saldo awal, ter-log di activity log.
- **`expense_categories`** — code (`1.1`), name (`Gaji Karyawan`), is_active. Kode manual diisi manager keuangan, unik.
- **`cash_transactions`** — date, type enum(`masuk`,`keluar`), cash_account_id, expense_category_id nullable (wajib untuk `keluar`, harus null untuk `masuk`), amount, note, status enum(`draft`,`final`) default `final`, source_type/source_id nullable (morph ke penerimaan barang), created_by, confirmed_by, confirmed_at, timestamps.
  **Sambungan ke pengadaan**: saat manager purchasing menandai barang diterima, sistem membuat `cash_transactions` **draft** (keluar, kategori `1.2 Beli Barang`, akun kas dipilih purchasing, amount = total qty diterima × harga, `source` = purchase request). Manager keuangan mengonfirmasi draft → status `final`. Draft tidak ikut dihitung di laba rugi & arus kas sampai final.
  **Tidak per cabang**: divisi keuangan mewakili semua cabang, dan sketsa klien tidak memisahkan kas per cabang. Kalau nanti perlu, tambah `branch_id` nullable (kolom disiapkan).
- **Laba rugi & arus kas tidak disimpan sebagai tabel.** Dihitung dari `cash_transactions` per periode, dengan indeks `(date, type)`. Angka harian, bulanan, dan 12 bulan untuk audit semuanya satu query yang di-group. Menyimpan rekap terpisah akan menciptakan dua sumber angka yang bisa berbeda.
- **Wewenang**: manager keuangan = penuh atas `cash_transactions` (input/edit/hapus dengan jejak log). Laba rugi = **admin** penuh (lihat detail + export). Audit (akumulasi 12 bulan) = **admin** penuh. Manager keuangan & role lain: view only.

### 8.11 SOP & resep
- **`sop_documents`** — title, category enum(`sop`,`resep`), body (nullable, teks), pdf_path (nullable), uploaded_by, is_active. Salah satu dari body/pdf wajib ada.
- Upload/edit: manager ops. View: admin, staf (leader & non-leader). Manager divisi lain tidak punya menu ini.

### 8.12 Company profile (admin compro)
- **`compro_pages`** — slug, title, hero_image_path, body (HTML dari editor sederhana), seo_title, seo_description, is_published, sort, timestamps.
- **`compro_galleries`** — image_path, caption, sort, is_published.
- **`compro_settings`** — key/value: nama perusahaan, tagline, alamat, telepon, jam buka, sosial media, link maps.
- Halaman publik: `/` (landing), `/menu`, `/tentang`, `/galeri`, `/kontak` — semua dari tabel di atas. Admin compro hanya bisa masuk area `/compro/*` dan `/profile`; admin operasional tidak bisa masuk `/compro/*`. Satu database, dua menu tree.

## 9. Matriks wewenang

| Modul | Admin | Mgr Ops | Mgr Keuangan | Mgr Purchasing | Leader Staff | Staf | Admin Compro |
|---|---|---|---|---|---|---|---|
| Cabang, barang, pengguna manager | penuh | – | – | – | – | – | – |
| Pengguna staf | lihat | penuh (bikin/edit, checklist menu) | – | – | – | – | – |
| Shift (bikin/edit) | lihat | penuh | – | – | – | – | – |
| Jadwal staf | lihat | penuh | – | – | lihat | lihat | – |
| Assign manager ke jadwal | penuh | – | – | – | – | – | – |
| Tukar shift (approve) | lihat | penuh | – | – | ajukan | ajukan | – |
| Presensi diri | – | ya (pilih cabang) | ya (pilih cabang) | ya (pilih cabang) | ya | ya | – |
| Koreksi presensi | penuh | penuh | – | – | – | – | – |
| Rekap presensi | lihat + export | lihat + export | – | – | – | – | – |
| Cuti (approve) | ya | ya | – | – | ajukan | ajukan | – |
| Persediaan (lihat stok) | lihat | – | – | penuh | pemakaian stok | pemakaian stok (jika di-checklist) | – |
| Pengajuan beli | approve ≥1jt | – | – | approve <1jt + ajukan | – | ajukan (jika di-checklist) | – |
| Transfer stok | approve ≥1jt | – | – | approve <1jt + ajukan | – | – | – |
| Arus kas | lihat | – | penuh + konfirmasi draft | – | – | – | – |
| Laba rugi | penuh | – | lihat | – | – | – | – |
| Audit 12 bulan | penuh | – | lihat | – | – | – | – |
| Penilaian karyawan | lihat | lihat | – | – | isi | – | – |
| SOP & resep | lihat | penuh | – | – | lihat | lihat | – |
| Log aktivitas | semua user | diri sendiri | diri sendiri | diri sendiri | diri sendiri | diri sendiri | diri sendiri |
| Company profile | – | – | – | – | – | – | penuh |

Aturan ditegakkan di **Policy per model** + middleware `role:` + middleware `staff-menu:` untuk menu checklist. Tidak ada pengecekan role di dalam Blade selain untuk menyembunyikan elemen.

## 10. Urutan build

Tiap fase berakhir dengan test Pest hijau dan satu commit.

- **P0 Fondasi** — `branches`, refactor `users` (branch_id, division, is_active, staff_menus), settings, activity log + trait, attachments + job retensi 2 bulan, `ExcelExport` + route export generik, layout per role (sidebar dari policy), komponen tabel/filter/pagination, route dashboard manager/staff/compro.
- **P1 Master data** — CRUD cabang, CRUD pengguna (admin→manager; manager ops→staf + checklist), CRUD barang (harga kemasan → harga satuan).
- **P2 Shift & jadwal** — CRUD shift, penjadwalan staf per cabang, assign manager oleh admin, pengajuan & approval tukar shift, notifikasi in-app.
- **P3 Presensi** — halaman absen HP (kamera + geolokasi), check-in/out, alasan telat/duluan, job auto-checkout, job alpha, rekap presensi + export.
- **P4 Cuti** — pengajuan, approval, saldo tahunan, alpha memotong saldo, rekap gabungan presensi+cuti.
- **P5 Stok & pengadaan** — stok per cabang dari ledger, pemakaian stok harian (staf, `stock_usages`), pengajuan beli + approval sebagian + bukti, penerimaan dengan qty aktual + draft kas, transfer stok + approval, dashboard stok menipis.
- **P6 Kas** — akun kas + saldo awal, kategori pengeluaran berkode, transaksi masuk/keluar, konfirmasi draft dari penerimaan barang, arus kas harian + saldo berjalan, laba rugi harian/bulanan, grafik.
- **P7 Audit** — akumulasi 12 bulan, tampilan audit admin, export.
- **P8 Penilaian karyawan** — form leader, rekap admin & manager ops.
- **P9 SOP & resep** — upload PDF / teks, view per role.
- **P10 Log aktivitas** — halaman admin semua user, versi diri sendiri untuk role lain, diff nilai lama→baru.
- **P11 Company profile** — CMS admin compro + halaman publik.
- **P12 Hardening** — retensi foto, uji responsif HP, seeder data demo, uji end-to-end tiap role.

## 11. Yang diserahkan ke builder

- Bentuk komponen tabel (filter, search, pagination, tombol export) — bebas, asal dipakai semua modul.
- Kriteria penilaian default (5 aspek) dan skala.
- Layout dashboard tiap role: widget apa saja (ikut demo UI sebagai acuan).
- Desain halaman publik company profile.
- Nama kolom/route internal, struktur folder controller (`Admin/`, `Manager/`, `Staff/`, `Compro/`, `Public/`).
- Isi seeder data demo (4 cabang Rawamangun dengan koordinat nyata, ±12 staf per cabang).
- Editor teks compro: textarea + markdown sederhana, atau HTML mentah. (Rekomendasi: textarea dengan subset HTML yang di-sanitize.)
- Konfigurasi deployment (Laragon dev, VPS + SSL production).
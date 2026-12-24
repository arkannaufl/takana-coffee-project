# PRD — Sistem Operasional & Company Profile Takana Coffee

Versi: 1.1 (revisi jendela waktu presensi, bukti cuti, tahap pengadaan, kategori kas sistem)
Tanggal: 2026-12-19
Revisi 1.1: FR-06 jendela waktu & toleransi presensi · FR-07 lampiran surat dokter · FR-09 pemisahan bukti approval vs penerimaan · FR-11 kategori pengeluaran sistem + pengecualian draft
Repo: `C:\Users\Arkan Naufal\Documents\Kerjaan\VS Code\takana-coffee-project`
Dokumen pendukung: `docs/superpowers/specs/2026-12-19-takana-operational-system-design.md` (detail teknis), `docs/superpowers/plans/2026-12-19-p0-fondasi-master-data.md` (rencana task P0–P1)

---

## 1. Ringkasan

Takana Coffee punya 4 cabang, semuanya di Rawamangun. Operasional hari ini jalan tanpa sistem: presensi manual, stok bahan tidak terlacak, belanja tanpa kontrol, kas dicatat terpisah, penilaian karyawan lisan. Owner tidak punya satu sumber kebenaran.

Sistem ini menggantikannya dengan **satu aplikasi web, satu database, dua dunia**:

1. **Sistem operasional** — dipakai admin, manager (3 divisi), dan staf.
2. **Company profile** — CMS untuk website publik, dipakai satu role khusus `admin_compro`.

Ukuran keberhasilan: owner bisa menjawab tiga pertanyaan tiap hari tanpa bertanya ke siapa pun — *siapa masuk hari ini di cabang mana, stok bahan apa yang mau habis, uang masuk-keluar hari ini berapa* — dan semua jawabannya bisa diexport ke Excel.

---

## 2. Aktor dan wewenang

### 2.1 Role

| Role | Cakupan | Inti tugas |
|---|---|---|
| `admin` | Semua 4 cabang | Owner. Master data cabang/barang/akun manager, assign manager ke jadwal, approve beli ≥ Rp 1 jt, laba rugi, audit 12 bulan, semua log |
| `manager` divisi `operasional` | Semua 4 cabang | Bikin/edit shift, jadwal staf, approve tukar shift, bikin/edit akun staf + checklist menu, approve cuti, koreksi presensi, penilaian, SOP & resep |
| `manager` divisi `keuangan` | Semua 4 cabang | Penuh atas arus kas: input/edit/hapus transaksi, konfirmasi draft dari penerimaan barang. Laba rugi & audit hanya lihat |
| `manager` divisi `purchasing` | Semua 4 cabang | Approve pembelian & transfer < Rp 1 jt, ajukan pembelian/transfer, terima barang (qty aktual + foto), penyesuaian stok |
| `staf` leader | 1 cabang | Semua menu staf + isi penilaian karyawan untuk staf cabangnya |
| `staf` non-leader | 1 cabang | Absen, ajukan cuti, ajukan tukar shift, pemakaian stok, ajukan pembelian — sesuai checklist menu |
| `admin_compro` | Tidak ikut operasional | Kelola halaman publik, galeri, identitas perusahaan |

Manager **tidak terikat cabang** — wewenangnya lintas 4 cabang. Staf **wajib terikat 1 cabang**, satu leader per cabang.

### 2.2 Checklist menu staf

Saat manager ops membuat akun staf, ia mencentang menu yang boleh diakses: `pemakaian_stok`, `pengajuan_pembelian`, `tukar_shift`, `log_aktivitas`, dan `penilaian_karyawan` (hanya muncul kalau staf ditandai leader). Menu tidak dicentang = tidak dirender di sidebar **dan** ditolak middleware, bukan disembunyikan saja.

### 2.3 Matriks wewenang

| Modul | Admin | Mgr Ops | Mgr Keuangan | Mgr Purchasing | Leader | Staf | Admin Compro |
|---|---|---|---|---|---|---|---|
| Cabang, barang, akun manager | penuh | – | – | – | – | – | – |
| Akun staf | lihat | penuh | – | – | – | – | – |
| Shift (bikin/edit jam) | lihat | penuh | – | – | – | – | – |
| Jadwal staf | lihat | penuh | – | – | lihat | lihat | – |
| Assign manager ke jadwal | penuh | – | – | – | – | – | – |
| Tukar shift | lihat | approve | – | – | ajukan | ajukan | – |
| Presensi diri | – | ya (pilih cabang) | ya (pilih cabang) | ya (pilih cabang) | ya | ya | – |
| Koreksi presensi | penuh | penuh | – | – | – | – | – |
| Rekap presensi | lihat + export | lihat + export | – | – | – | – | – |
| Cuti (approve) | ya | ya | – | – | ajukan | ajukan | – |
| Lihat stok | lihat | – | – | penuh | pemakaian | pemakaian* | – |
| Pengajuan beli | approve ≥1jt | – | – | approve <1jt, ajukan | – | ajukan* | – |
| Transfer stok | approve ≥1jt | – | – | approve <1jt, ajukan | – | – | – |
| Arus kas | lihat | – | penuh + konfirmasi draft | – | – | – | – |
| Laba rugi | penuh | – | lihat | – | – | – | – |
| Audit 12 bulan | penuh | – | lihat | – | – | – | – |
| Penilaian karyawan | lihat | lihat | – | – | isi | – | – |
| SOP & resep | lihat | penuh | – | – | lihat | lihat | – |
| Log aktivitas | semua user | diri sendiri | diri sendiri | diri sendiri | diri sendiri | diri sendiri | diri sendiri |
| Company profile | – | – | – | – | – | – | penuh |

\* hanya kalau dicentang di checklist menu.

Wewenang ditegakkan di **Policy per model** + middleware `role:` + middleware `staff-menu:`. Blade hanya menyembunyikan elemen; tidak ada satu pun aturan akses yang hidup di Blade atau controller saja.

---

## 3. Ruang lingkup

### 3.1 In scope

Presensi geofence, cuti & saldo, stok per cabang, pengadaan berjenjang, transfer antar cabang, kas & laba rugi, audit 12 bulan, penilaian karyawan, SOP & resep, log aktivitas, CMS company profile + halaman publik, export Excel di semua tabel.

### 3.2 Out of scope

Payroll (gaji dihitung di luar sistem, sistem hanya menyediakan data kehadiran), POS/kasir per cup (pemasukan diinput manual oleh manager keuangan), face recognition (verifikasi = selfie tersimpan + geofence, direview manusia), mode offline, push notification/WhatsApp (hanya notifikasi in-app), multi-tenant.

### 3.3 Kondisi gagal (kalau ini terjadi, build dianggap salah)

- Absen bisa dipalsukan dari rumah → geofence longgar atau foto bisa diunggah dari galeri.
- Angka stok dan angka kas saling bertentangan → ada jalur edit langsung tanpa jejak.
- Manager bisa melihat laba rugi atau audit → wewenang bocor.
- Tabel baru ditambah tanpa export dan tanpa activity log.

---

## 4. Arsitektur & stack

- **Laravel 13, PHP 8.4, MySQL, Blade + Tailwind 4 (Vite), Pest 5.** Tanpa framework JS; interaktif pakai vanilla JS kecil per halaman supaya halaman absen < 200 KB di HP kelas bawah.
- **ApexCharts** (npm) untuk grafik arus kas & laba rugi.
- **`openspout/openspout`** untuk export xlsx streaming — satu kelas `ExcelExport` dipakai semua tabel.
- **`intervention/image`** untuk resize foto (selfie maks 800px, bukti maks 1600px, JPEG q75).
- **Activity log ditulis sendiri** (`activity_logs` + trait `LogsActivity`), bukan package.
- **Foto privat**: disk `local` (`storage/app/private`), disajikan lewat route bertanda tangan. Bukan `public/`.
- **Uang** `decimal(15,2)`, tampil `Rp 1.200.000`. Tidak ada float. Stok `decimal(12,3)`.
- **Zona waktu** `Asia/Jakarta`. Kamera & geolokasi **wajib HTTPS** di production.
- Struktur controller per dunia: `Admin/`, `Manager/`, `Staff/`, `Compro/`, `Public/`, `Files/`, `Exports/`.

---

## 5. Model data

### 5.1 Fondasi
- `branches` — name, address, latitude, longitude, radius_m (default 150), is_active.
- `users` — `branch_id` (FK nullable, wajib hanya staf/leader), `division` enum(operasional, keuangan, purchasing), `is_active`, `staff_menus` JSON, `is_leader`. Manager & admin selalu `branch_id = null`.
- `settings` — key, value, group. Awal: `cuti_quota_days` 12, `approval_threshold` 1000000, `attendance_radius_default` 150, `photo_retention_months` 2, `late_tolerance_minutes` 5, `early_tolerance_minutes` 5, `auto_checkout_grace_minutes` 30, `attendance_checkin_open_minutes` 30 (jendela buka check-in H−30), `sick_without_letter_cuts_balance` true, `evaluation_criteria` JSON.
- `activity_logs` — user_id, action, subject morph, description, old_values JSON, new_values JSON, ip, created_at.
- `attachments` — morph attachable, path, kind enum(selfie, nota, foto_barang, bukti_transfer, surat_dokter), uploaded_by.
- `notifications` — pakai ulang `login_notifications` + kolom `type`, `payload`.

### 5.2 Master
- `items` — name, unit enum(kg, gram, liter, ml, pcs, dus, pack), package_qty, package_price, unit_price (turunan = package_price / package_qty, disimpan karena dipakai nilai transfer & HPP), min_stock (global), is_active.

### 5.3 Stok
- `branch_item_stocks` — branch_id, item_id, min_stock nullable, unique(branch, item). **Tanpa kolom qty**: stok = `SUM(stock_movements.qty)`.
- `stock_movements` — branch_id, item_id, type enum(penerimaan, pemakaian, transfer_keluar, transfer_masuk, penyesuaian), qty signed, unit_cost, ref morph, user_id, note.
- `stock_usages` + `stock_usage_items` — header pemakaian harian per cabang, tanpa approval, langsung memotong stok; qty > stok ditolak.

### 5.4 Pengadaan & transfer
- `purchase_requests` (code `PR-202612-001`, status menunggu/disetujui_sebagian/disetujui/ditolak/diterima/dibatalkan, total_requested, total_approved, needed_at, received_at) + `purchase_request_items` (qty_requested, qty_approved, qty_received, unit_price) + `purchase_decisions` (actor, action, amount_approved, reason).
- `stock_transfers` + `stock_transfer_items` — status menunggu/disetujui/ditolak/diterima, total_value.

### 5.5 Shift & presensi
- `shifts` — name, start_time, end_time, crosses_midnight. Default: Pagi 07:00–16:00, Siang 11:00–20:00, Malam 20:00–00:00.
- `shift_schedules` — user_id, shift_id, branch_id nullable (null untuk manager), work_date, created_by, unique(user_id, work_date).
- `shift_swap_requests` — requester_schedule_id, target_schedule_id, status, note, decided_by.
- `attendances` — user_id, branch_id, shift_schedule_id nullable, work_date, check_in_at/lat/lng/distance_m/photo_path/reason, check_out_at/distance_m/photo_path/reason, status enum(hadir, terlambat, pulang_cepat, alpha, izin, cuti, sakit), is_auto_checkout, late_minutes, early_minutes, unique(user_id, work_date).

### 5.6 Cuti
- `leave_requests` — type enum(cuti, izin, sakit), start_date, end_date, days_count, reason, status, decided_by, is_beyond_balance.
- `leave_balances` — user_id, year, quota_days, used_days, unique(user_id, year).

### 5.7 Lain-lain
- `employee_evaluations` — evaluator_id, subject_id, period, scores JSON, total_score, note, unique(evaluator, subject, period).
- `cash_accounts` (name, type, opening_balance, opening_date), `expense_categories` (code, name, **is_system** — kategori `1.2 Beli Barang` dilindungi dari hapus/ubah kode), `cash_transactions` (date, type masuk/keluar, cash_account_id, expense_category_id, amount, status draft/final, source morph, created_by, confirmed_by, confirmed_at).
- `sop_documents` — title, category enum(sop, resep), body nullable, pdf_path nullable, is_active.
- `compro_pages`, `compro_galleries`, `compro_settings`.

---

## 6. Requirement fungsional

Setiap butir punya kriteria uji yang bisa ditulis sebagai test Pest.

### 6.1 Autentikasi & navigasi — FR-01
1. Semua role bisa login dan mendarat di dashboard-nya sendiri: `/admin/dashboard`, `/manager/dashboard`, `/staff/dashboard`, `/compro/dashboard`. Root `/` mengarahkan sesuai role.
2. Role tidak bisa membuka dashboard role lain (403).
3. Akun `is_active = false` ditolak login dengan pesan "Akun Anda tidak aktif."
4. Sidebar dirender dari `config/menu.php`, disaring role + checklist menu staf. Item yang route-nya belum ada tidak dirender.

**Uji:** login 4 role → redirect benar; staf ke `/admin/dashboard` → 403; staf dengan hanya `pemakaian_stok` tidak melihat "Tukar Shift".

### 6.2 Master cabang — FR-02
1. Admin CRUD cabang: nama unik, alamat, latitude, longitude, radius_m 50–1000 (default 150), aktif.
2. Hapus cabang ditolak kalau masih ada karyawan atau riwayat stok di dalamnya — bukan cascade yang menghapus data.
3. Jarak haversine dihitung server dari koordinat cabang, dipakai presensi.
4. Tabel bisa diexport xlsx.

### 6.3 Master pengguna — FR-03
1. Admin membuat/mengedit akun **manager** (divisi wajib, `branch_id` null). Admin **tidak bisa** membuat staf.
2. Manager ops membuat/mengedit akun **staf**: cabang wajib, checklist menu, flag leader. Manager lain tidak bisa.
3. Tidak ada role yang bisa membuat `admin` atau `admin_compro` lewat UI (dibuat lewat seeder/CLI).
4. Email unik, tapi edit tanpa mengubah email tidak ditolak.
5. Nilai `staff_menus` di luar enum ditolak validasi, tidak tersimpan.

### 6.4 Master barang — FR-04
1. Admin CRUD barang: nama, satuan (enum), `package_qty` > 0, `package_price` ≥ 0, `min_stock`.
2. `unit_price` dihitung otomatis saat simpan (`package_price / package_qty`) dan dihitung ulang saat harga kemasan diedit.
3. Manager purchasing hanya bisa melihat.

### 6.5 Shift & jadwal — FR-05
1. Manager ops CRUD shift: nama, jam mulai, jam selesai, `crosses_midnight` untuk shift yang lewat tengah malam.
2. Manager ops menyusun jadwal staf per tanggal & cabang; satu staf satu jadwal per tanggal (unique).
3. Admin meng-assign jadwal manager (semua divisi); `branch_id` null pada jadwal manager.
4. Tukar shift: hanya antar role sama dan cabang sama (manager: divisi sama), kedua jadwal di masa depan, tanggal tujuan belum punya jadwal. Approve manager ops → `user_id` di dua baris jadwal ditukar. Approve/pengajuan memunculkan notifikasi in-app.

**Uji:** staf cabang A mengajukan tukar dengan staf cabang B → ditolak; tukar disetujui → jadwal benar-benar bertukar.

### 6.6 Presensi — FR-06
1. Cakupan absen: **hanya manager dan staf**. Admin & admin compro tidak punya menu presensi.
2. Check-in: buka halaman dari HP, ambil selfie langsung dari kamera (`capture`), browser kirim lat/lng, server hitung jarak ke cabang. Di luar radius → ditolak dengan menyebut jarak aktual.
3. Manager memilih cabang saat check-in (tidak terplot cabang); cabang terpilih + radiusnya yang dipakai.
4. **Jendela waktu** dihitung per shift, zona `Asia/Jakarta`:
   - Tombol check-in terbuka mulai **H−30 menit** sebelum `start_time` shift.
   - Lewat `start_time + late_tolerance_minutes` (default 5) → status `terlambat`, **wajib** alasan min 10 karakter.
   - Datang lebih awal dari `start_time − early_tolerance_minutes` (default 5) → **wajib** alasan min 10 karakter.
5. Check-out memakai prosedur sama dengan check-in (radius + selfie), dan normalnya dilakukan **dari `end_time` sampai `end_time + auto_checkout_grace_minutes` (default 30 menit)**. Check-out di luar jendela itu (lebih awal / lebih lambat) tetap bisa, tapi wajib alasan.
6. Job `AutoCheckoutAttendance`: lewat `end_time + auto_checkout_grace_minutes` (memperhitungkan `crosses_midnight`), set `check_out_at = end_time` shift, `is_auto_checkout = true`, status mengikuti kehadiran saat itu, catatan `"autocheckout by system"`.
7. Job `MarkAbsentAttendance` 23:55: yang punya jadwal tapi tidak ada baris presensi → status `alpha` + memotong saldo cuti 1 hari.
8. Koreksi presensi: manager ops & admin boleh mengubah/membatalkan baris presensi dengan alasan wajib, tercatat di activity log. Membatalkan `alpha` mengembalikan 1 hari saldo cuti.
9. Rekap presensi (admin & manager ops): filter tanggal/cabang/status, detail selfie via signed URL, export xlsx.

**Uji:** check-in di luar radius → 422 + jarak; check-in tanpa selfie → validasi gagal; check-in 10 menit telat tanpa alasan → validasi gagal; job alpha memotong saldo; auto-checkout mengisi jam pulang shift.

### 6.7 Cuti & izin — FR-07
1. Staf & manager mengajukan cuti/izin/sakit: tanggal mulai–selesai (atau satu hari), alasan.
   - Lampiran surat dokter disimpan sebagai record `attachments` (`kind = surat_dokter`) yang terhubung ke `leave_requests` lewat morph `attachable`. Opsional untuk `sakit`, tidak dipakai untuk `cuti`/`izin`.
2. `days_count` = hari **kalender** (`end - start + 1`), karena Takana buka tiap hari.
3. Saldo tahunan per karyawan: `quota_days` default dari `settings.cuti_quota_days` (12), admin boleh mengubah per karyawan; `used_days` bertambah dari cuti/izin disetujui dan dari alpha.
4. Aturan potong saldo (`leave_balances.used_days`):
   - `cuti` dan `izin` **disetujui** → menambah `used_days` (1 hari penuh per hari kalender).
   - `sakit` **dengan** surat dokter terlampir → **tidak** memotong saldo.
   - `sakit` **tanpa** surat dokter → mengikuti kebijakan cabang (`settings.sick_without_letter_cuts_balance`, default `true`). Kalau memotong, catatan keputusan wajib menuliskan alasannya secara eksplisit.
   - `alpha` dari `MarkAbsentAttendance` (23:55) → menambah `used_days` 1 hari; koreksi pembatalan alpha mengembalikan 1 hari.
5. Saldo habis tetap boleh mengajukan → ditandai `is_beyond_balance` (dipotong di luar sistem).
6. Approve satu level: manager ops **atau** admin, siapa pun yang lebih dulu. Disetujui → presensi tanggal tsb ditandai cuti/izin/sakit sehingga tidak dihitung alpha.
7. Rekap presensi + cuti gabungan, export xlsx.

### 6.8 Stok & pemakaian — FR-08
1. Stok cabang = `SUM(stock_movements.qty)` per cabang+barang. Tidak ada kolom qty yang bisa bertentangan.
2. Staf (kalau dicentang) mencatat pemakaian harian: header per cabang+tanggal, item + qty. Langsung memotong stok, tanpa approval.
3. Qty pemakaian > stok cabang saat itu → ditolak dengan pesan, bukan stok minus.
4. Koreksi stok fisik dilakukan manager purchasing lewat `stock_movements` tipe `penyesuaian` + alasan — bukan dengan mengedit pemakaian lama.
5. Dashboard stok menipis: barang dengan stok < `items.min_stock`, per cabang, dilihat admin & purchasing.

### 6.9 Pengadaan — FR-09
Tiga tahap yang terpisah tegas: **pengajuan → keputusan → penerimaan**.

1. **Tahap pengajuan** (staf yang dicentang, atau manager purchasing): cabang, item, `qty_requested`, harga satuan, `needed_at`. Kode otomatis `PR-YYYYMM-NNN`, status `menunggu`. Tahap ini **tidak** mewajibkan foto/nota.
2. **Tahap keputusan** (`purchase_decisions`, immutable — satu baris per keputusan, tidak bisa ditimpa):
   - `total_requested >= approval_threshold` (default Rp 1.000.000) → **hanya `admin`**; role lain 403.
   - `total_requested < approval_threshold` → **hanya `manager` divisi `purchasing`**; role lain 403.
   - `qty_approved < qty_requested` (`disetujui_sebagian`) atau `ditolak` → **wajib** isi `reason`.
   - Status mengikuti hasil: semua item penuh → `disetujui`, sebagian → `disetujui_sebagian`, nol → `ditolak`.
3. **Tahap penerimaan** (oleh `purchasing`): input `qty_received` per item (boleh < `qty_approved`), `received_at`, dan **wajib minimal 1 bukti**: foto barang (`kind = foto_barang`) dan/atau nota (`kind = nota`).
   - Stok masuk **hanya di tahap ini**: `stock_movements.penerimaan` sebesar `qty_received × unit_price`.
   - Draft `cash_transactions` (keluar, kategori sistem `1.2 Beli Barang`, akun kas dipilih purchasing, amount = total diterima) **dibuat di tahap ini juga**.
   - Selisih `qty_approved − qty_received` tercatat di activity log.
4. Bukti **tidak** menjadi syarat di tahap keputusan; ia syarat di tahap penerimaan. Keputusan boleh disetujui sebelum barang datang.

### 6.10 Transfer stok — FR-10
1. Manager purchasing mengajukan transfer antar cabang: asal, tujuan, item, qty, nilai = `qty × unit_price`.
2. Nilai ≥ Rp 1.000.000 → admin; < Rp 1.000.000 → manager purchasing.
3. Disetujui ≠ stok pindah. Dua baris `stock_movements` (`transfer_keluar` di asal, `transfer_masuk` di tujuan) dibuat saat cabang tujuan menandai **diterima**.
4. Transfer **tidak menyentuh kas** — perpindahan barang internal, bukan pengeluaran.

**Uji:** transfer disetujui tapi belum diterima → stok asal & tujuan tidak berubah; setelah diterima → dua pergerakan tercatat; tidak ada baris kas baru.

### 6.11 Kas, laba rugi, audit — FR-11
1. Admin mengelola akun kas (`BCA`, `BRI`, `Cash`) dengan `opening_balance` + `opening_date`. Saldo berjalan = opening + masuk − keluar sampai tanggal, **hanya transaksi `final`**.
2. Manager keuangan CRUD kategori pengeluaran berkode (`1.1 Gaji Karyawan`, `1.2 Beli Barang`, dst), kode unik.
3. Seeder **wajib** membuat kategori pengeluaran sistem `1.2 Beli Barang` dengan `is_system = true`. Kategori sistem tidak bisa dihapus, tidak bisa dinonaktifkan, dan tidak bisa diganti kodenya — supaya draft dari penerimaan barang selalu punya referensi valid.
3. Manager keuangan CRUD transaksi kas: tanggal, jenis masuk/keluar, akun, kategori (wajib untuk keluar, harus kosong untuk masuk), nominal, catatan. Setiap perubahan ter-log.
4. Transaksi `status = draft` (dari penerimaan barang) **dikecualikan** dari saldo berjalan, arus kas final, laba rugi, dan audit 12 bulan sampai `manager` divisi `keuangan` mengonfirmasi menjadi `final` (mengisi `confirmed_by` + `confirmed_at`). Satu filter yang sama dipakai keempat laporan, bukan empat query berbeda.
5. Arus kas harian: masuk, keluar, saldo berjalan per akun. Export xlsx.
6. Laba rugi harian/bulanan = pemasukan − pengeluaran per kategori. **Hanya admin** yang boleh membuka detail penuh; manager keuangan view only.
7. Audit 12 bulan = akumulasi arus kas + laba rugi satu periode penuh, **admin penuh**, manager keuangan view only. Export xlsx.
8. Laba rugi & arus kas **tidak disimpan sebagai tabel** — dihitung dari `cash_transactions` (`index(date, type)`).

**Uji:** draft tidak masuk total laba rugi; manager keuangan membuka `/admin/reports/profit-loss` → 403; konfirmasi draft → status final, angka berubah.

### 6.12 Penilaian karyawan — FR-12
1. Leader mengisi penilaian staf cabangnya per periode (`2026-12`), skor 1–5 per kriteria dari `settings.evaluation_criteria` (default 5 aspek), plus catatan. Tidak bisa menilai diri sendiri atau manager.
2. `total_score` = rata-rata skor. Unique per evaluator+subject+periode.
3. Hasil hanya terlihat admin & manager ops. Yang dinilai **tidak** bisa melihat skornya.

### 6.13 SOP & resep — FR-13
1. Manager ops membuat/mengedit dokumen: judul, kategori (sop/resep), isi teks **atau** PDF (minimal salah satu), aktif.
2. Lihat: admin, manager ops, dan staf. Manager keuangan & purchasing tidak punya menu ini.
3. Hapus = non-aktifkan (soft delete), bukan hilang dari riwayat.

### 6.14 Log aktivitas — FR-14
1. Setiap create/update/delete pada tabel master & transaksi menulis satu baris `activity_logs` dengan `old_values`/`new_values` (hanya kolom yang berubah), pelaku, dan IP.
2. Admin melihat semua user; role lain hanya barisnya sendiri.
3. Filter tanggal/user/model + export xlsx.

### 6.15 Company profile — FR-15
1. Admin compro mengelola halaman (`compro_pages`: slug, judul, hero, body, SEO, publish, urutan), galeri, dan identitas perusahaan (nama, tagline, alamat, telepon, jam buka, sosial media, link maps).
2. Halaman publik: `/`, `/menu`, `/tentang`, `/galeri`, `/kontak` — semua dari tabel di atas, hanya yang `is_published`.
3. Admin compro hanya bisa masuk area `/compro/*` + profil sendiri; admin operasional tidak bisa masuk `/compro/*`.
4. Body HTML disanitasi saat simpan (subset tag aman).

### 6.16 Lintas modul (wajib di semua tabel) — FR-16
1. Setiap tabel yang tampil di UI punya tombol **export xlsx** lewat satu route generik `exports.download` + registry `config/exports.php`.
2. Setiap upload berkas: privat, disajikan lewat URL bertanda tangan, validasi `mimes:jpg,jpeg,png,webp|max:8192`, ditolak rapi kalau bukan gambar.
3. Job `PurgeExpiredAttachments` harian 02:00 menghapus berkas & baris lebih tua dari `photo_retention_months` (2).
4. Semua teks UI dan pesan validasi Bahasa Indonesia.

---

## 7. Non-fungsional

- **HP dulu.** Halaman absen & cuti dipakai dari HP Android kelas bawah: tanpa framework JS, target < 200 KB JS, tombol besar, form satu kolom.
- **HTTPS wajib** di production untuk kamera & geolokasi. Dev pakai `http://localhost`.
- **Skala kecil**: 4 cabang, ~10–15 karyawan per cabang. Tidak perlu optimasi query agresif; cukup index pada `(date, type)`, `(subject_type, subject_id)`, `(branch_id, item_id)`.
- **Data dev boleh dihapus** — `migrate:fresh --seed` kapan saja, tidak ada data produksi.
- **Konsistensi angka > kecepatan**: tidak ada tabel rekap yang menduplikasi angka transaksi.
- **Setiap fase berakhir dengan test Pest hijau + satu commit.**

---

## 8. Urutan implementasi

Aturannya: **fondasi sekali, lalu modul satu per satu secara end-to-end** (migrasi → model → policy → controller → Blade → test → commit). Modul yang selesai langsung bisa dipakai; modul berikutnya makin cepat karena fondasi tidak diulang. Pendekatan "port semua UI dulu" dan "selesaikan per role" sudah ditolak karena akan mengerjakan hal yang sama 2–3 kali dan membuat aturan wewenang diputuskan berulang.

### 8.1 Status saat ini

| Hal | Status |
|---|---|
| Login, profil, avatar, ubah password, logout | selesai |
| Dashboard admin, manager, staf, compro | selesai |
| Skema DB baru (cabang, `users` ber-role, activity log, settings, attachments) | selesai (`migrate:fresh --seed`) |
| Design doc + PRD + plan P0–P1 | selesai |
| **P0 — Fondasi** | selesai — 4 role login ke dashboard masing-masing, helper `setting()`, trait log aktivitas, export generik, sidebar dari `config/menu.php` |
| **P1 — Master data** | selesai — CRUD cabang + pengguna + barang, wewenang per role, log aktivitas ber‑diff, export XLSX tiga subject, guard hapus |
| **P2 — Shift & jadwal** | **selesai** — CRUD shift, jadwal staf, assign manager, tukar shift + approval, notifikasi in-app, export XLSX |
| **P3 — Presensi** | **selesai** — check-in/out selfie + geofence, toleransi waktu, auto-checkout, alpha, koreksi, rekap & export XLSX |
| **P4 — Cuti & izin** | **selesai** — pengajuan cuti/izin/sakit + surat dokter privat, saldo tahunan dengan kuota dari settings, approval manager ops/admin + `is_beyond_balance`, alpha & koreksi menyinkronkan saldo sekali, rekap gabungan presensi+cuti & export XLSX |
| **P5 — Stok & pengadaan** | **selesai** — ledger stok dari `SUM(stock_movements.qty)`, pemakaian staf tanpa approval, penyesuaian wajib alasan, pengajuan `PR-YYYYMM-NNN` + keputusan berjenjang immutable, penerimaan berbukti + draft kas `1.2`, transfer antar cabang (movement saat diterima), rekap & export XLSX |
| **P6 — Kas & laporan** | **selesai** — akun kas + saldo awal (admin), kategori pengeluaran berkode (manager keuangan, kategori sistem dilindungi), transaksi manual selalu final tanpa `source`, konfirmasi draft penerimaan sekali + immutable, `CashBalance` tanpa kolom cache, arus kas harian dengan saldo berjalan, laba rugi harian/bulanan + grafik ApexCharts dinamis, lima export kas, menu kas + ringkasan dashboard admin |
| **P7 — Audit** | **selesai** — `AuditQuery` (jendela 12 bulan penuh, `monthly`/`byCategory`/`byAccount`/`drafts`/`consistency`), halaman audit khusus admin + manager keuangan (view only) dengan grafik bulanan dan tabel kategori/saldo per akun, verifikasi konsistensi terhadap arus kas & laba rugi, dua export XLSX (`audit_monthly`, `audit_categories`) khusus admin, menu sidebar |
| **P8 — Penilaian karyawan** | **selesai** — tabel `employee_evaluations` (satu baris per evaluator+subject+periode, skor per kriteria di JSON, `total_score` rata-rata 2 desimal), `EvaluationQuery` sebagai satu-satunya pembaca kriteria & periode, `EmployeeEvaluationPolicy` (leader cabang mengisi, admin & manager ops melihat, yang dinilai selalu ditolak), halaman leader (daftar/isi/detail/perbaiki), rekap admin & manager operasional dengan filter periode/cabang/nama, export XLSX `evaluations` berkolom kriteria dinamis, menu sidebar untuk leader & rekap |
| **P9 — SOP & resep** | **selesai** — tabel `sop_documents` (`title`, `category` enum `sop`/`resep`, `body`, `pdf_path`, `uploaded_by`, `is_active`), `SopQuery` untuk filter layar + kolom export, `SopDocumentPolicy` + `SopDocumentRequest` (minimal salah satu isi teks/PDF), halaman baca untuk admin/manager ops/semua staf, halaman kelola khusus manager operasional (tambah, ubah, ganti PDF, nonaktifkan), unduh PDF lewat route terautentikasi, export XLSX `sop`, menu sidebar |
| **P10 — Log aktivitas** | **selesai** — halaman daftar + detail diff (kolom lama→baru), cakupan admin semua pengguna / role lain diri sendiri, filter tanggal-pengguna-model, export XLSX khusus admin, menu sidebar, trait log ditutup untuk pemakaian stok/tukar shift/keputusan pembelian |
| Porting UI ke desain `takana-demo-ui` | **selesai (U0–U13)** — komponen `x-ui.*` (btn/badge/card/table/empty/pagination/modal/form-input/select) + token `coffee`/`brand` dipakai di semua halaman: auth, dashboard 4 role, master data, presensi, cuti, stok, pengadaan, transfer, penerimaan, kas & laporan, audit, penilaian, jadwal/shift/tukar shift, SOP, log aktivitas, profil. Navigasi, filter, kartu metrik, dan tabel mengikuti demo; flow/route/controller/policy tidak berubah. Paritas visual diarsipkan di `docs/audit/parity/` (31 halaman × 1280 & 390 px; `overflow.json` mencatat 0 halaman meluber; U13 menyusulkan master pengguna/cabang/barang) |

### 8.2 Fase

**P0 — Fondasi** (plan siap: `docs/superpowers/plans/2026-12-19-p0-fondasi-master-data.md`, 13 task)
Dependency + timezone → enum domain + middleware `role` banyak nilai → tabel & model cabang + haversine → refactor `users` (branch_id, division, is_active, staff_menus) → login & dashboard semua role → settings + helper `setting()` → activity log + trait → attachment privat + resize + retensi 2 bulan → `ExcelExport` + route export generik → layout per role + sidebar dari `config/menu.php`.
*Selesai kalau:* 4 role bisa login ke dashboard masing-masing dan fondasi punya test hijau.

**P1 — Master data**
CRUD cabang (+policy +export) → CRUD pengguna (admin→manager, manager ops→staf + checklist menu) → CRUD barang (harga kemasan → harga satuan).
*Selesai kalau:* admin bisa mengelola cabang & manager & barang, manager ops bisa mengelola staf, semua perubahan ter-log, semua tabel bisa diexport.

**P2 — Shift & jadwal**
CRUD shift (jam per shift) → penjadwalan staf per cabang → assign manager oleh admin → pengajuan & approval tukar shift 1 role 1 cabang → notifikasi in-app.

**P3 — Presensi**
Halaman absen HP (kamera `capture` + geolokasi) → check-in/out radius + selfie → alasan telat/datang duluan → job `AutoCheckoutAttendance` → job `MarkAbsentAttendance` (alpha potong saldo) → koreksi presensi oleh admin/manager ops → rekap + export.
*Ini modul paling berisiko*: butuh HTTPS di production dan selfie tidak boleh dari galeri.

**P4 — Cuti & izin** *(selesai)*
Pengajuan (cuti/izin/sakit + surat dokter) → saldo tahunan (kuota diatur admin) → approve manager ops atau admin → alpha & cuti memotong saldo, sakit bersurat tidak → `is_beyond_balance` → rekap gabungan presensi+cuti.
Aturan tetap: surat dokter hanya sah untuk sakit, disimpan privat, dan dibaca lewat signed URL; pemotongan saldo 1 hari per tanggal ditandai di `attendances.balance_days` sehingga job alpha dan koreksi presensi idempotent; keputusan kedua ditolak; tanggal yang sudah berisi presensi manual tidak dapat disetujui; pengajuan di luar kuota tetap disetujui dengan tanda over balance.

**P5 — Stok & pengadaan** *(selesai)*
Ledger stok per cabang → pemakaian harian staf (tolak qty > stok) → pengajuan beli + approval sebagian + alasan wajib + bukti → penerimaan dengan qty aktual + foto + draft kas → transfer antar cabang (movements saat diterima, tidak menyentuh kas) → dashboard stok menipis.
Aturan tetap: stok hanya dihitung dari `SUM(stock_movements.qty)` (tanpa kolom cache); approve transfer tidak memindahkan stok; keputusan pembelian immutable dan yang kedua ditolak; wewenang keputusan mengikuti `total_requested` terhadap `approval_threshold` (≥ threshold hanya admin, di bawahnya manager purchasing); bukti wajib saat penerimaan menurut PRD §6.9, bukan saat approval; satu draft kas `1.2 Beli Barang` per penerimaan (dikonfirmasi manager keuangan di P6, sekali dan immutable).

**P6 — Kas & laporan** *(selesai)*
Akun kas + saldo awal → kategori pengeluaran berkode → transaksi masuk/keluar → konfirmasi draft dari penerimaan → arus kas harian + saldo berjalan → laba rugi harian/bulanan + grafik ApexCharts.
Aturan tetap: satu filter `status = final` dipakai arus kas, laba rugi, dan (nanti) audit; transaksi manual selalu `final` tanpa `source`; kategori sistem (`is_system`) tidak bisa diganti kode, dinonaktifkan, atau dihapus; konfirmasi draft hanya sekali, dicatat `confirmed_by`/`confirmed_at`, dan setelah final baris immutable; kas tidak per cabang (tidak ada `branch_id` di `cash_transactions`); saldo selalu `opening_balance` + masuk final − keluar final tanpa tabel rekap.

**P7 — Audit** *(selesai)*
Akumulasi 12 bulan (arus kas + laba rugi) → tampilan audit khusus admin → export.
Aturan tetap: audit memakai filter `status = final` yang sama dengan arus kas & laba rugi, 12 baris bulanan selalu lengkap termasuk bulan kosong, saldo lewat `CashBalance`, draft ditampilkan terpisah dan tidak pernah masuk angka, halaman boleh dilihat manager keuangan tetapi export hanya admin.

**P8 — Penilaian karyawan** *(selesai)*
Form leader (kriteria dari settings) → rekap admin & manager ops → yang dinilai tidak bisa melihat skor.
Aturan tetap: kriteria dibaca dari `settings.evaluation_criteria` tanpa disalin ke tabel, satu baris per evaluator+subject+periode, leader hanya menilai staf aktif di cabangnya (bukan dirinya, bukan manager), `total_score` = rata-rata skor, hasil hanya untuk admin & manager operasional, yang dinilai tidak bisa melihat skornya.

**P9 — SOP & resep** *(selesai)*
Upload PDF / isi teks → view per role (admin, manager ops, staf).
Aturan tetap: kelola hanya manager operasional, admin & semua staf hanya melihat, PDF disimpan sebagai `pdf_path` di disk privat dengan unduh lewat route terautentikasi, minimal salah satu dari isi teks/PDF, hapus = nonaktifkan tanpa menghapus file, export hanya admin & manager ops.

**P10 — Log aktivitas** *(selesai)*
Halaman log: admin semua user, role lain dirinya sendiri, diff lama→baru, filter + export.
Aturan tetap: halaman baca saja tanpa route kelola, cakupan baris dari scope `ActivityLog::query()->visibleTo()` (bukan dari parameter request), staf hanya melihat log sendiri dan hanya bila checklist `log_aktivitas` dicentang, admin compro tidak diberi akses, export khusus admin, tabel tanpa indeks filter ditambah indeks `user_id`+`created_at`.

**P11 — Company profile** *(berikutnya)*
CMS compro (halaman, galeri, identitas, SEO) → halaman publik `/`, `/menu`, `/tentang`, `/galeri`, `/kontak` → sanitasi HTML → pemisahan akses `/compro/*`.

**P12 — Hardening**
Retensi foto diverifikasi jalan → uji responsif semua halaman di HP → seeder data demo lengkap (4 cabang koordinat nyata, ±12 staf per cabang, jadwal, presensi, stok, kas) → uji end-to-end per role → dokumentasi deploy (VPS + SSL).

### UI Porting (lanjutan)

**Status saat ini**  
- `resources/views/layouts/app.blade.php` berisi header + sidebar (hanya menu Dashboard).  
- `resources/views/auth/login.blade.php` (login) sudah dipindahkan.  
- `resources/views/dashboards/admin.blade.php` menampilkan teks “Dashboard Admin”.  
- Komponen UI (dark/light toggle, notifikasi‑toggle, user‑profile dropdown + halaman edit) tersedia di `resources/views/components/ui/`.  
- Asset (CSS, JS, gambar, font) sudah dipindahkan ke `resources/css`, `resources/js`, dan `public/images`.  
- **Belum dipindahkan**: seluruh halaman dalam `src/pages/` (attendance, cuti, purchase‑requests, reports, dll.), partial `src/partials/main/*` (attendance panel, master‑data tables, inventory, dll.), sidebar lengkap (manager‑nav‑group, staff‑nav‑group, widget), serta route & controller yang mendukung halaman tersebut.  

**Rencana pengerjaan** *(dari P0 → selesai)*  
1. **Sidebar lengkap** – salin `src/partials/layout/app‑layout/sidebar/manager‑nav‑group.html` & `staff‑nav‑group.html` ke `resources/views/partials/layout/app‑layout/sidebar/manager-nav-group.blade.php` & `staff-nav-group.blade.php`. Ganti link statis dengan Laravel route helpers (`{{ route('manager.attendance') }}`) dan tambahkan pengecekan role (`@can('manager')`).  
2. **Rute & controller** – definisikan semua route UI di `routes/web.php` dengan middleware `auth` + `role:{admin,manager,staff}`; buat controller stub (`DashboardController`, `AttendanceController`, `LeaveController`, `PurchaseController`, `ReportController`).  
3. **Konversi halaman** – untuk tiap file HTML di `src/pages/(admin‑layout)/main/…` buat Blade view di `resources/views/pages/{role}/{name}.blade.php`, gunakan `@extends('layouts.app')` dan `@section('content')`. Sisipkan partial yang relevan (`@include('partials.main.attendance.self-attendance-panel')`).  
4. **Partial utama** – pindahkan seluruh folder `src/partials/main/*` ke `resources/views/partials/main/*`. Ubah semua `{{ }}` di HTML menjadi Blade safe syntax (`@{{ }}` atau variabel Laravel).  
5. **Komponen JavaScript** – migrasikan `src/js/components/**` ke `resources/js/components/**` dan import di `resources/js/app.js`. Hapus semua penggunaan `localStorage` untuk UI; gunakan Alpine store bila diperlukan.  
6. **Chart & ApexCharts** – pastikan paket `apexcharts` ter‑install (`npm i apexcharts`). Import di komponen chart dan pastikan elemen target (`<div id="chart‑attendance"></div>`) ada di Blade.  
7. **Form & CSRF** – tambahkan `@csrf` pada tiap `<form method="POST">` dan ubah `action` menjadi route Laravel (`{{ route('cuti.store') }}`).  
8. **Lokalisasi** – konversi `src/locales/id/common.json` ke `resources/lang/id/common.php` (array). Gunakan helper `__('common.key')` di Blade.  
9. **Uji visual** – jalankan `npm run dev`, buka masing‑masing halaman dan bandingkan dengan screenshot demo UI (`takana-demo-ui/build/*.html`). Perbaiki perbedaan kelas Tailwind, layout grid/flex, atau asset path.  
10. **Pembersihan & build** – hapus folder `src` demo yang tidak dipakai, jalankan `npm run build` untuk produksi, commit semua perubahan.  

### 8.3 Ketergantungan

```
P0 ──┬── P1 ──┬── P2 ── P3 ── P4
     │        ├── P5 ── P6 ── P7
     │        ├── P8
     │        ├── P9
     │        └── P10
     └── P11 (tidak bergantung P1–P10)
P12 setelah semua
```
P11 bisa dikerjakan paralel kapan saja setelah P0. P2–P4 satu jalur (jadwal → absen → cuti, karena cuti menandai baris presensi). P5–P7 satu jalur (stok → kas draft → audit).

### 8.4 Mulai dari mana

1. P0 Task 1–13 sesuai plan yang sudah ada.
2. Setelah P0 hijau, tulis plan P2 (shift & jadwal) dengan format sama, lalu kerjakan.
3. Lanjut per fase; tiap fase: plan singkat → task berurutan dengan test dulu → commit per task.

---

## 9. Asumsi & risiko

| Risiko | Dampak | Mitigasi |
|---|---|---|
| HTTPS belum ada saat uji presensi | kamera & GPS diblokir browser | uji di `localhost`, deploy dengan SSL sebelum dipakai cabang |
| Koordinat 4 cabang belum akurat | absen sah ditolak / palsu diterima | admin mengisi lat/lng saat seed; uji radius 150 m di lokasi nyata sebelum rilis |
| HP karyawan lemah / sinyal cabang jelek | absen gagal, karyawan bolos absen | halaman < 200 KB, form simpel, foto di-resize, retry upload |
| Migrasi `migrate:fresh` | data dev hilang | aman: DB dev hanya hasil seeder, disetujui |
| Stok fisik ≠ catatan | angka stok tidak dipercaya | hanya jalur `penyesuaian` + alasan, semua ter-log |
| Ambang Rp 1 jt membingungkan untuk pembelian campuran | salah approve | keputusan berbasis `total_requested`, riwayat keputusan tidak bisa ditimpa |

---

## 10. Definisi selesai (level produk)

Sistem dinyatakan selesai kalau, untuk satu bulan operasional penuh:

1. Semua karyawan tercatat hadir/alpha/cuti tanpa input manual di luar sistem.
2. Stok tiap cabang bisa ditelusuri dari pengajuan → penerimaan → pemakaian → transfer.
3. Setiap rupiah keluar punya kategori, pelaku, dan bukti; laba rugi bulanan keluar dari satu query.
4. Owner bisa mengaudit 12 bulan ke belakang dan mengeksport semuanya ke Excel.
5. Tidak ada satu pun perubahan data tanpa jejak di activity log.
6. Website company profile bisa diperbarui tanpa developer.
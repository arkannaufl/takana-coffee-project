<h1 align="center">Takana Coffee Operational System</h1>

**Takana Coffee** adalah sistem manajemen operasional berbasis web untuk jaringan kedai kopi dengan empat cabang. Sistem ini menangani presensi, cuti, pengadaan, manajemen kas, audit, serta profil perusahaan.

---

## Fitur yang sudah jalan (P0–P5)

- **Fondasi** – auth 4 role (admin, manager, staf, admin compro), middleware `role` multi-nilai, helper `setting()`, tema gelap/terang, notifikasi in-app, activity log ber-diff, `ExcelExport` + route export generik, sidebar dari `config/menu.php`.
- **Master cabang** – CRUD cabang (nama, alamat, koordinat, radius geofence, aktif). Cabang yang masih punya karyawan aktif tidak bisa dihapus.
- **Master pengguna** – admin membuat manager (keuangan/operasional/purchasing); manager operasional membuat staf di cabangnya + checklist menu staf. Semua akun tidak bisa menghapus dirinya sendiri.
- **Master barang** – CRUD barang dengan harga kemasan → harga satuan otomatis (`package_price / package_qty`), stok minimum.
- **Wewenang per role** – tombol Tambah/Ubah/Hapus/Export hanya tampil bila policy mengizinkan; manager operasional hanya melihat, mengubah, dan mengekspor akun staf.
- **Presensi (P3)** – check-in/out selfie kamera, geofence server, toleransi telat/datang awal, auto-checkout, alpha, koreksi beralasan, rekap dan export XLSX. Production membutuhkan HTTPS untuk kamera dan geolocation.
- **Cuti & izin (P4)**:
  - Pengajuan cuti/izin/sakit dengan rentang tanggal (hari kalender), alasan wajib, dan surat dokter opsional khusus sakit.
  - Surat dokter disimpan di disk privat dan hanya dibuka lewat signed URL; file non-gambar atau surat pada cuti/izin ditolak.
  - Saldo tahunan per pengguna dengan kuota dari settings (`cuti_quota_days`, default 12); admin/manager ops bisa menyesuaikan kuota.
  - Approval hanya manager operasional atau admin; penolakan wajib catatan, keputusan kedua ditolak, dan tanggal yang sudah punya presensi manual tidak bisa di-approve.
  - Cuti/izin dan alpha memotong saldo 1 hari per tanggal lewat penanda `attendances.balance_days` (idempotent); sakit bersurat tidak memotong; persetujuan di luar kuota tetap tercatat dengan `is_beyond_balance`.
  - Rekap gabungan presensi + cuti/izin/sakit dengan filter tanggal, cabang, status, pengguna, plus export XLSX dan tautan lampiran.
- **Stok & pengadaan (P5)**:
  - Stok tiap cabang dihitung dari `SUM(stock_movements.qty)` — tidak ada kolom qty cache, jadi angka stok tidak bisa bertentangan dengan riwayat.
  - Pemakaian stok oleh staf langsung memotong stok, menolak qty melebihi sisa dengan menyebut jumlah tersedia, dan tidak butuh approval.
  - Penyesuaian stok hanya manager purchasing: wajib alasan minimal 10 karakter, tercatat di activity log.
  - Dashboard stok menipis memakai `branch_item_stocks.min_stock` sebagai override `items.min_stock` per cabang.
  - Pengajuan pembelian berkode `PR-YYYYMM-NNN` dengan snapshot harga satuan; keputusan berjenjang mengikuti `total_requested` terhadap `approval_threshold` (≥ threshold hanya admin), keputusan disimpan immutable dan yang kedua ditolak.
  - Penerimaan barang wajib minimal satu bukti (foto barang atau nota) di disk privat; stok masuk sebesar `qty_received × unit_price`, selisih dicatat di activity log, dan satu draft kas kategori `1.2 Beli Barang` dibuat dengan status `draft`.
  - Transfer antar cabang: approve tidak memindahkan stok, penerimaan menulis dua movement (keluar asal, masuk tujuan), stok asal tidak boleh minus, dan tidak membuat baris kas.
  - Semua tabel stok/pengadaan dan kas punya export XLSX dengan filter yang sama seperti UI; output tidak pernah memuat path penyimpanan privat.
- **Jejak audit** – setiap create/update/delete master data tercatat di `activity_logs` beserta nilai lama dan baru; seeder tidak membanjiri log.

---

## Tech Stack

| Komponen | Versi | Keterangan |
|---|---|---|
| Laravel | 13.x | Framework PHP utama, MVC, Blade templating |
| PHP | ^8.3 | Bahasa backend |
| Blade | – | Templating engine Laravel |
| Tailwind CSS | 4.x (via Vite) | Utility‑first CSS, responsif |
| Vite | ^8.0 | Bundler & dev server untuk asset |
| Alpine.js | 3.x | Interaktivitas ringan di front‑end |
| ApexCharts | – | Visualisasi grafik kas & laba‑rugi |
| Pest | 5.x | Testing framework PHP |
| MySQL | – | Database relational |
| npm | – | Manajemen paket JavaScript |

---

## Product Flow & Core Architecture

1. **Autentikasi & Otorisasi** – login menggunakan Laravel Auth, middleware `role:{admin,manager,staff,admin_compro}` mengeksekusi akses per‑role.
2. **Presensi (FR‑06)** – check‑in/out memakai selfie + geofencing, toleransi `late/early` (default 5 menit). Job `AutoCheckoutAttendance` menutup presensi otomatis `+30 menit` setelah `end_time`. Job `MarkAbsentAttendance` (23:55) menandai *alpha* dan memotong saldo cuti.
3. **Cuti & Izin (FR‑07)** – pengajuan cuti/izin/sakit dengan rentang tanggal; surat dokter (`attachments.kind = surat_dokter`) hanya untuk sakit, disimpan privat, dan membuka lewat signed URL. Cuti/izin/alpha memotong `used_days` 1 hari per tanggal via `attendances.balance_days`, sakit bersurat tidak memotong, dan approval dibatasi manager operasional/admin.
4. **Pengadaan (FR‑09)** – tiga tahap terpisah:
   - **Pengajuan** – kode `PR‑YYYYMM‑NNN`, detail barang, `qty_requested`.
   - **Keputusan** – tabel `purchase_decisions` immutable; approval ≥ Rp 1.000.000 hanya `admin`, di bawah hanya `manager purchasing`. Jika disetujui sebagian atau ditolak, `reason` wajib.
   - **Penerimaan** – barang masuk, wajib bukti foto (`foto_barang`) atau nota (`nota`). Stok bertambah dan `cash_transactions` draft dibuat.
5. **Kas, Laba‑Rugi, Audit (FR‑11)** – kategori sistem `1.2 Beli Barang` (`is_system = true`) tidak dapat diubah atau dihapus. Transaksi `draft` (dari penerimaan) dikecualikan dari saldo akhir, arus kas, laba‑rugi, dan audit 12 bulan sampai manager keuangan mengkonfirmasi menjadi `final`.
6. **Porting UI** – tampilan Blade + Tailwind 4 meniru UI TailAdmin (light‑mode). Semua data diambil dari backend, tidak ada `localStorage`. Komponen utama (header, sidebar, tema gelap/terang, notifikasi, dropdown profil & halaman edit profil) sudah dipindahkan; halaman lain masih dalam proses.

---

## Architecture Tree (simplified)

```
 takana-coffee-project/
 ├─ app/                # Core Laravel (Models, Controllers, Policies)
 ├─ config/             # Konfigurasi aplikasi
 ├─ database/           # Migration, Seeder, Factories
 ├─ public/             # Asset publik (gambar, favicon)
 ├─ resources/
 │   ├─ css/            # Tailwind entry point
 │   ├─ js/             # Alpine, ApexCharts, komponen JS
 │   ├─ views/          # Blade templates (layouts, pages, components)
 │   └─ lang/id/        # File bahasa Indonesia
 ├─ routes/             # File route (web.php, api.php)
 ├─ tests/              # Test Pest
 ├─ docs/               # Dokumentasi PRD, spesifikasi
 └─ package.json        # NPM scripts, Vite, Tailwind
```

---

## Decisions Worth Explaining

- **Pemecahan tahap Pengadaan** – pemisahan antara *approval* dan *penerimaan* memungkinkan keputusan finansial dibuat sebelum barang tiba, menghindari dead‑lock dan memudahkan audit.
- **`purchase_decisions` immutable** – keputusan tidak dapat di‑overwrite, menjamin jejak audit yang konsisten.
- **Draft cash transactions excluded** – draft yang dihasilkan pada saat penerimaan barang tidak mempengaruhi laporan keuangan sampai diverifikasi oleh manager keuangan, mengurangi risiko laporan sementara.
- **Porting UI dari TailAdmin (light‑mode only)** – mengurangi kompleksitas styling; semua data diambil via API/Blade, sehingga `localStorage` tidak diperlukan.
- **Migrasi bertahap (P0 → P12)** – memastikan fondasi (auth, role, settings) selesai dulu sebelum menambah fitur kompleks seperti stok atau audit.

---

## Getting Started

```bash
# Clone repository
git clone <repo-url>
cd takana-coffee-project

# Install dependensi PHP
composer install

# Install dependensi Node
npm ci

# Siapkan environment
cp .env.example .env
php artisan key:generate

# Migrasi database & seed data demo
php artisan migrate:fresh --seed

# Build assets (development)
npm run dev   # atau npm run build untuk production

# Jalankan server
php artisan serve
```
Akses aplikasi pada `http://localhost:8000`.

### Akun demo (password semua: `password`)

| Peran | Email |
|---|---|
| Admin | `admin@takana.test` |
| Manager keuangan | `manager.keuangan@takana.test` |
| Manager operasional | `manager.operasional@takana.test` |
| Manager purchasing | `manager.purchasing@takana.test` |
| Admin compro | `admin.compro@takana.test` |
| Staf / leader cabang | `staf.{cabang}.{nomor}@takana.test`, mis. `staf.0.1@takana.test` (leader), `staf.0.2@takana.test` |

Password demo hanya untuk pengembangan lokal; jangan dipakai di production.

---

## Verification

```bash
# Jalankan test suite
php artisan test

# Pastikan job scheduler & queue berfungsi (untuk AutoCheckoutAttendance & MarkAbsentAttendance)
php artisan queue:work --daemon &
php artisan schedule:run
```
Semua test harus hijau dan scheduler harus mengeksekusi job sesuai jadwal.

---

## Branch Model

- `main` – kode produksi yang telah lulus semua test.
- `dev` – cabang integrasi fitur.
- `feature/<nama-fitur>` – pengembangan fitur baru.
- `bugfix/<nama-bug>` – perbaikan bug.
- `release/<versi>` – persiapan rilis, tag versi pada commit.

---

## Scope & Limitations

- Proyek menyelesaikan **P5 (stok & pengadaan)** setelah P4; modul berikutnya mencakup kas, audit, penilaian, SOP, log, dan compro.
- Porting UI **partial**: halaman master data, presensi, cuti, stok, pengajuan pembelian, penerimaan, dan transfer sudah jalan; halaman laporan/kas (P6) belum dipindahkan.
- **Draft kas belum punya UI konfirmasi.** Penerimaan barang membuat `cash_transactions` berstatus `draft` kategori `1.2 Beli Barang`, tetapi konfirmasi, saldo berjalan, laba rugi, dan grafik tetap milik P6 — sampai itu ada, draft hanya bisa dilihat lewat export `cash_transactions`.
- Stok awal demo dibuat seeder lewat movement `penyesuaian` bercatatan `"Stok awal demo"`; tidak ada tipe `saldo_awal`.
- Transfer stok memakai manager purchasing sebagai penerima; role staf/leader belum terikat cabang untuk menerima transfer.
- Status pengajuan `dibatalkan` tersedia di enum tetapi belum punya route di P5.
- Sistem belum diuji secara ekstensif di lingkungan produksi (HTTPS wajib untuk kamera & geolokasi).
- Tidak ada integrasi third‑party payment atau POS; semua transaksi kas manual.
- Dokumentasi ini tidak mencakup metrik kinerja atau SLA.

---

## License

MIT License.

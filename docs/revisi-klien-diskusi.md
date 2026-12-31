# Revisi Sistem Takana Coffee
## Analisis Permintaan Klien & Perbandingan dengan Sistem Sekarang

**Disusun untuk:** diskusi tim
**Sumber:** chat WhatsApp Fatih Hamam (dibaca ulang sampai pesan terbaru), 3 lembar gambar tangan blueprint, screenshot per role, penelusuran langsung Accurate Online (`takana`), dan pembacaan kode sistem kita
**Versi:** v2.1 — 1 Januari 2027 (menggantikan v1; ada 2 koreksi, lihat §1.1)

---

## 1. Ringkasan untuk yang belum ikut baca

Sistem kita sekarang adalah **pencatat operasional**: presensi, shift, stok, pengajuan pembelian, kas masuk/keluar satu sisi. Klien minta naik satu tingkat jadi **pembukuan ringan (ERP kecil)** — sistem yang bisa menjawab: berapa utang ke pemasok, berapa piutang dari pelanggan, berapa nilai persediaan, berapa laba bulan ini.

Tiga sumber itu bukan tiga permintaan berbeda, tapi satu permintaan dilihat dari tiga sudut:

| Sumber | Isi | Fungsinya |
| --- | --- | --- |
| Chat WhatsApp | Arti istilah + aturan main + **jawaban klien atas pertanyaan kita** | Menjelaskan **maksud** menu |
| 3 lembar kertas | Struktur menu per role + 5 alur | Menentukan **siapa boleh apa** dan **urutan dokumen** |
| Accurate Online | Aplikasi yang ditiru ("coba cek accurate, disitu video penjelasannya") | Menentukan **bentuk teknis** (field, tombol Ambil, jurnal, hak akses) |

### 1.1 Koreksi terhadap versi sebelumnya

Dua hal di v1 salah dan sudah diperbaiki di dokumen ini:

1. **"Penerimaan barang tidak membuat kas keluar" — salah.** `PurchaseReceiptController::store` membuat **draft kas keluar otomatis** (kategori `Beli Barang`, kode `1.2`) sebesar Σ(qty diterima × harga), sumbernya pengajuan pembelian, status draft → masuk menu **Draft Kas**, dan baru dihitung di Arus Kas & Laba Rugi setelah dikonfirmasi. Yang tetap tidak ada: utang, nilai persediaan, dan pembayaran terpisah.
2. **"Persetujuan di Accurate belum terverifikasi" — sekarang terverifikasi.** `Preferensi → Persetujuan` berisi **26 centang per jenis dokumen** (7 Penjualan, 6 Pembelian, 7 Persediaan, 6 Lainnya; daftar lengkap di §5.4).

Koreksi lain yang bersifat penajaman: `Penyetuju Transaksi` **bukan menu** di Accurate (tidak ada di 10 menu modul), melainkan mekanisme Preferensi → Persetujuan + penunjukan penyetuju di dokumen; dan `Transfer Bank` di Accurate **tidak punya field biaya**.

---

## 2. Kronologi chat & apa yang dibuktikan tiap pesan

Dibaca ulang dari pesan lama ke terbaru. Jam mengikuti tampilan WhatsApp.

| Waktu | Isi | Bukti untuk |
| --- | --- | --- |
| (lama) | *"1. Kelompok akses, buat mengelompokkan ceklist2 akses jadi satu kelompok. Costum akses lah gamppangnya"*; *"2. Buku besar: akun perkiraan= itu buat bikin kode akuntansi, misal bikin kode 001 beban listrik, 002 beban gaji, 003 beban bahan baku, 101 bank mandiri, 102 bank BCA, dst. Pencatatan beban itu salah satu untuk mencatat pengeluaran, pencatatan gaji itu khusus buat catat gaji. Setelah dicatat baru di bayar di menu pembayaran di menu kas dan bank"* | Arti 4 menu Buku Besar + relasi beban → pembayaran |
| (lama) | *"Transfer bank untuk transfer setiap dana dari satu akun keuangan ke akun lainnya."* lalu *"Update"* | Arti Transfer Bank; menandakan jawaban dijawab bertahap |
| 00:38 | Kita kirim 3 kelompok pertanyaan: (1) Pengaturan → kelompok akses itu apa? (2) Buku Besar → akun perkiraan, pencatatan beban, pencatatan gaji? (3) Kas & Bank → pembayaran, penerimaan, transfer bank, rekonsiliasi + biaya selisih, faktur penerimaan itu apa? | Daftar resmi hal yang **belum** kita pahami |
| 00:41 | Video call 46 menit | Klarifikasi lisan; tidak ada notulen tertulis → perlu dikonfirmasi ulang |
| 05:45 | Forward jawaban #1, #2, dan Transfer Bank + *"Update"* | #1, #2 terjawab; #3 **hanya sebagian** |
| 09:22–09:34 | *"tapi lo paham kann?"* → *"blom begitu paham tp tar gua tanyain lg ke elu"* → *"kalo ada yang mau di tanya langsung tanya aja kann"* → kita tanya: kelompok akses ngelompokin gimana & yang di-custom cuma staf? akun perkiraan kaitannya dengan aktivitas lain? | Menandai dua pertanyaan **masih menggantung** |
| 09:57 | *"Siap kan"* | Janji menjawab |
| 13:34 | Forward: *"1. Sebenarnya ini biar gampang aja nanti bila mau ganti flow kerja. Jadi lebih gampang modif alur kerja dan kasih jobdesk. 2. coba cek accurate. Disitu video penjelasannya."* | Menjawab **motivasi** (fleksibilitas alur & jobdesk), bukan detail teknis; rujukan resmi ke Accurate |
| 22:22–22:23 | Kita: *"nah trs skrg plan kita tetep mau nunggu lu meet sama om lu atau lanjut aja?"* → *"coba lo cek yang ini kan"* | **Klien sebenarnya = om-nya Fatih**; Fatih penghubung; ada rencana pertemuan langsung yang belum terjadi |
| Sabtu 11:37–11:38 | *"tolong mintain ke om lu semua file excel yang dibutuhin kaya buat keuangan, oprasional, ama purchasing"*; *"ui udah mau kelar, abis kelar baru gua lanjutin revisian kemaren"* | Kebutuhan **contoh format nyata** (Excel) dari 3 divisi |
| Minggu | Kutipan permintaan Excel + *"Lo minta ke bagian operasional aja"* | Sumber file: **bagian operasional**, bukan om |
| Hari ini 00:11–00:13 | Kita kirim `revisi-klien-diskusi.pdf` + *"noh tih coba baca baca dlu dah bener ga semua nya sebelum gua terapin"* + 2 video note | Dokumen v1 sudah dikirim ke Fatih untuk dicek |

**Yang belum terjawab klien sampai sekarang:** arti **Penerimaan**, **Rekonsiliasi + Biaya Selisih**, dan **Faktur Penerimaan** (3 dari 5 menu Kas & Bank), cara **mengelompokkan** kelompok akses (siapa masuk grup mana, apakah khusus staf), dan **relasi akun perkiraan** dengan aktivitas lain.

---

## 3. Transkrip blueprint (apa adanya)

### 3.1 Lembar 1 — ADMIN

```
ADMIN
1. Dashboard: menampilkan data
2. Pengaturan: a. Pengguna: Penambahan + Hak Akses
               b. Kelompok Akses
               c. Tambah Cabang
               d. Penyetuju Transaksi
3. Cabang A:
   - Shift dan Presensi
   - Buku Besar: a. akun perkiraan   b. Pencatatan Beban   c. Pencatatan Gaji
                 d. Pencatatan Jurnal Umum
                 e. Laporan arus kas dan laba rugi   f. Laporan utang
   - Kas dan Bank: a. pembayaran  b. penerimaan  c. Transfer Bank
                   d. Rekonsiliasi + Biaya Selisih   e. Faktur Penerimaan
   - Pembelian: a. pesanan pembelian  b. Penerimaan Barang
                c. Faktur pembelian   d. Pembayaran pembelian
   - Persediaan: a. permintaan barang  b. pemindahan barang
                 c. Penyesuaian Persediaan (SO)  d. Hasil SO
                 e. Barang / Bahan: list dan tambah  f. Kategori dan Satuan
                 g. Barang Stok Minimum
4. Log Aktivitas
```

Tiga hal yang perlu dibaca: (1) **"Cabang A" adalah wadah menu**, bukan filter; (2) **Buku Besar tempat input**, laporan menempel karena lahir dari jurnal; (3) **Pengaturan berisi 4 hal non-teknis** (pengguna+hak akses, kelompok akses, tambah cabang, penyetuju transaksi) — akses & approval dianggap inti.

### 3.2 Lembar 2 — 4 role

| Role | Menu |
| --- | --- |
| **Manager Operasional** | Dashboard · Jadwal & Shift (jadwal, tukar shift, daftar jadwal) · Presensi (rekap) · Pengguna (tambah staff + leader) · Penilaian Staff |
| **Manager Keuangan** — Cabang A | Buku Besar (a–f) · Kas & Bank (Pembayaran, Penerimaan, Transfer Bank, Rekonsiliasi, Biaya Selisih, Faktur Penerimaan) · Pembelian (Faktur pembelian, Pembayaran pembelian) · Dashboard |
| **Manager Purchasing** — Cabang A | Pembelian (Pesanan Pembelian, Penerimaan Barang) · Persediaan (permintaan, pemindahan, SO, hasil SO, barang/bahan, kategori & satuan, stok minimum) · Dashboard |
| **Staff Operasional** | Shift & Presensi · Faktur Penerimaan · Penerimaan Barang · Persediaan (permintaan, pemindahan, SO, list barang) · SOP · Resep |

Yang perlu dibaca: pembagian tugas tegas (purchasing bikin PO + terima barang; keuangan bikin faktur + bayar; staf mengajukan & menerima); **satu transaksi disentuh dua role** → butuh status dokumen & jejak; ada jenjang **leader**; dan tiga manager di kertas **setara** dengan `manager` + `division` kita.

### 3.3 Lembar 3 — 5 alur

```
① Melalui pengajuan permintaan     [Staff, M.Purchasing, Keuangan]
   Permintaan Barang → Pesanan Pembelian → Penerimaan Barang
                                          Faktur Pembelian → Pembayaran Pembelian

② Melalui faktur pembelian         [Staff, Keuangan]
   Penerimaan Barang → Faktur Pembelian → Pembayaran Pembelian

③ Gaji & beban operasional lain (administrasi umum / internet / transportasi /
   alat / sewa / admin / proyek)   [Keuangan]
   Buku Besar → Pencatatan Beban / Pencatatan Gaji → Kas dan Bank → Pembayaran

④ Transaksi hanya arus kas         [Keuangan]
   Buku Besar → Pencatatan Jurnal Umum → Kas dan Bank → Pembayaran

⑤ Penerimaan Uang                  [Staff, Keuangan]
   Faktur Penjualan → Penerimaan → Transfer Bank
```

Tiap panah = dokumen baru yang mengambil dokumen sebelumnya (di Accurate: tombol `Ambil`). ③ membedakan **beban** (diakui dulu, jadi utang) dari ④ **jurnal umum** (hanya arus kas).

---

## 4. Kosakata klien → arti, dengan bukti

| Istilah | Arti | Status bukti |
| --- | --- | --- |
| **Akun perkiraan** | COA / kode akuntansi; tiap akun bertipe (kas & bank, piutang, persediaan, utang, modal, pendapatan, beban, …) | Chat + form `Akun Perkiraan` (field Tipe Akun, Sub Akun, Kode Perkiraan, Nama, Catatan, Informasi Bank) |
| **Pencatatan beban** | Beban diakui, lawannya utang beban; bayar belakangan | Chat + form punya toggle **Hutang Beban** (`expensePayable`) |
| **Pencatatan gaji** | Beban gaji: bruto, potongan pajak, gaji dibayarkan | Form: Tipe Pembayaran Bulanan/Non Bulanan, Bulan, Tahun, Jatuh Tempo, rincian karyawan |
| **Jurnal umum** | Input debit/kredit manual untuk transaksi yang hanya menyentuh arus kas | Form: `transDate`, `typeAutoNumber`, Rincian Jurnal (Kode, Nama Perkiraan, Debit, Kredit), Total Debit vs Total Credit |
| **Pembayaran / Penerimaan** | Uang keluar / masuk kas-bank, bisa menarik dokumen lain | Form: `bank`, `transDate`, `typeAutoNumber`, Rincian (Akun, Nama Akun, Nilai) |
| **Transfer bank** | Pindah dana antar akun kas/bank | Form terverifikasi: `fromBank`, `fromBankAmount`, `toBank`, `transDate`, `typeAutoNumber` — **tidak ada field biaya** |
| **Rekonsiliasi bank** | Cocokkan mutasi rekening koran vs jurnal | Halaman: `bank`, `startDate`, `endDate`, panel **REKENING BANK** vs **JURNAL ACCURATE**, tombol Refresh |
| **"Biaya selisih"** | Selisih rekonsiliasi (mis. biaya admin bank) dibukukan ke akun biaya | **Tidak ditemukan di Accurate** sebagai field/menu → tambahan klien; implementasinya = jurnal/penyesuaian |
| **Faktur pembelian** | Tagihan pemasok → utang; lunas saat dibayar | Form: Pemasok, Tanggal, No Form, `Ambil Proses`, rincian barang |
| **Faktur penerimaan** | Diduga uang masuk dari penjualan (piutang → lunas) | **Belum pasti.** Accurate tidak punya menu ini di Kas & Bank; yang ada `Faktur Penjualan` + `Penerimaan Penjualan` (di modul Penjualan). Klien juga belum menjawab saat ditanya |
| **Pesanan pembelian** | Pesanan ke pemasok; belum ada uang/barang | Form: Pemasok, Tanggal, Nomor, `Ambil Proses`, Harga/Diskon/Total, Sub Total, Diskon %, Total |
| **Penerimaan barang** | Barang datang; ubah stok atau tidak tergantung **jenis barang** | Form tidak punya saklar stok; `Barang & Jasa` punya **Jenis Barang: Persediaan / Non Persediaan / Jasa / Grup** |
| **SO** | Stok opname: Perintah + Hasil | Menu `Perintah Stok Opname`, `Hasil Stok Opname` (field: Tanggal Opname, Perintah Opname, No. Opname) |
| **Kelompok akses** | Bundel checklist hak akses | `Pengaturan → Akses Grup`: tab Umum + tab Hak Akses (matriks modul × Aktif/Buat/Ubah/Hapus/Lihat, Akses Menu, Salin Hak) |
| **Penyetuju transaksi** | Penunjukan siapa yang menyetujui dokumen | Bukan menu; mekanismenya `Preferensi → Persetujuan` (centang per dokumen) + penyetuju di dokumen |
| **Barang stok minimum** | Barang di bawah batas → dasar pengajuan | Menu `Barang Stok Minimum` ada di modul Persediaan |

---

## 5. Mekanik Accurate (terverifikasi dari aplikasi)

### 5.1 Menu (10 modul, diklik satu per satu)

Pengaturan · Perusahaan/Preferensi · Buku Besar · Kas & Bank · Penjualan · Pembelian · Persediaan · Aset Tetap · Pajak · Laporan.

Kas & Bank: Pembayaran, Penerimaan, Transfer Bank, SmartLink e-Banking, Rekening Koran, Histori Bank, Rekonsiliasi Bank, SmartLink Virtual Account, SmartLink e-Payment.
Penjualan: Penawaran, Pesanan, Pengiriman Pesanan, Uang Muka, Penerimaan Penjualan, Retur, Kategori Pelanggan, Kategori Penjualan, Penyesuaian Harga/Diskon, Komisi Penjual, Target Penjualan, SmartLink e-Commerce.

### 5.2 Dokumen berantai

Pembelian: Pesanan Pembelian → Penerimaan Barang → Faktur Pembelian → Pembayaran Pembelian (tombol `Ambil`, `Ambil Proses`, `Ambil Faktur`).
Penjualan: Faktur Penjualan → Penerimaan Penjualan.
Hasil: **catat ≠ bayar**; satu pembayaran bisa melunasi beberapa faktur (tabel No. Faktur, Tgl Faktur, Total Faktur, Terutang, Bayar, Diskon).

### 5.3 Jurnal otomatis

Semua dokumen menulis jurnal; Jurnal Umum validasi Total Debit = Total Credit. Tidak ada transaksi tanpa dua sisi.

### 5.4 Persetujuan per jenis dokumen (terverifikasi, 26 dokumen)

`Preferensi → Persetujuan`, empat tab:

- **Penjualan (7):** Penawaran Penjualan, Pesanan Penjualan, Pengiriman Pesanan, Faktur Penjualan, Penerimaan Penjualan, Retur Penjualan, Penyesuaian Harga/Diskon (`approvalSalesQuotation`, `approvalSalesOrder`, `approvalDeliveryOrder`, `approvalSalesInvoice`, `approvalSalesReceipt`, `approvalSalesReturn`, `approvalSellingPrice`)
- **Pembelian (6):** Pesanan Pembelian, Penerimaan Barang, Faktur Pembelian, Pembayaran Pembelian, Retur Pembelian, Harga Pemasok (`approvalPurchaseOrder`, `approvalReceiveItem`, `approvalPurchaseInvoice`, `approvalPurchasePayment`, `approvalPurchaseReturn`, `approvalVendorPrice`)
- **Persediaan (7):** Permintaan Barang, Penyesuaian Persediaan, Pemindahan Barang, Pekerjaan Pesanan, Penambahan Bahan Baku, Penyelesaian Pesanan, Hasil Stok Opname
- **Lainnya (6):** Pembayaran, Penerimaan, Transfer Bank, Pencatatan Beban, Pencatatan Gaji, Pindah Aset

Tidak ada ambang nominal di daftar ini — persetujuan bersifat **per jenis dokumen**, bukan per nilai.

### 5.5 Hak akses

`Pengaturan → Akses Grup`: tab Umum (nama grup, Pembatasan Akses: ikut preferensi / terbatas waktu, daftar pengguna) + tab Hak Akses (modul × 5 aksi, Akses Menu per menu, Akses Lainnya, Salin Hak). Pengguna: No HP/Email, Jenis Akses **Operator / Administrator**.

### 5.6 Data usaha simulasi

`Takana Coffee` (alias `takana`), RETAILER, Food & Drink, 11–50 karyawan, mulai 01/12/2026, HPP rata-rata, COA otomatis, trial s/d 31 Januari 2027, versi `v1.0.1#5300-3221305`.

---

## 6. Contoh konkret: beli bahan Rp 1.000.000, dibayar 2 minggu kemudian

**Accurate** — baris jurnal di bawah adalah **model standar Accurate** (dokumen berantai + dua sisi), bukan hasil pengamatan transaksi nyata; database simulasi masih kosong sehingga jurnal belum pernah terbentuk di layar.

| Langkah | Dokumen | Jurnal |
| --- | --- | --- |
| 1 | Pesanan Pembelian | tidak ada |
| 2 | Penerimaan Barang | Dr Persediaan / Cr Barang diterima belum ditagih |
| 3 | Faktur Pembelian | Dr Barang diterima belum ditagih / Cr **Hutang Usaha** |
| 4 | Pembayaran Pembelian | Dr Hutang Usaha / Cr **Bank** |

**Sistem kita sekarang**

| Langkah | Yang terjadi |
| --- | --- |
| 1 | `purchase_requests` dibuat staf, status `menunggu` |
| 2 | `purchases.decide`: ≤ Rp 1jt diputuskan manager purchasing, ≥ Rp 1jt harus admin |
| 3 | `purchases.receive`: stok bertambah (`stock_movements` tipe Penerimaan) **dan** dibuat **draft kas keluar** kategori `Beli Barang` (kode `1.2`) sebesar qty × harga, `source` = pengajuan, status `draft` |
| 4 | Draft itu muncul di **Draft Kas**; setelah dikonfirmasi jadi `final` dan masuk Arus Kas & Laba Rugi |
| — | Tidak ada PO, tidak ada faktur, tidak ada utang, tidak ada nilai persediaan (hanya qty + harga), tidak ada pembayaran terpisah |

**Konsekuensi:** biaya sudah "keluar" saat barang diterima (bukan saat dibayar), utang tidak pernah tercatat, dan persediaan tidak punya nilai rupiah. Laba = kas masuk − kas keluar, bukan pendapatan − beban.

Gaji dan penjualan: **belum ada modulnya**; paling jauh satu baris kas keluar (gaji) atau tidak tercatat sama sekali (penjualan).

---

## 7. Sistem kita sekarang (terverifikasi dari kode)

**Skema inti**

- `cash_transactions`: `date`, `type` (masuk/keluar), `cash_account_id`, `expense_category_id` (nullable), `amount`, `status` (draft/final), `nullableMorphs('source')`, `created_by`, `confirmed_by`, `confirmed_at`, `note` → **single-entry**.
- `cash_accounts`: `name`, `type` (bank/cash), `opening_balance`, `opening_date`, `is_active`.
- `expense_categories`: `code` unik, `name`, `is_system`, `is_active` (contoh sistem: `1.2 Beli Barang`).
- `items`: `name`, `unit`, `package_qty`, `package_price`, `unit_price`, `min_stock`, `is_active` — **tanpa** SKU/barcode/jenis barang/kategori.
- `purchase_requests` + `purchase_decisions` + item (`qty_requested`, `qty_approved`, `qty_received`, `unit_price`, `subtotal`), status `menunggu / disetujui_sebagian / disetujui / ditolak / diterima / dibatalkan`.
- `stock_transfers` + item; `stock_usages`; `stock_movements` (punya `source`).
- `users`: `role` = `admin | manager | staf | admin_compro`, `division` = `operasional | keuangan | purchasing`.

**Perilaku penting**

- **Laba Rugi** (`ProfitLossQuery`): hanya transaksi `final`; `masuk` dianggap pendapatan, `keluar` dianggap beban; dikelompokkan per tanggal/bulan dan opsional per akun kas.
- **Arus Kas** (`CashFlowQuery`): mutasi per akun + saldo berjalan, saldo awal dari `opening_balance`.
- **Penerimaan barang** (`PurchaseReceiptController`): stok masuk + draft kas keluar (lihat §6); status jadi `diterima`; selisih qty dicatat di Log Aktivitas.
- **Transfer stok** (`StockTransferController::receive`): hanya `stock_movements` keluar/masuk, **tanpa** kas.
- **Approval** (`PurchaseDecisionPolicy`, `StockTransferPolicy`): `setting('approval_threshold', 1000000)`; di bawah ambang → `manager` divisi `purchasing`; di atas/sama → `admin`. Tidak per jenis dokumen.
- **Menu** (`config/menu.php`): Dashboard · Master Data (Cabang, Pengguna, Barang) · Operasional (Jadwal Shift, Jadwal Staf, Persetujuan Tukar Shift, Presensi, Cuti & Izin, Persetujuan Cuti, Rekap Cuti & Presensi, Transaksi Kas, Draft Kas, Arus Kas, Akun Kas, Kategori Pengeluaran, Laba Rugi, Audit 12 Bulan, Stok Cabang, Pergerakan Stok, Pengajuan Pembelian, Transfer Stok, Penilaian Karyawan, SOP & Resep, Log Aktivitas) · Menu Staf · Company Profile · Pengaturan Sistem.
- **Setting aktif** (10 kunci): `cuti_quota_days`, `checkin_late_limit_minutes`, `checkout_reason_grace_minutes`, `checkout_max_days`, `attendance_radius_default`, `photo_retention_months`, `item_photo_retention_months`, `approval_threshold`, `evaluation_criteria`, `izin_with_attachment_exempts_quota`.

---

## 8. Gap per modul

| Modul di kertas | Status kita | Yang perlu dibangun |
| --- | --- | --- |
| Dashboard | Ada per role | Ringkasan utang/piutang/kas setelah jurnal ada |
| Pengguna + Hak Akses | Role statis + policy | Permission granular / kelompok akses |
| Kelompok Akses | **Tidak ada** | Tabel grup + matriks modul × 5 aksi + salin hak |
| Tambah Cabang | Ada Master Cabang | Putuskan: cabang = entitas buku atau filter |
| Penyetuju Transaksi | Ambang nominal | Setting per jenis dokumen + penunjukan penyetuju |
| Shift & Presensi | **Ada, matang** | Jenjang leader (kalau perlu) |
| Buku Besar (a–f) | **Tidak ada** | COA + jurnal + pencatatan beban/gaji + laporan dari jurnal |
| Kas & Bank (a–e) | Kas masuk/keluar + draft | Pembayaran/penerimaan berbasis dokumen, transfer antar akun, rekonsiliasi, penerimaan penjualan |
| Pembelian (a–d) | Pengajuan → keputusan → terima | PO, faktur (utang), pembayaran pembelian |
| Persediaan (a–g) | Transfer, pemakaian, stok | Permintaan barang formal, SO, kategori & satuan, jenis barang, stok minimum |
| Penjualan (alur ⑤) | **Tidak ada** | Faktur penjualan + penerimaan (piutang) |
| SOP & Resep | Ada (dokumen) | Resep sebagai komposisi bahan = modul baru (kalau diminta) |
| Log Aktivitas | Ada | Perluas ke dokumen baru |

---

## 9. Tiga level perubahan

- **Level A — tambah dokumen, tanpa akuntansi.** Permintaan barang, PO, penerimaan dari PO, SO, kategori/satuan/jenis barang, stok minimum.
- **Level B — lapisan akuntansi.** COA + jurnal + dokumen sumber yang menulis jurnal otomatis. Paling menentukan; sumber semua laporan berubah.
- **Level C — akses & approval.** Kelompok akses + persetujuan per dokumen + penunjuk penyetuju.

Urutan disarankan: **B → A → C**, karena A dan C menumpang di atas dokumen yang dihasilkan B.

---

## 10. Keputusan yang perlu didiskusikan

| # | Pertanyaan | Opsi | Rekomendasi |
| --- | --- | --- | --- |
| 1 | Double-entry ditempel atau diganti total? | (a) tambah `accounts` + `journal_entries` + `journal_lines`; `cash_transactions` jadi dokumen sumber yang menulis jurnal; (b) ganti total ke jurnal, tulis ulang laporan | **(a)** — laporan lama tetap jalan, migrasi bertahap |
| 2 | Cabang = entitas buku atau filter? | (a) satu COA, akun kas/bank per cabang berkode (101-BCA-Pusat, 102-BCA-Cabang A); (b) buku terpisah per cabang | **(a)** |
| 3 | COA otomatis atau manual? | (a) generate bagan standar lalu bisa diedit; (b) klien menentukan sendiri | (a) |
| 4 | Penjualan masuk lingkup sekarang? | ya / nanti | Perlu klarifikasi; kertas menaruh "Faktur Penerimaan" di staf dan alur ⑤ |
| 5 | Approval model | (a) per jenis dokumen seperti Accurate (26 jenis); (b) ambang nominal (kondisi sekarang); (c) keduanya | (a) + opsi ambang |
| 6 | Pajak PPN & PPh 21 | masuk / tidak | Klarifikasi |

### Pertanyaan yang masih menggantung ke klien

1. **Faktur Penerimaan** itu apa? (Accurate tidak punya menu ini; yang ada Penerimaan Penjualan.) Sudah ditanya di grup, belum dijawab.
2. **Rekonsiliasi + Biaya Selisih**: biaya selisih dicatat ke akun apa, dan rekonsiliasi pakai unggah rekening koran atau manual?
3. **Penerimaan** (Kas & Bank) dipakai untuk apa saja selain pelunasan piutang?
4. **Kelompok akses** dikelompokkan berdasarkan apa (jabatan/divisi), dan apakah custom hak akses hanya untuk staf/leader?
5. **Akun perkiraan** apakah hanya penamaan kode, atau jadi basis semua laporan (pendapatan/beban/neraca)?
6. **Leader** itu jenjang wewenang (bisa menyetujui) atau hanya nama jabatan?
7. **Excel contoh** dari bagian operasional (keuangan/operasional/purchasing) — kapan bisa didapat? Ini yang menentukan bentuk laporan & kolom yang klien pakai sehari-hari.

---

## 11. Langkah berikutnya

1. Tunggu jawaban Fatih atas 7 pertanyaan di §10 (terutama Faktur Penerimaan & biaya selisih).
2. Minta file Excel 3 divisi ke bagian operasional; pakai sebagai acuan kolom laporan.
3. Setelah jawaban masuk: susun skema Level B (tabel COA/jurnal + titik posting otomatis) sebagai dokumen teknis terpisah.
4. Jangan mulai coding akuntansi sebelum keputusan §10.1 diambil.

---

## 12. Status bukti: terverifikasi vs asumsi

Supaya tidak ada yang dipakai sebagai "fakta" padahal dugaan.

**Terverifikasi langsung (bisa ditunjuk layarnya / kodenya)**

- 10 modul & daftar menu Accurate; tidak ada menu `Penyetuju Transaksi`, tidak ada `Faktur Penerimaan` di Kas & Bank.
- `Preferensi → Persetujuan`: 26 centang per jenis dokumen beserta nama field-nya.
- `Transfer Bank`: field `fromBank`, `fromBankAmount`, `toBank` — tanpa biaya.
- `Rekonsiliasi Bank`: `bank`, `startDate`, `endDate`; panel REKENING BANK vs JURNAL ACCURATE.
- `Jurnal Umum`: Total Debit vs Total Credit; `Pencatatan Beban` punya toggle Hutang Beban.
- `Barang & Jasa`: Jenis Barang = Persediaan / Non Persediaan / Jasa / Grup (form Penerimaan Barang tanpa saklar stok).
- `Akses Grup`: matriks modul × Aktif/Buat/Ubah/Hapus/Lihat, Akses Menu, Salin Hak.
- Sistem kita: skema `cash_transactions`, `items`, `purchase_requests`; `PurchaseReceiptController` membuat draft kas keluar; `ProfitLossQuery` memakai kas `final`; policy ambang Rp 1.000.000; role 4 + division 3; **0 rute penjualan**; **tidak ada tabel kategori/satuan** (satuan = enum 7 nilai); 10 kunci setting.

**Asumsi / inferensi (jangan dipakai sebagai dasar kontrak)**

| Hal | Status | Kenapa |
| --- | --- | --- |
| Klien = om-nya Fatih, Fatih penghubung | Inferensi dari *"ke om lu"* dan *"nunggu lu meet sama om lu"* | Belum ada pernyataan eksplisit siapa pemilik |
| Video call 00:41 berdurasi 46 menit | Angka dari kartu panggilan | Bisa jadi 4,6 menit; tidak penting, tapi jangan dikutip sebagai notulen |
| Trial Accurate s/d 31 Januari 2027 | Dari tampilan kartu database | Bukan halaman langganan |
| PO tidak menulis jurnal; Penerimaan Barang Dr Persediaan / Cr belum ditagih; Faktur → Hutang Usaha; Pembayaran → Bank | Model standar Accurate | Belum diuji transaksi nyata (DB simulasi kosong) |
| "Faktur Penerimaan" = Penerimaan Penjualan | Hipotesis | Klien belum menjawab saat ditanya |
| "Biaya selisih" = akun penampung selisih rekonsiliasi | Inferensi dari nama | Tidak ada field/menu bernama itu di Accurate |

**Kesalahan yang sempat terjadi dan sudah dibetulkan:** klaim "terima barang tidak membuat kas keluar" (salah, lihat §1.1) dan status persetujuan Accurate yang tadinya "belum terverifikasi".

---

## 13. Ringkasan sekali baca

- Klien (= om-nya Fatih; Fatih penghubung) minta **pembukuan**, bukan tambah menu.
- Kertas = **daftar menu Accurate** yang dipangkas per role; chat = **aturan akuntansi** + jawaban bertahap (3 menu Kas & Bank belum dijawab); Accurate = **bentuk teknis**.
- Accurate: dokumen berantai + jurnal otomatis + **persetujuan per 26 jenis dokumen** + hak akses matriks. Transfer Bank tanpa biaya; tidak ada menu "Faktur Penerimaan" maupun "Penyetuju Transaksi".
- Kita: kuat di operasional (presensi, shift, stok, pengajuan pembelian), dan **sudah** otomatis membuat draft kas keluar saat penerimaan barang — tapi tetap tanpa utang, tanpa nilai persediaan, tanpa jurnal, dan laba = kas masuk − kas keluar.
- Keputusan termahal: **cara menempelkan double-entry** (§10.1). Sisanya mengikuti.
# Pemetaan Accurate Online → Takana Coffee Project

Dokumen kerja hasil penelusuran langsung **Accurate Online** (data usaha simulasi `takana`) untuk menerjemahkan permintaan klien (Fatih Hamam) ke sistem kita.

## 1. Data usaha simulasi

| Hal | Nilai |
| --- | --- |
| Nama / Alias | Takana Coffee / `takana` |
| Kategori usaha | RETAILER |
| Bidang usaha | Food & Drink |
| Jumlah karyawan | 11 – 50 |
| Tgl mulai data | 01/12/2026 |
| Metode HPP | Rata-rata (AVERAGE) |
| Akun perkiraan | dibuat otomatis oleh Accurate |
| Masa trial | s/d 31 Januari 2027, 1 pengguna |

Login: `account.accurate.id/manage` → kartu `takana` → aplikasi terbuka di `odin.accurate.id/accurate/`.

## 2. Mekanik inti Accurate (terverifikasi dari aplikasi, bukan asumsi)

1. **Semua transaksi berujung ke jurnal double-entry.** Jurnal Umum punya `Total Debit` / `Total Credit` dan tidak bisa disimpan bila tidak balance.
2. **Dokumen berantai.** Tiap dokumen punya tombol **Ambil** (+ `Ambil Proses` / `Ambil Faktur`) untuk menarik dokumen sebelumnya, sehingga alur tidak diketik ulang:
   - Pembelian: `Pesanan Pembelian` → `Penerimaan Barang` (Ambil Faktur) → `Faktur Pembelian` (Ambil Proses) → `Pembayaran Pembelian` (Ambil → pilih faktur → Nilai Pembayaran).
   - Penjualan: `Faktur Penjualan` → `Penerimaan Penjualan` (Ambil → pilih faktur).
3. **Catat ≠ bayar.** `Pencatatan Beban` (Buku Besar) mencatat kewajiban (`Hutang Beban`), uang keluar baru terjadi di `Kas & Bank → Pembayaran` (tombol `Ambil` menarik beban/gaji yang belum dibayar). Sama untuk gaji: `Pencatatan Gaji` lalu dibayar lewat Pembayaran.
4. **Kas & Bank punya 4 pintu + tipe transaksi**: `Pembayaran`, `Penerimaan`, `Transfer Bank` (`Dari Kas/Bank` → `Nilai Transfer` → `Ke Kas/Bank`), `Rekonsiliasi Bank` (pilih bank + rentang tanggal → bandingkan `REKENING BANK` vs `JURNAL ACCURATE`). Pilihan tipe kas/bank: `Bank`, `Deposito Bank`, `Kas & Bank`, `Kas Kecil`, `Nomor Bukti Kas/Bank`, `Setara Kas`.
5. **Stok tidak ditentukan oleh dokumen, tapi oleh jenis barang.** `Barang & Jasa` punya `Jenis Barang`: `Persediaan` / `Non Persediaan` / `Jasa` / `Grup`. Penerimaan Barang tidak punya saklar stok; barang non-persediaan/jasa otomatis tidak menambah stok. (Menjawab pertanyaan klien "bisa merubah stok atau tidak".)
6. **Persetujuan per dokumen.** `Preferensi → Persetujuan` berisi centang per jenis dokumen (Penawaran/Pesanan/Pengiriman/Faktur/Penerimaan/Retur Penjualan, dst.) dalam 4 tab: Penjualan, Pembelian, Persediaan, Lainnya. Ada juga menu `Penyetuju Transaksi` di grup Perusahaan.
7. **Hak akses = matriks.** `Pengaturan → Akses Grup` → tab `Umum` (Nama Grup, `Pembatasan Akses`: Mengikuti Preferensi / Terbatas pada waktu, Daftar Pengguna) dan tab `Hak Akses`: grup modul (Perusahaan, Buku Besar, Kas/Bank, Penjualan, Pembelian, Persediaan, Aset Tetap, Target, Kalender, Widget, Laporan) × 5 kolom (**Aktif, Buat, Ubah, Hapus, Lihat**), plus `Akses Menu` per menu, `Akses Lainnya` (nomor transaksi manual, ekspor laporan, dll), dan `Salin Hak` antar grup.

## 3. Peta menu Accurate

- **Buku Besar**: Akun Perkiraan · Pencatatan Beban · Pencatatan Gaji · Jurnal Umum · Monitor/Transfer/Anggaran · Histori Akun · Log Aktifitas Jurnal
- **Kas & Bank**: Pembayaran · Penerimaan · Transfer Bank · Rekonsiliasi Bank · Rekening Koran · Histori Bank · SmartLink (e-Banking/VA/e-Payment)
- **Penjualan**: Penawaran · Pesanan · Pengiriman · Uang Muka · Faktur Penjualan · Penerimaan Penjualan · Retur · Pelanggan · Kategori · Diskon · Komisi · Target
- **Pembelian**: Pesanan Pembelian · Penerimaan Barang · Uang Muka · Faktur Pembelian · Pembayaran Pembelian · Retur · Pemasok · Perintah Pembayaran · Transfer Pemasok
- **Persediaan**: Permintaan Barang (Tipe: `Beli Barang`/`Kirim Barang`) · Pemindahan Barang (Kirim/Terima) · Penyesuaian Persediaan · Perintah & Hasil Stok Opname · Barang & Jasa · Gudang · Satuan · Kategori · Merek · Barang Stok Minimum
- **Aset Tetap** · **Pajak (e-Faktur)** · **Laporan**

## 4. Kondisi sistem kita sekarang

| Area | Yang ada di repo | Catatan |
| --- | --- | --- |
| Kas | `cash_accounts` (name, type, opening_balance), `expense_categories` (code, name), `cash_transactions` (date, type masuk/keluar, account, category, amount, status draft/final, source morph) | **Single-entry**: satu akun per transaksi, tanpa pasangan debit/kredit, tanpa hutang/piutang |
| Laporan kas | `CashFlowQuery`, `ProfitLossQuery`, `AuditQuery`, `CashBalance` | Turunan dari `cash_transactions`, bukan dari jurnal |
| Pembelian | `purchase_requests` + `purchase_request_items` (qty requested/approved/received, unit_price, subtotal) + `purchase_decisions` + receive | Sudah seperti Permintaan Barang → Persetujuan → Penerimaan; **belum ada PO, faktur, pembayaran, hutang** |
| Persediaan | `items` (unit, unit_price, min_stock), `branch_item_stocks`, `stock_movements`, `stock_usages`, `stock_transfers` (kirim → decide → terima) | Belum ada stok opname & penyesuaian nilai |
| Hak akses | `Role` enum: admin / manager / staf / admin_compro + policy per fitur | **Role tetap**, belum ada grup akses custom & matriks 5 aksi |
| Persetujuan | `approval_threshold` (nominal) dipakai `PurchaseDecisionPolicy`, `StockTransferPolicy` | Ambang nominal, bukan per jenis dokumen |
| Master | `branches`, `items`, `shifts`, presensi, cuti, evaluasi, SOP | Cabang = konteks data (bukan multi-entitas akuntansi) |

## 5. Mapping per kebutuhan klien

| Permintaan klien | Padanan Accurate | Padanan kita sekarang | Gap / kerja yang perlu |
| --- | --- | --- | --- |
| Kelompok Akses | `Pengaturan → Akses Grup` (matriks 5 aksi × modul) | `Role` enum 4 nilai | Tabel `access_groups` + `access_group_permissions` + `user.access_group_id`; ubah `can:` jadi cek matriks; UI checklist per modul |
| Akun Perkiraan (kode 001 beban listrik, 101 bank mandiri) | `Buku Besar → Akun Perkiraan` (Tipe Akun 16 pilihan, Sub Akun, Kode, Nama, Info Bank) | `cash_accounts` (kas/bank saja) + `expense_categories` | Tabel `accounts` (kode, nama, tipe, parent) ; migrasi `cash_accounts`→akun tipe Kas & Bank, `expense_categories`→akun tipe Beban |
| Pencatatan Beban | `Buku Besar → Pencatatan Beban` (`Hutang Beban`, tanggal, no, rincian akun+nilai) | `cash_transactions` type keluar langsung final | Dokumen `expense_entries` (status belum dibayar/dibayar) + auto jurnal |
| Pencatatan Gaji | `Pencatatan Gaji` (bulanan/non bulanan, rincian karyawan: bruto, PPh, gaji dibayarkan) | Belum ada | Modul gaji + hubungan ke `users`/karyawan |
| Jurnal Umum | `Jurnal Umum` (Tipe Transaksi, Ambil, rincian debit/kredit, total balance) | Belum ada | `journal_entries` + `journal_lines`; semua transaksi lain menulis ke sini |
| Pembayaran / Penerimaan / Transfer Bank | `Kas & Bank → 3 pintu` dengan `Ambil` dokumen | `cash_transactions` masuk/keluar; transfer antar cabang tidak ada (hanya transfer stok) | Dokumen pembayaran/penerimaan dengan `Ambil` (alokasi ke beban/faktur) + transfer antar akun dengan biaya |
| Rekonsiliasi + biaya selisih | `Rekonsiliasi Bank` (rekening koran vs jurnal, selisih → akun biaya) | Belum ada | `bank_statements` + `bank_reconciliation` + akun selisih |
| Pembelian (PO → terima → faktur → bayar) | 4 dokumen berantai | `purchase_requests` → receive | Tambah `purchase_orders`, `goods_receipts` (dari PO), `purchase_invoices` (hutang), `purchase_payments` |
| Penerimaan barang ubah/tidak ubah stok | Ditentukan `Jenis Barang` | `items` semua dianggap stok | Tambah `item_type` (persediaan/non persediaan/jasa) + guard di penerimaan |
| Persediaan (permintaan, pemindahan, SO, master, stok minimum) | 9 submenu | `stock_transfers`, `stock_usages`, `items.min_stock` | Tambah `stock_requests`, `stock_opname` (perintah+hasil), alert stok minimum |
| Faktur Penerimaan (uang masuk) | `Faktur Penjualan` → `Penerimaan Penjualan` | Belum ada penjualan | `sales_invoices` + `sales_receipts` + piutang |
| Penyetuju Transaksi | `Preferensi → Persetujuan` per dokumen + role penyetuju | `approval_threshold` nominal | Tabel `approval_settings` per dokumen + `approvers` |

## 6. Perbedaan arsitektur yang harus diputuskan lebih dulu

1. **Single-entry → double-entry.** `cash_transactions` sekarang menyimpan uang masuk/keluar saja. Accurate butuh jurnal + COA. Opsi:
   - (a) tambah `journal_entries`/`journal_lines` dan jadikan `cash_transactions` sebagai *dokumen sumber* yang menulis jurnal otomatis (paling dekat dengan Accurate, laporan lama tetap jalan);
   - (b) ganti total ke jurnal (bersih, tapi semua query laporan kas/laba-rugi harus ditulis ulang).
2. **Cabang.** Di Accurate, "cabang" bukan konsep inti (pakai Gudang + multi-database). Kita sudah pakai `branch_id` di hampir semua tabel. Keputusan: cabang tetap jadi konteks operasional (seperti sekarang), sedangkan akuntansi tetap satu buku (gudang per cabang).
3. **Hutang/piutang.** Tanpa `purchase_invoices` & `sales_invoices`, "faktur tercatat sebagai hutang lalu lunas saat dibayar" tidak bisa direpresentasikan. Ini prasyarat sebelum modul Pembayaran bermakna.

## 7. Urutan pekerjaan yang disarankan

1. **Fondasi akuntansi**: `accounts` (COA), `journal_entries`, `journal_lines`, service pencatatan otomatis, laporan Neraca/Laba Rugi/Aris Kas dari jurnal.
2. **Kas & Bank**: pembayaran/penerimaan dengan `Ambil`, transfer antar akun + biaya, rekonsiliasi.
3. **Beban & Gaji**: dokumen catat (hutang beban) → bayar.
4. **Pembelian berantai**: PO → penerimaan → faktur (hutang) → pembayaran.
5. **Penjualan**: faktur → penerimaan (piutang).
6. **Persediaan**: jenis barang, permintaan barang, SO, stok minimum.
7. **Akses Grup + Persetujuan per dokumen** (bisa paralel, tidak bergantung akuntansi).

## 8. Pertanyaan yang masih perlu jawaban klien

1. Akun perkiraan: pakai bagan otomatis (mirip Accurate) atau klien mau menentukan sendiri daftar akunnya?
2. Gaji: perlu hitung PPh 21 atau cukup bruto → potongan manual?
3. Rekonsiliasi bank: unggah rekening koran (CSV/Excel) atau input manual?
4. Pajak/faktur pajak: masuk lingkup atau di luar?
5. Approval: per dokumen (seperti Accurate) atau tetap ambang nominal + siapa penyetuju per cabang?
6. Multi-cabang: satu COA bersama atau tiap cabang punya akun kas/bank sendiri (kode berbeda)?

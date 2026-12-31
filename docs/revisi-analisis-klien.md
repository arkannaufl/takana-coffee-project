# Memahami Permintaan Klien: Kertas, Chat, dan Accurate

Dokumen ini menjelaskan **apa sebenarnya yang klien minta** dan **seberapa jauh sistem kita sekarang**. Ditulis untuk dibaca ulang saat menyusun rencana kerja.

---

## 0. Inti permintaan dalam satu paragraf

Sekarang sistem kita adalah **pencatat operasional**: siapa masuk shift, berapa stok, uang keluar berapa. Klien (Fatih Hamam) minta naik satu tingkat jadi **pembukuan ringan (ERP kecil)**: setiap kejadian uang/barang harus punya **dua sisi** (harta bertambah/berkurang dan lawannya: utang, piutang, pendapatan, beban), sehingga bisa dijawab pertanyaan: *berapa utang saya, berapa nilai persediaan, berapa laba*. Untuk menunjukkan bentuk yang dia mau, dia menunjuk **Accurate Online** sebagai contoh, dan menggambar sendiri struktur menu yang dia inginkan.

Tiga sumber itu bukan tiga permintaan berbeda — tiga sudut dari satu permintaan:

| Sumber | Isinya | Fungsinya |
| --- | --- | --- |
| Chat WhatsApp | Arti istilah + aturan main ("faktur = hutang, lunas saat dibayar", "jurnal umum untuk yang hanya arus kas", "penerimaan barang bisa ubah stok atau tidak", "biar gampang ganti flow kerja") | Menjelaskan **maksud** dari menu |
| 3 lembar kertas | Struktur menu per role, 5 alur transaksi | Menentukan **siapa boleh apa** dan **urutan dokumen** |
| Accurate Online | Aplikasi nyata yang dia tiru | Menentukan **bentuk teknis** (field, tombol Ambil, aturan jurnal) |

---

## 1. Kertas 1 — ADMIN

Transkrip:

```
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
                 e. Barang/Bahan: list dan tambah  f. Kategori dan Satuan
                 g. Barang Stok Minimum
4. Log Aktivitas
```

Yang penting di sini:

1. **"Cabang A" adalah wadah menu, bukan filter.** Klien membayangkan tiap cabang punya buku besar, kas & bank, pembelian, persediaan sendiri. Di Accurate ini setara "database/gudang per cabang"; di kita `branch_id` cuma filter data.
2. **Buku Besar bukan laporan, tapi tempat input**: akun perkiraan (COA), pencatatan beban, pencatatan gaji, jurnal umum. Laporan (arus kas, laba rugi, utang) menempel di situ karena semuanya berasal dari jurnal.
3. **Pengaturan berisi 4 hal non-teknis**: pengguna + hak akses, kelompok akses, tambah cabang, penyetuju transaksi. Artinya hak akses & approval adalah fitur yang dia anggap inti, bukan tambahan.

## 2. Kertas 2 — 4 role

Transkrip ringkas:

| Role | Menu |
| --- | --- |
| **Manager Operasional** | Dashboard · Jadwal & Shift (jadwal, tukar shift, daftar jadwal) · Presensi (rekap) · Pengguna (tambah staff + leader) · Penilaian Staff |
| **Manager Keuangan** — Cabang A | Buku Besar (a–f) · Kas & Bank (Pembayaran, Penerimaan, Transfer Bank, Rekonsiliasi, Biaya Selisih, Faktur Penerimaan) · Pembelian (Faktur pembelian, Pembayaran pembelian) · Dashboard |
| **Manager Purchasing** — Cabang A | Pembelian (Pesanan Pembelian, Penerimaan Barang) · Persediaan (permintaan, pemindahan, SO, hasil SO, barang/bahan, kategori & satuan, stok minimum) · Dashboard |
| **Staff Operasional** | Shift & Presensi · Faktur Penerimaan · Penerimaan Barang · Persediaan (permintaan, pemindahan, SO, list barang) · SOP · Resep |

Yang penting:

1. **Pembagian tugas clear**: purchasing bikin PO dan terima barang; keuangan yang bikin faktur & bayar. Staf yang mengajukan permintaan dan menerima barang di outlet.
2. **Satu transaksi bisa disentuh 2 role** → butuh status dokumen (draft → disetujui → diterima → dibayar) dan jejak siapa melakukan apa. Persis "Ambil" di Accurate: dokumen lanjutan menarik dokumen sebelumnya, bukan input ulang.
3. **"leader"** muncul di kertas (manager menambah staff + leader) → ada jenjang di dalam staf yang belum ada di sistem kita.
4. Dibanding sistem kita: kita punya `manager` + `division` (operasional/keuangan/purchasing) — **fungsinya mirip** dengan 3 manager di kertas, tapi di UI tidak terlihat sebagai role terpisah. `staf` kita satu jenis, sedangkan kertas memisahkan staff operasional (dan leader).

## 3. Kertas 3 — 5 alur

Transkrip:

```
Judul: Transaksi Arus Kas dan Laba Rugi (Beban dan project)

① Melalui pengajuan permintaan      [Staff, M.Purchasing, Keuangan]
   Permintaan Barang → Pesanan Pembelian → Penerimaan Barang
                                          Faktur Pembelian → Pembayaran Pembelian

② Melalui faktur pembelian          [Staff, Keuangan]
   Penerimaan Barang → Faktur Pembelian → Pembayaran Pembelian

③ Gaji & beban operasional lain (administrasi umum / internet / transportasi /
   alat / sewa / admin / proyek)    [Keuangan]
   Buku Besar → Pencatatan Beban / Pencatatan Gaji → Kas dan Bank → Pembayaran

④ Transaksi hanya arus kas          [Keuangan]
   Buku Besar → Pencatatan Jurnal Umum → Kas dan Bank → Pembayaran

⑤ Penerimaan Uang                   [Staff, Keuangan]
   Faktur Penjualan → Penerimaan → Transfer Bank
```

Cara membacanya:

- **Tiap panah = dokumen baru yang mengambil data dokumen sebelumnya.** Itu sebabnya di Accurate ada tombol `Ambil` / `Ambil Proses` / `Ambil Faktur`.
- **Dua jalur pembelian** (① dan ②) sengaja dipisah: kalau ada pengajuan (perlu persetujuan) vs beli langsung dari faktur (mis. belanja mendesak).
- **③ dan ④ membedakan "beban" dan "jurnal umum"**: beban/gaji dicatat dulu (jadi utang), baru dibayar. Kalau transaksinya cuma perpindahan uang tanpa dokumen beban, pakai jurnal umum.
- **⑤ alur uang masuk**: faktur penjualan (piutang) → penerimaan (piutang lunas) → transfer bank (kalau uangnya dipindah ke rekening lain).

---

## 4. Kosakata klien → arti sebenarnya

| Istilah di kertas/chat | Arti |
| --- | --- |
| **Akun perkiraan** | Daftar kode akuntansi (COA). Klien menyebut contoh: `001 beban listrik`, `002 beban gaji`, `003 beban bahan baku`, `101 bank mandiri`, `102 bank BCA`. Tiap akun punya tipe (kas & bank, piutang, persediaan, utang, modal, pendapatan, beban, …) |
| **Pencatatan beban** | Mencatat pengeluaran **tanpa langsung membayar**: beban diakui, lawannya utang beban. Uang keluar belakangan |
| **Pencatatan gaji** | Sama, khusus gaji: bruto, potongan, gaji dibayarkan; lalu dibayar lewat Kas & Bank |
| **Jurnal umum** | Input manual debit/kredit, dipakai untuk transaksi yang hanya menyentuh arus kas (klien: "untuk membeli/membayar sesuatu yang hanya dicatat di arus kas") |
| **Pembayaran** | Uang keluar dari kas/bank. Bisa mengambil beban/gaji/faktur yang belum dibayar |
| **Penerimaan** | Uang masuk non-penjualan (atau pelunasan piutang, lihat Faktur Penerimaan) |
| **Transfer bank** | Pindah dana antar akun kas/bank (mis. kasir → rekening BCA), bisa ada biaya transfer |
| **Rekonsiliasi + biaya selisih** | Bandingkan mutasi rekening koran dengan catatan kita. Selisih (mis. biaya admin bank yang belum dicatat) dibukukan ke akun "biaya selisih" |
| **Faktur pembelian** | Tagihan dari pemasok → jadi **hutang**. Lunas saat dibayar → jadi pengeluaran |
| **Faktur penerimaan** | Klien pakai untuk uang masuk dari penjualan (Accurate: `Faktur Penjualan` + `Penerimaan Penjualan`) → **piutang** lalu lunas. Istilah ini masih ambigu, perlu dikonfirmasi |
| **Pesanan pembelian (PO)** | Pesanan ke pemasok. Belum ada uang, belum ada barang |
| **Penerimaan barang** | Barang datang. Klien: "ada 2 kemungkinan: merubah stok atau tidak" — di Accurate ditentukan **jenis barang** (Persediaan / Non Persediaan / Jasa) |
| **SO (stock opname)** | Hitung fisik. Ada 2 dokumen: `Perintah Stok Opname` dan `Hasil Stok Opname` |
| **Penyesuaian persediaan (SO)** | Di kertas klien ditulis "Penyesuaian Persediaan (SO)" — di Accurate ini dua hal berbeda: `Penyesuaian Persediaan` (koreksi qty/nilai) dan `Hasil Stok Opname` (hasil hitung fisik) |
| **Kelompok akses** | Bundel hak akses: klien bilang "mengelompokkan ceklist-akses jadi satu kelompok, custom akses biar gampang" |
| **Penyetuju transaksi** | Orang yang harus menyetujui dokumen tertentu sebelum berlaku |
| **Barang stok minimum** | Daftar barang yang stoknya di bawah batas → dasar pengajuan pembelian |

---

## 5. Kenapa klien bilang "cek aja di Accurate"

Karena **kertasnya adalah salinan menu Accurate**, nama per nama:

| Kertas | Accurate |
| --- | --- |
| Akun Perkiraan / Pencatatan Beban / Pencatatan Gaji / Jurnal Umum | `Buku Besar →` menu yang sama persis |
| Pembayaran / Penerimaan / Transfer Bank / Rekonsiliasi / Faktur Penerimaan | `Kas & Bank →` Pembayaran, Penerimaan, Transfer Bank, Rekonsiliasi Bank, Penerimaan Penjualan |
| Pesanan Pembelian / Penerimaan Barang / Faktur Pembelian / Pembayaran Pembelian | `Pembelian →` sama persis |
| Permintaan Barang / Pemindahan / Penyesuaian / Hasil SO / Barang & Jasa / Satuan / Stok Minimum | `Persediaan →` sama persis |
| Kelompok Akses / Pengguna + Hak Akses / Penyetuju Transaksi | `Pengaturan → Akses Grup`, `Pengguna`, `Preferensi → Persetujuan` |

Jadi kalau ada istilah yang tidak jelas, jawabannya bukan tafsiran kita — ada di Accurate. Itu sebabnya gua buatkan data usaha simulasi `takana` (trial s/d 31 Jan 2027) supaya bisa dibandingkan langsung.

---

## 6. Contoh konkret (ini yang bikin paham)

### Kasus: beli bahan baku Rp 1.000.000, dibayar 2 minggu kemudian

**Accurate (double-entry)**

| Langkah | Dokumen | Jurnal yang terbentuk |
| --- | --- | --- |
| 1 | Pesanan Pembelian | (tidak ada jurnal) |
| 2 | Penerimaan Barang | Dr Persediaan 1.000.000 / Cr Barang diterima belum ditagih 1.000.000 |
| 3 | Faktur Pembelian | Dr Barang diterima belum ditagih / Cr **Hutang Usaha** 1.000.000 |
| 4 | Pembayaran Pembelian | Dr Hutang Usaha / Cr **Bank** 1.000.000 |

Hasil: di neraca muncul persediaan +1.000.000 dan utang sempat +1.000.000 lalu 0. Laba tidak terpengaruh (beli bahan bukan beban sampai bahan terpakai).

**Sistem kita sekarang**

| Langkah | Yang tercatat |
| --- | --- |
| 1 | `purchase_requests` (qty, harga, status) → disetujui |
| 2 | `purchases.receive` → `branch_item_stocks` + `stock_movements` naik |
| 3–4 | **tidak ada**. Tidak ada utang, tidak ada jurnal, tidak ada kas keluar kecuali nanti dicatat manual di `cash_transactions` |

Akibatnya: **utang tidak bisa dijawab**, nilai persediaan dalam rupiah tidak terlacak (hanya qty), dan laba dihitung dari kategori kas, bukan dari pendapatan − beban.

### Kasus: gaji Rp 5.000.000

- Accurate: `Pencatatan Gaji` → Dr Beban Gaji / Cr Hutang Gaji. Lalu `Kas & Bank → Pembayaran` → Dr Hutang Gaji / Cr Bank.
- Kita: belum ada modul gaji sama sekali. Paling banter `cash_transactions` keluar kategori "Gaji" — satu sisi saja.

### Kasus: jual kopi Rp 100.000 tunai

- Accurate: `Faktur Penjualan` → Dr Piutang / Cr Pendapatan. `Penerimaan Penjualan` → Dr Bank / Cr Piutang.
- Kita: belum ada penjualan. Tidak ada pendapatan tercatat, jadi laba rugi kita sebenarnya "kas keluar vs kas masuk", bukan laba.

---

## 7. Sistem kita sekarang — apa adanya

**Menu** (`config/menu.php`): Dashboard · Master Data (Cabang, Pengguna, Barang) · Operasional (Jadwal Shift, Jadwal Staf, Persetujuan Tukar Shift, Presensi, Cuti & Izin, Persetujuan Cuti, Rekap Cuti & Presensi, Transaksi Kas, Draft Kas, Arus Kas, Akun Kas, Kategori Pengeluaran, Laba Rugi, Audit 12 Bulan, Stok Cabang, Pergerakan Stok, Pengajuan Pembelian, Transfer Stok, Penilaian Karyawan, SOP & Resep, Log Aktivitas) · Menu Staf · Company Profile · Pengaturan Sistem.

**Model**: `users` (role: admin/manager/staf/admin_compro + `division`), `branches`, `items`, `branch_item_stocks`, `stock_movements`, `stock_usages`, `stock_transfers`, `purchase_requests` + `purchase_decisions`, `cash_accounts`, `expense_categories`, `cash_transactions`, `shifts`, `shift_schedules`, `shift_swap_requests`, `attendances`, `leave_requests`, `leave_balances`, `employee_evaluations`, `sop_documents`, `activity_logs`, `settings`.

**Enam keterbatasan inti**

1. **Kas single-entry.** `cash_transactions` = satu akun + kategori + nominal. Tidak ada sisi lawan (utang/piutang/persediaan/pendapatan).
2. **Tanpa COA.** Yang ada cuma `cash_accounts` (kas/bank) dan `expense_categories` (beban) — tidak ada kode akun, tidak ada tipe akun standar.
3. **Tanpa hutang/piutang.** Tidak ada faktur penjualan/pembelian, jadi tidak ada "terutang", "jatuh tempo", "laporan utang".
4. **Persediaan tanpa nilai.** Hanya qty per cabang + `unit_price` di master barang; tidak ada nilai persediaan/HPP.
5. **Approval berbasis nominal.** `approval_threshold` (default Rp 1.000.000) dipakai di `PurchaseDecisionPolicy` dan `StockTransferPolicy`. Klien minta approval **per jenis dokumen** + penunjukan penyetuju.
6. **Role tetap 4.** Tidak ada kelompok akses custom, tidak ada matriks Aktif/Buat/Ubah/Hapus/Lihat, tidak ada jenjang leader.

---

## 8. Gap per modul

| Modul di kertas | Status kita | Yang perlu dibangun |
| --- | --- | --- |
| Dashboard | Ada (per role) | Tambah ringkasan utang/piutang/kas setelah jurnal ada |
| Pengguna + Hak Akses | Ada (role + policy) | Ganti jadi permission granular / kelompok akses |
| Kelompok Akses | **Tidak ada** | Tabel grup + matriks 7 modul × 5 aksi + salin hak |
| Tambah Cabang | Ada (Master Cabang) | Putuskan: cabang = entitas buku atau filter data |
| Penyetuju Transaksi | Sebagian (ambang nominal) | Setting per dokumen + daftar penyetuju |
| Shift & Presensi | **Ada, sudah matang** | Tambah jenjang leader (kalau perlu) |
| Buku Besar (a–f) | **Tidak ada** | COA + jurnal + pencatatan beban/gaji + laporan dari jurnal |
| Kas & Bank (a–e) | Sebagian (kas masuk/keluar) | Pembayaran & penerimaan berbasis dokumen, transfer antar akun, rekonsiliasi, faktur penerimaan |
| Pembelian (a–d) | Sebagian (pengajuan + terima) | PO, faktur (hutang), pembayaran pembelian |
| Persediaan (a–g) | Sebagian (transfer stok, pemakaian, barang) | Permintaan barang formal, SO (perintah+hasil), kategori/satuan terstruktur, stok minimum |
| Penjualan (⑤) | **Tidak ada** | Faktur penjualan + penerimaan (piutang) |
| SOP & Resep | Ada (dokumen) | Resep sebagai dokumen; kalau mau resep = komposisi bahan, itu modul baru |
| Log Aktivitas | Ada | Tinggal diperluas ke dokumen baru |

---

## 9. Tiga level perubahan (biar tidak kerasa "bongkar total")

- **Level A — tambah dokumen, tanpa ubah inti.** Permintaan barang formal, PO, penerimaan dari PO, SO, kategori/satuan, stok minimum. Tidak butuh akuntansi. Relatif aman.
- **Level B — tambah lapisan akuntansi.** COA + jurnal + dokumen sumber yang menulis jurnal otomatis. Ini yang paling menentukan; semua laporan berubah sumbernya.
- **Level C — ubah model akses & approval.** Kelompok akses + persetujuan per dokumen + jenjang penyetuju. Tidak menyentuh data transaksi, tapi menyentuh hampir semua halaman.

Rekomendasi urutan: **B dulu** (fondasi), lalu A, lalu C — karena A dan C akan menumpang di atas dokumen yang dihasilkan B.

---

## 10. Keputusan yang harus diambil sebelum ngoding

1. **Double-entry: tambah lapisan atau ganti total?**
   Rekomendasi: tambah `accounts` + `journal_entries` + `journal_lines`; `cash_transactions` jadi dokumen sumber yang menulis jurnal otomatis → laporan lama tetap jalan, migrasi bertahap.
2. **Cabang = entitas buku atau filter?**
   Rekomendasi: tetap filter (satu COA, akun kas/bank per cabang dengan kode berbeda: 101-BCA-Pusat, 102-BCA-Cabang A).
3. **COA otomatis (seperti Accurate) atau klien tentukan sendiri?**
4. **Penjualan masuk lingkup sekarang atau nanti?** (kertas menaruh "Faktur Penerimaan" di staff dan "Faktur Penjualan" di alur ⑤, jadi tampaknya perlu)
5. **Approval: per dokumen, atau ambang nominal + penyetuju per cabang?**
6. **Pajak/PPN dan PPh 21 masuk atau tidak?**

---

## 11. Ringkasan sekali baca

- Klien tidak minta "tambah menu"; dia minta **sistem punya pembukuan** supaya bisa menjawab utang, piutang, persediaan, laba.
- Kertas = **daftar menu Accurate** yang dipangkas sesuai 4 role.
- Chat = **aturan akuntansinya** (faktur jadi hutang, jurnal umum untuk arus kas, stok tergantung jenis barang).
- Accurate = **bentuk teknisnya** (tombol Ambil, dokumen berantai, jurnal otomatis, matriks hak akses).
- Kita sudah kuat di **operasional** (presensi, shift, stok, pengajuan pembelian) dan **lemah di pembukuan** (COA, jurnal, hutang/piutang, laporan keuangan).
- Yang paling mahal bukan UI-nya, tapi **keputusan arsitektur double-entry** di poin 10.1.

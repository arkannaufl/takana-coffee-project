# Revisi Sistem Takana Coffee
## Analisis Permintaan Klien & Perbandingan dengan Sistem Sekarang

**Disusun untuk:** diskusi tim
**Sumber:** chat WhatsApp klien (Fatih Hamam), 3 lembar gambar tangan blueprint, screenshot per role, dan penelusuran langsung Accurate Online (data usaha simulasi Takana Coffee)
**Versi:** 31 Desember 2026 — v1
**Status:** bahan diskusi — belum ada keputusan arsitektur
---

## 1. Ringkasan untuk yang belum ikut baca

Sistem kita sekarang adalah **pencatat operasional**: presensi, shift, stok, pengajuan pembelian, kas masuk/keluar satu sisi. Klien minta naik satu tingkat jadi **pembukuan ringan (ERP kecil)** — sistem yang bisa menjawab:

- berapa utang saya ke pemasok,
- berapa piutang saya dari pelanggan,
- berapa nilai persediaan saya sekarang,
- berapa laba bulan ini.

Untuk menunjukkan bentuk yang dia mau, klien menunjuk **Accurate Online** sebagai contoh dan menggambar sendiri struktur menunya (3 lembar kertas). Jadi tiga sumber itu satu permintaan yang sama, dilihat dari tiga sudut:

| Sumber | Isi | Fungsinya |
| --- | --- | --- |
| Chat WhatsApp | Arti istilah + aturan main | Menjelaskan **maksud** menu |
| 3 lembar kertas | Struktur menu per role + 5 alur | Menentukan **siapa boleh apa** dan **urutan dokumen** |
| Accurate Online | Aplikasi nyata yang ditiru | Menentukan **bentuk teknis** (field, tombol Ambil, aturan jurnal) |

**Kesimpulan singkat:** yang mahal bukan UI-nya, tapi keputusan apakah kita menambah lapisan akuntansi (double-entry) di atas data yang sudah ada, atau mengganti total. Semua modul lain bergantung ke keputusan itu.

---

## 2. Transkrip blueprint (apa adanya)

### 2.1 Lembar 1 — ADMIN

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

Tiga hal yang perlu dibaca dari sini:

1. **"Cabang A" adalah wadah menu, bukan filter.** Klien membayangkan tiap cabang punya Buku Besar, Kas & Bank, Pembelian, dan Persediaan sendiri.
2. **Buku Besar bukan laporan, tapi tempat input.** Akun perkiraan, pencatatan beban, pencatatan gaji, jurnal umum ada di situ; laporan (arus kas, laba rugi, utang) menempel karena semuanya lahir dari jurnal.
3. **Pengaturan berisi empat hal non-teknis:** pengguna + hak akses, kelompok akses, tambah cabang, penyetuju transaksi. Akses & approval dia anggap fitur inti, bukan tambahan.

### 2.2 Lembar 2 — 4 role

| Role | Menu |
| --- | --- |
| **Manager Operasional** | Dashboard · Jadwal & Shift (jadwal, tukar shift, daftar jadwal) · Presensi (rekap) · Pengguna (tambah staff + leader) · Penilaian Staff |
| **Manager Keuangan** — Cabang A | Buku Besar (a–f) · Kas & Bank (Pembayaran, Penerimaan, Transfer Bank, Rekonsiliasi, Biaya Selisih, Faktur Penerimaan) · Pembelian (Faktur pembelian, Pembayaran pembelian) · Dashboard |
| **Manager Purchasing** — Cabang A | Pembelian (Pesanan Pembelian, Penerimaan Barang) · Persediaan (permintaan, pemindahan, SO, hasil SO, barang/bahan, kategori & satuan, stok minimum) · Dashboard |
| **Staff Operasional** | Shift & Presensi (presensi, jadwal, tukar shift) · Faktur Penerimaan · Penerimaan Barang · Persediaan (permintaan, pemindahan, SO, list barang) · SOP · Resep |

Yang perlu dibaca:

1. **Pembagian tugas tegas:** purchasing bikin PO dan terima barang; keuangan bikin faktur dan bayar; staf mengajukan permintaan dan menerima barang di outlet.
2. **Satu transaksi disentuh dua role** → butuh status dokumen dan jejak siapa melakukan apa. Inilah alasan Accurate punya tombol **Ambil** (dokumen lanjutan menarik dokumen sebelumnya, bukan input ulang).
3. **"leader"** muncul di lembar ini (manager menambah staff + leader) → ada jenjang di dalam staf yang belum ada di sistem kita.
4. Dibanding kita: kita punya `manager` + `division` (operasional/keuangan/purchasing). Fungsinya mirip dengan tiga manager di kertas, tapi tidak tampil sebagai role terpisah.

### 2.3 Lembar 3 — 5 alur transaksi

```
Judul: Transaksi Arus Kas dan Laba Rugi (Beban dan project)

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

Cara membacanya:

- **Tiap panah = dokumen baru yang mengambil data dokumen sebelumnya.**
- **Dua jalur pembelian (① dan ②) sengaja dipisah:** ada pengajuan (perlu persetujuan) vs beli langsung dari faktur (belanja mendesak).
- **③ dan ④ membedakan "beban" dan "jurnal umum":** beban/gaji dicatat dulu (jadi utang) lalu dibayar; kalau transaksinya cuma perpindahan uang tanpa dokumen beban, pakai jurnal umum.
- **⑤ alur uang masuk:** faktur penjualan (piutang) → penerimaan (piutang lunas) → transfer bank kalau uangnya dipindah rekening.

---

## 3. Apa yang klien katakan di chat (poin yang mengikat)

- **Kelompok akses:** *"buat mengelompokkan ceklist2 akses jadi satu kelompok. Custom akses lah gampangnya."*
- **Akun perkiraan:** *"itu buat bikin kode akuntansi, misal bikin kode 001 beban listrik, 002 beban gaji, 003 beban bahan baku, 101 bank mandiri, 102 bank BCA, dst."*
- **Alur beban:** *"Pencatatan beban itu salah satu untuk mencatat pengeluaran, pencatatan gaji itu khusus buat catat gaji. Setelah dicatat baru di bayar di menu pembayaran di menu kas dan bank."*
- **Transfer bank:** *"untuk transfer setiap dana dari satu akun keuangan ke akun lainnya."*
- **Faktur pembelian:** *"pencatatan, keduanya tercatat sebagai hutang. Jika sudah dibayar, hutangnya lunas dan dicatat sebagai pengeluaran."*
- **Faktur pemasukan:** *"tercatat sebagai piutang atau (-utang). Jika sudah diterima, maka piutangnya sudah lunas dan dicatat sebagai pemasukan."*
- **Penerimaan barang:** *"Setiap ada penerimaan barang maka ada 2 kemungkinan. Bisa merubah stok … atau tidak merubah stok."*
- **Jurnal umum:** *"digunakan untuk membeli/membayar sesuatu yang hanya dicatat di arus kas."*
- **Alasan fleksibilitas:** *"biar gampang aja nanti bila mau ganti flow kerja. Jadi lebih gampang modif alur kerja dan kasih jobdesk."*
- **Rujukan:** *"coba cek accurate. Di situ video penjelasannya."*

---

## 4. Kosakata klien → arti sebenarnya

| Istilah di kertas/chat | Arti |
| --- | --- |
| **Akun perkiraan** | Daftar kode akuntansi (COA). Tiap akun punya tipe: kas & bank, piutang, persediaan, aset tetap, utang, modal, pendapatan, beban, dst. |
| **Pencatatan beban** | Mengakui beban **tanpa langsung membayar**: beban naik, lawannya utang beban. Uang keluar belakangan |
| **Pencatatan gaji** | Sama, khusus gaji: pendapatan bruto, potongan, gaji dibayarkan; dibayar lewat Kas & Bank |
| **Jurnal umum** | Input manual debit/kredit untuk transaksi yang hanya menyentuh arus kas |
| **Pembayaran** | Uang keluar dari kas/bank; bisa mengambil beban/gaji/faktur yang belum dibayar |
| **Penerimaan** | Uang masuk; bisa penerimaan non-penjualan atau pelunasan piutang |
| **Transfer bank** | Pindah dana antar akun kas/bank (mis. kasir → rekening BCA), bisa ada biaya transfer |
| **Rekonsiliasi + biaya selisih** | Bandingkan mutasi rekening koran dengan catatan kita; selisih (mis. biaya admin bank) dibukukan ke akun biaya selisih |
| **Faktur pembelian** | Tagihan pemasok → jadi **hutang**; lunas saat dibayar → jadi pengeluaran |
| **Faktur penerimaan** | Klien pakai untuk uang masuk dari penjualan (Accurate: Faktur Penjualan + Penerimaan Penjualan) → **piutang** lalu lunas. Istilah masih ambigu, perlu dikonfirmasi |
| **Pesanan pembelian (PO)** | Pesanan ke pemasok. Belum ada uang, belum ada barang |
| **Penerimaan barang** | Barang datang; menentukan stok atau tidak tergantung jenis barang |
| **SO (stock opname)** | Hitung fisik. Di Accurate ada dua dokumen: Perintah Stok Opname dan Hasil Stok Opname |
| **Kelompok akses** | Bundel hak akses (checklist) yang bisa dipakai banyak pengguna |
| **Penyetuju transaksi** | Orang yang harus menyetujui dokumen tertentu sebelum berlaku |
| **Barang stok minimum** | Daftar barang di bawah batas stok → dasar pengajuan pembelian |

---

## 5. Kenapa "cek aja di Accurate": kertasnya salinan menu Accurate

| Kertas | Accurate (terverifikasi langsung) |
| --- | --- |
| Akun Perkiraan · Pencatatan Beban · Pencatatan Gaji · Jurnal Umum | `Buku Besar →` menu dengan nama sama |
| Pembayaran · Penerimaan · Transfer Bank · Rekonsiliasi · Faktur Penerimaan | `Kas & Bank →` Pembayaran, Penerimaan, Transfer Bank, Rekonsiliasi Bank, Penerimaan Penjualan |
| Pesanan Pembelian · Penerimaan Barang · Faktur Pembelian · Pembayaran Pembelian | `Pembelian →` sama persis |
| Permintaan Barang · Pemindahan · Penyesuaian · Hasil SO · Barang & Jasa · Satuan · Stok Minimum | `Persediaan →` sama persis |
| Kelompok Akses · Pengguna + Hak Akses · Penyetuju Transaksi | `Pengaturan → Akses Grup`, `Pengguna`, `Preferensi → Persetujuan` |

Kalau ada istilah yang tidak jelas, jawabannya bukan tafsiran kita — ada di Accurate. Karena itu gua buatkan data usaha simulasi (lihat bagian 6).

---

## 6. Mekanik Accurate (hasil penelusuran langsung)

Data usaha simulasi yang dibuat: **Takana Coffee** (alias `takana`), RETAILER, Food & Drink, 11–50 karyawan, mulai data 01/12/2026, HPP rata-rata, COA otomatis, trial s/d 31 Januari 2027.

Temuan yang mengikat desain:

1. **Semua transaksi berujung ke jurnal double-entry.** Jurnal Umum punya Total Debit vs Total Credit dan tidak bisa disimpan bila tidak balance.
2. **Dokumen berantai lewat tombol Ambil** (`Ambil`, `Ambil Proses`, `Ambil Faktur`):
   - Pembelian: Pesanan Pembelian → Penerimaan Barang → Faktur Pembelian → Pembayaran Pembelian.
   - Penjualan: Faktur Penjualan → Penerimaan Penjualan.
3. **Catat ≠ bayar.** Pencatatan Beban punya toggle **Hutang Beban**; uang keluar terjadi di Kas & Bank → Pembayaran yang menarik beban/gaji belum dibayar.
4. **Kas & Bank empat pintu:** Pembayaran, Penerimaan, Transfer Bank (Dari Kas/Bank → Nilai Transfer → Ke Kas/Bank), Rekonsiliasi Bank (pilih bank + rentang tanggal → kolom REKENING BANK vs JURNAL ACCURATE → Refresh). Tipe kas/bank: Bank, Deposito Bank, Kas & Bank, Kas Kecil, Nomor Bukti Kas/Bank, Setara Kas.
5. **Stok ditentukan jenis barang, bukan dokumen.** `Barang & Jasa → Jenis Barang`: Persediaan / Non Persediaan / Jasa / Grup. Penerimaan Barang tidak punya saklar stok. Ini jawaban langsung untuk pertanyaan klien.
6. **Persetujuan per jenis dokumen.** `Preferensi → Persetujuan` berisi centang per dokumen (Penawaran/Pesanan/Pengiriman/Faktur/Penerimaan/Retur Penjualan, dst.) dalam tab Penjualan, Pembelian, Persediaan, Lainnya. Ada juga menu Penyetuju Transaksi.
7. **Hak akses = matriks.** `Pengaturan → Akses Grup`: tab Umum (nama grup, Pembatasan Akses: ikut preferensi / terbatas waktu, daftar pengguna) dan tab Hak Akses: modul (Perusahaan, Buku Besar, Kas/Bank, Penjualan, Pembelian, Persediaan, Aset Tetap, Target, Kalender, Widget, Laporan) × 5 kolom (**Aktif, Buat, Ubah, Hapus, Lihat**), plus Akses Menu per menu, Akses Lainnya, dan Salin Hak.
8. **Pembelian punya 4 dokumen, bukan 1.** Pembayaran Pembelian punya tabel faktur (No. Faktur, Tgl Faktur, Total Faktur, Terutang, Bayar, Diskon) → satu pembayaran bisa melunasi beberapa faktur.

---

## 7. Contoh konkret (paling cepat untuk memahami)

### 7.1 Beli bahan Rp 1.000.000, dibayar 2 minggu kemudian

**Accurate:**

| Langkah | Dokumen | Jurnal yang terbentuk |
| --- | --- | --- |
| 1 | Pesanan Pembelian | tidak ada |
| 2 | Penerimaan Barang | Dr Persediaan / Cr Barang diterima belum ditagih |
| 3 | Faktur Pembelian | Dr Barang diterima belum ditagih / Cr **Hutang Usaha** |
| 4 | Pembayaran Pembelian | Dr Hutang Usaha / Cr **Bank** |

Hasil: persediaan +1.000.000, utang sempat +1.000.000 lalu nol, laba tidak terpengaruh (beli bahan bukan beban sampai bahan terpakai).

**Sistem kita sekarang:**

| Langkah | Yang tercatat |
| --- | --- |
| 1 | `purchase_requests` (qty, harga, status) → disetujui |
| 2 | `purchases.receive` → `branch_item_stocks` + `stock_movements` naik |
| 3–4 | tidak ada utang, tidak ada jurnal, tidak ada kas keluar (kecuali dicatat manual di `cash_transactions`) |

Akibat: utang tidak bisa dijawab, nilai persediaan dalam rupiah tidak terlacak (hanya qty), laba dihitung dari kategori kas.

### 7.2 Gaji Rp 5.000.000

- Accurate: Pencatatan Gaji → Dr Beban Gaji / Cr Hutang Gaji; lalu Pembayaran → Dr Hutang Gaji / Cr Bank.
- Kita: belum ada modul gaji. Paling jauh satu baris `cash_transactions` keluar kategori "Gaji".

### 7.3 Jual kopi Rp 100.000 tunai

- Accurate: Faktur Penjualan → Dr Piutang / Cr Pendapatan; Penerimaan Penjualan → Dr Bank / Cr Piutang.
- Kita: belum ada penjualan sama sekali, jadi laba rugi kita sebenarnya "kas masuk vs kas keluar", bukan laba.

---

## 8. Sistem kita sekarang — apa adanya

**Menu** (`config/menu.php`): Dashboard · Master Data (Cabang, Pengguna, Barang) · Operasional (Jadwal Shift, Jadwal Staf, Persetujuan Tukar Shift, Presensi, Cuti & Izin, Persetujuan Cuti, Rekap Cuti & Presensi, Transaksi Kas, Draft Kas, Arus Kas, Akun Kas, Kategori Pengeluaran, Laba Rugi, Audit 12 Bulan, Stok Cabang, Pergerakan Stok, Pengajuan Pembelian, Transfer Stok, Penilaian Karyawan, SOP & Resep, Log Aktivitas) · Menu Staf · Company Profile · Pengaturan Sistem.

**Tabel utama:** `users` (role admin/manager/staf/admin_compro + division), `branches`, `items`, `branch_item_stocks`, `stock_movements`, `stock_usages`, `stock_transfers`, `purchase_requests` + `purchase_decisions`, `cash_accounts`, `expense_categories`, `cash_transactions`, `shifts`, `shift_schedules`, `shift_swap_requests`, `attendances`, `leave_requests`, `leave_balances`, `employee_evaluations`, `sop_documents`, `activity_logs`, `settings`.

**Enam keterbatasan inti:**

1. **Kas single-entry.** `cash_transactions` = satu akun + kategori + nominal; tidak ada sisi lawan.
2. **Tanpa COA.** Hanya `cash_accounts` dan `expense_categories`; tidak ada kode akun dan tipe akun standar.
3. **Tanpa hutang/piutang.** Tidak ada faktur penjualan/pembelian → tidak ada terutang, jatuh tempo, laporan utang.
4. **Persediaan tanpa nilai.** Hanya qty per cabang + `unit_price` di master; tidak ada nilai persediaan/HPP.
5. **Approval berbasis nominal.** `approval_threshold` (default Rp 1.000.000) di `PurchaseDecisionPolicy` dan `StockTransferPolicy`; bukan per jenis dokumen.
6. **Role tetap 4.** Tidak ada kelompok akses custom, matriks 5 aksi, atau jenjang leader.

---

## 9. Gap per modul

| Modul di kertas | Status kita | Yang perlu dibangun |
| --- | --- | --- |
| Dashboard | Ada per role | Ringkasan utang/piutang/kas setelah jurnal ada |
| Pengguna + Hak Akses | Ada (role + policy) | Permission granular / kelompok akses |
| Kelompok Akses | **Tidak ada** | Tabel grup + matriks modul × 5 aksi + salin hak |
| Tambah Cabang | Ada Master Cabang | Putuskan: cabang = entitas buku atau filter data |
| Penyetuju Transaksi | Sebagian (ambang nominal) | Setting per dokumen + daftar penyetuju |
| Shift & Presensi | **Ada, sudah matang** | Jenjang leader (kalau perlu) |
| Buku Besar (a–f) | **Tidak ada** | COA + jurnal + pencatatan beban/gaji + laporan dari jurnal |
| Kas & Bank (a–e) | Sebagian (kas masuk/keluar) | Pembayaran/penerimaan berbasis dokumen, transfer antar akun, rekonsiliasi, faktur penerimaan |
| Pembelian (a–d) | Sebagian (pengajuan + terima) | PO, faktur (hutang), pembayaran pembelian |
| Persediaan (a–g) | Sebagian (transfer stok, pemakaian, barang) | Permintaan barang formal, SO (perintah+hasil), kategori/satuan terstruktur, stok minimum |
| Penjualan (alur ⑤) | **Tidak ada** | Faktur penjualan + penerimaan (piutang) |
| SOP & Resep | Ada (dokumen) | Resep sebagai dokumen; kalau resep = komposisi bahan, itu modul baru |
| Log Aktivitas | Ada | Perluas ke dokumen baru |

---

## 10. Tiga level perubahan

- **Level A — tambah dokumen, tanpa ubah inti.** Permintaan barang formal, PO, penerimaan dari PO, SO, kategori/satuan, stok minimum. Tidak butuh akuntansi.
- **Level B — lapisan akuntansi.** COA + jurnal + dokumen sumber yang menulis jurnal otomatis. Paling menentukan; sumber laporan berubah.
- **Level C — model akses & approval.** Kelompok akses + persetujuan per dokumen + jenjang penyetuju. Tidak menyentuh data transaksi, tapi menyentuh hampir semua halaman.

Urutan yang disarankan: **B dulu**, lalu **A**, lalu **C**, karena A dan C menumpang di atas dokumen yang dihasilkan B.

---

## 11. Keputusan yang perlu didiskusikan

| # | Pertanyaan | Opsi | Rekomendasi |
| --- | --- | --- | --- |
| 1 | Double-entry ditempel atau diganti total? | (a) tambah `accounts` + `journal_entries` + `journal_lines`, `cash_transactions` jadi dokumen sumber yang menulis jurnal otomatis; (b) ganti total ke jurnal, tulis ulang semua laporan | **(a)** — laporan lama tetap jalan, migrasi bertahap |
| 2 | Cabang = entitas buku atau filter data? | (a) satu COA, akun kas/bank per cabang dengan kode berbeda (101-BCA-Pusat, 102-BCA-Cabang A); (b) tiap cabang buku terpisah | **(a)** — sesuai struktur kita sekarang |
| 3 | COA otomatis atau manual? | (a) generate bagan standar seperti Accurate lalu bisa diedit; (b) klien menentukan sendiri | (a), dengan hasil bisa diedit |
| 4 | Penjualan masuk lingkup sekarang atau nanti? | ya / nanti | Perlu klarifikasi — kertas menaruh "Faktur Penerimaan" di staff dan alur ⑤, jadi tampaknya perlu |
| 5 | Approval model | (a) per jenis dokumen seperti Accurate; (b) tetap ambang nominal + penyetuju per cabang | (a) + opsi ambang nominal |
| 6 | Pajak (PPN) dan PPh 21 | masuk / tidak | Klarifikasi — memengaruhi desain faktur dan gaji |

### Pertanyaan tambahan untuk klien

1. "Faktur Penerimaan" itu maksudnya Penerimaan Penjualan (uang masuk dari pelanggan) atau dokumen lain?
2. Leader itu jenjang wewenang (bisa approve) atau hanya penamaan jabatan?
3. Rekonsiliasi bank: unggah rekening koran (CSV/Excel) atau input manual?
4. Kalau ada beberapa cabang, laporan keuangan digabung atau per cabang?

---

## 12. Ringkasan sekali baca

- Klien tidak minta "tambah menu"; dia minta **sistem punya pembukuan** supaya bisa menjawab utang, piutang, persediaan, laba.
- Kertas = **daftar menu Accurate** yang dipangkas sesuai 4 role.
- Chat = **aturan akuntansinya** (faktur jadi hutang, jurnal umum untuk arus kas, stok tergantung jenis barang).
- Accurate = **bentuk teknisnya** (tombol Ambil, dokumen berantai, jurnal otomatis, matriks hak akses).
- Kita kuat di **operasional** (presensi, shift, stok, pengajuan pembelian), lemah di **pembukuan** (COA, jurnal, hutang/piutang, laporan keuangan).
- Prioritas keputusan: **poin 11.1 (double-entry)**. Semua sisanya mengikuti.
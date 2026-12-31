# Ceklis Konfirmasi Sebelum Planning Teknis

Status: `[ ]` belum, `[x]` sudah dijawab, `[-]` tidak berlaku.
Update kolom "Jawaban" saat klien/tim menjawab, supaya dokumen ini bisa dipakai sebagai risalah.

---

## A. Ke klien (blocking)

| # | Pertanyaan | Kenapa penting | Jawaban | Status |
| --- | --- | --- | --- | --- |
| A1 | "Faktur Penerimaan" itu apa — bukti terima uang dari pelanggan, atau faktur penjualannya? | Menentukan modul penjualan/piutang masuk fase 1 atau tidak | | [ ] |
| A2 | Selisih rekonsiliasi bank dibukukan ke akun apa; input manual atau otomatis? Rekonsiliasi pakai unggah rekening koran atau ketik manual? | Menentukan desain fitur rekonsiliasi; Accurate tidak punya field ini | | [ ] |
| A3 | Menu "Penerimaan" dipakai untuk apa saja (pelunasan piutang, setoran modal, pinjaman, lain-lain)? | Menentukan jenis dokumen uang masuk | | [ ] |
| A4 | Kelompok akses dikelompokkan berdasarkan apa; custom hak akses hanya untuk staf & leader atau semua? | Menentukan model permission (role statis vs grup) | | [ ] |
| A5 | Siapa penyetuju tiap dokumen (nama/jabatan), dan dokumen mana yang wajib approve? | Mengganti ambang nominal Rp 1 jt jadi approval per dokumen | | [ ] |
| A6 | Akun perkiraan dibuat klien sendiri atau pakai COA standar yang digenerate lalu diedit? Laporan wajib per akun atau cukup kategori? | Menentukan seeding COA & bentuk laporan | | [ ] |
| A7 | "Leader" punya wewenang menyetujui atau hanya label jabatan? | Menentukan perlu hierarki user atau tidak | | [ ] |
| A8 | Buku terpisah per cabang, atau satu buku dengan akun kas/bank per cabang? | Menentukan struktur data inti | | [ ] |
| A9 | Penjualan masuk tahap 1 atau nanti? Kalau masuk, butuh daftar menu + harga jual per cabang | Menentukan besar fase 1 | | [ ] |
| A10 | PPN dan PPh 21 dipakai atau tidak? | Memengaruhi desain faktur & gaji | | [ ] |
| A11 | Format nomor dokumen yang dipakai sekarang (mis. PR/2027/001) | Supaya kode sistem tidak bentrok dengan kebiasaan mereka | | [ ] |
| A12 | Data awal saat mulai: saldo kas/bank per cabang + tanggal, stok awal + harga, daftar pemasok & pelanggan. Data lama dibawa atau mulai bersih? | Menentukan migrasi & cut-off | | [ ] |
| A13 | File Excel keuangan/operasional/purchasing (diminta ke bagian operasional) | Acuan kolom laporan yang benar-benar dipakai | | [ ] |

## B. Keputusan internal (Arkan + tim)

| # | Keputusan | Opsi | Rekomendasi | Status |
| --- | --- | --- | --- | --- |
| B1 | Model akuntansi | (a) tempel: `accounts` + `journal_entries` + `journal_lines`, `cash_transactions` jadi dokumen sumber yang menulis jurnal; (b) ganti total ke jurnal | (a) | [ ] |
| B2 | Cabang | (a) filter data, satu COA, akun kas per cabang berkode; (b) entitas buku per cabang | (a) | [ ] |
| B3 | Nilai persediaan | (a) tetap qty + `unit_price`; (b) HPP rata-rata seperti Accurate | (b) menyusul, (a) untuk fase 1 | [ ] |
| B4 | Urutan fase | (a) akuntansi dulu; (b) dokumen (PO/SO/kategori) dulu | (a) | [ ] |
| B5 | Laba rugi lama (kas) | (a) dipertahankan sebagai laporan arus kas; (b) diganti laporan jurnal | (a) | [ ] |
| B6 | `admin_compro` | (a) tetap; (b) dilebur | (a) | [ ] |

## C. Verifikasi teknis (bisa jalan tanpa klien)

| # | Kegiatan | Hasil | Status |
| --- | --- | --- | --- |
| C1 | Buat 1 siklus di Accurate: PO → Penerimaan Barang → Faktur Pembelian → Pembayaran; rekam jurnal, akun, format nomor | membuktikan/mengoreksi 4 asumsi di §12 dokumen analisis | [ ] |
| C2 | Uji Penerimaan Barang dengan jenis barang **Non Persediaan** | memastikan stok & jurnal berbeda sesuai jenis barang | [ ] |
| C3 | Cek `Rekening Koran`: bisa impor CSV/Excel mutasi bank? | menentukan desain rekonsiliasi | [ ] |
| C4 | Cek alur persetujuan: siapa bisa approve, ada notifikasi? | menentukan desain approval | [ ] |
| C5 | Cek Akses Grup bisa dibatasi per cabang | menentukan apakah permission perlu dimensi cabang | [ ] |

---

## Urutan kerja yang diusulkan

1. Kirim pesan WhatsApp (lihat `docs/pesan-wa-fatih.md`), tunggu A1–A4 + A13.
2. Sambil menunggu: kerjakan C1–C2.
3. Setelah A1–A4 masuk: putuskan B1 + B4, tulis dokumen skema teknis (COA, jurnal, titik posting).
4. Setelah file Excel masuk: finalkan bentuk laporan.
5. Baru implementasi.

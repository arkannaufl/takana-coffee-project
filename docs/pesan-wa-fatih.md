# Pesan WhatsApp ke Fatih (siap kirim)

Tujuan: dapat jawaban yang mengunci planning, tanpa istilah teknis. Kirim sebagai satu pesan; kalau Fatih lebih suka dicicil, pakai blok 1 dulu.

---

## Versi lengkap (satu pesan)

Assalamualaikum Fatih, gua udah baca ulang semua yang lu kirim (chat, 3 gambar, sama Accurate "takana"), dan udah gua susun jadi 1 dokumen. Sebelum masuk coding, ada beberapa hal yang harus jelas dulu biar ga salah bangun. Mohon dijawab ya, monggo sambil santai:

**Yang paling penting (ini nentuin arah):**

1. **"Faktur Penerimaan"** yang di kertas itu maksudnya apa? Bukti terima uang dari pelanggan (nota lunas), atau faktur penjualannya? Di Accurate ga ada menu dengan nama itu, yang ada "Faktur Penjualan" sama "Penerimaan Penjualan" — jadi gua mau pastiin maksudnya yang mana.

2. **Rekonsiliasi + Biaya Selisih**: selisih waktu cocokin mutasi bank itu dicatat ke akun apa? Terus ngisi rekonsiliasinya manual atau upload file rekening koran dari bank?

3. **Menu "Penerimaan"** (di Kas & Bank) dipakai buat apa aja? Cuma buat pelunasan piutang, atau juga setoran modal, pinjaman, lain-lain?

4. **Kelompok Akses**: dikelompokin berdasarkan apa? (jabatan / divisi / cabang). Dan hak akses yang bisa di-custom itu cuma buat staf sama leader, atau semua termasuk manager?

5. **Penyetuju Transaksi**: siapa yang jadi penyetuju tiap dokumen (nama/jabatan), dan dokumen mana aja yang wajib disetujui dulu sebelum lanjut? Di Accurate persetujuan diatur per jenis dokumen, bukan per nominal.

**Yang menyusul tapi perlu:**

6. **Akun perkiraan** mau dibikin sendiri sama tim lu, atau gua generate standar dulu terus tinggal diedit? Laporan wajib per akun atau cukup per kategori?

7. **Leader** itu punya wewenang nyetujuin, atau cuma nama jabatan?

8. **Cabang**: mau bukunya dipisah per cabang, atau satu buku tapi akun kas/bank dipisah per cabang?

9. **Penjualan** masuk tahap pertama atau nanti? Kalau masuk, gua butuh daftar menu + harga jual per cabang.

10. **Pajak**: PPN & PPh 21 dipakai ga?

11. **Nomor dokumen** yang sekarang dipakai formatnya gimana? (misal PR/2027/001) Biar sistem ga bikin format baru yang bikin bingung.

12. **Data awal** waktu mulai: saldo kas/bank tiap cabang + tanggalnya, stok awal + harga, daftar pemasok & pelanggan. Data yang udah ada di sistem sekarang dibawa atau mulai bersih?

13. **File Excel** keuangan, operasional, purchasing — kalau udah dapat dari bagian operasional, kirim ya. Itu yang paling nentuin bentuk laporannya, biar ga gua ngarang kolom.

Kalau ada yang lebih enak dijelasin lewat gambar atau contoh, kirim aja. Gua tunggu, ga buru-buru. Makasih Fatih 🙏

---

## Versi pendek (kalau mau dicicil — kirim blok ini dulu)

Fatih, sebelum gua mulai coding, 5 hal ini wajib jelas dulu ya:

1. "Faktur Penerimaan" maksudnya bukti terima uang dari pelanggan, atau faktur penjualannya? (di Accurate ga ada nama menu itu)
2. Rekonsiliasi bank: selisihnya dicatat ke akun apa, dan ngisinya manual atau upload rekening koran?
3. Menu "Penerimaan" dipakai buat apa aja selain pelunasan piutang?
4. Kelompok akses dikelompokin berdasarkan apa, dan yang bisa di-custom cuma staf & leader?
5. Siapa penyetuju tiap dokumen, dan dokumen mana yang wajib disetujui dulu?

Sisanya (akun perkiraan, leader, cabang, penjualan, pajak, nomor dokumen, data awal, file Excel) nyusul ya, gua kirim daftarnya.

---

## Catatan buat Arkan

- A1 (Faktur Penerimaan) dan A2 (biaya selisih) paling menentukan; jangan mulai desain modul penjualan/rekonsiliasi sebelum dua ini jelas.
- Kalau Fatih jawab "cek Accurate aja" lagi, berarti dia tidak tahu detailnya — eskalasi ke om-nya lewat pertemuan langsung, atau minta file Excel sebagai pengganti jawaban.
- Pertanyaan 8 (cabang) dan 12 (data awal) biasanya baru bisa dijawab setelah lihat sistem yang jalan; siapkan demo singkat biar cepat.

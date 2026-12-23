# Rencana Porting UI — dummy (`takana-demo-ui`) → Laravel (`takana-coffee-project`)

Tanggal: 24 Desember 2026
Dasar: PRD v1.1 §4, §7, §8.1, "UI Porting (lanjutan)" §8.375–395 + audit visual 24 Des (screenshot 1280px & 390px).

---

## 1. Kondisi nyata hari ini

### 1.1 Dua repo, dua peran

| | `takana-demo-ui` | `takana-coffee-project` |
|---|---|---|
| Isi | TailAdmin + brand Takana | aplikasi Laravel jalan |
| Halaman | 42 HTML (24 halaman produk, 18 sisa boilerplate TailAdmin) | 71 Blade |
| Partial | 131 HTML | 8 partial + 6 komponen `x-ui` |
| JS | 14.414 baris (fake DB `localStorage` + i18n `$t()`) | Alpine + `app.js` ± 90 baris |
| Warna | `--color-brand-*` / `--color-coffee-*` | **sama** (sudah disalin ke `resources/css/app.css`) |

Artinya: **token desain sudah setara; yang belum setara adalah markup dan interaksinya.**

### 1.2 Yang sudah selesai (jangan diutak-atik)

Shell aplikasi sudah hasil porting penuh dan rapi: `layouts/app.blade.php` (sidebar gelap, header, toggle tema, notifikasi, dropdown profil), `auth/login`, `profile`, master data (cabang/pengguna/barang), seluruh halaman kas (akun, kategori, transaksi, draft, arus kas, laba rugi), audit 12 bulan, penilaian (sebagian), SOP, log aktivitas.

### 1.3 Yang masih kerangka (bukti visual 24 Des)

| Halaman | Temuan |
|---|---|
| `attendance/index` | Satu kartu, satu baris teks "Presensi 2026-12-29: Cuti", 80% layar kosong |
| `attendance/check-in` (390px) | Form satu kolom; input selfie = kontrol native "Choose File / No file chosen" (Inggris, tinggi ~20px); tanpa jam, shift, status GPS, preview kamera |
| `purchases/show` | Tabel HTML mentah (header = body, qty & uang rata kiri, `5,000` vs `Rp 15.000`), tanpa badge status, tanpa tombol Setujui/Tolak, catatan tanpa label |
| `dashboards/admin` | Hanya 3 tile kas + 4 kartu jumlah user; tanpa grafik, tanpa tabel, tanpa antrean persetujuan |
| `dashboards/manager`, `dashboards/staff` | Dua baris teks |
| `leaves/*`, `shift-swaps/*`, `stock*`, `transfers/*`, `evaluations/*` | Pola sama: `<table class="w-full">` + `px-3 py-2`, tanpa komponen |

### 1.4 Cacat sistemik yang ketemu saat audit

1. **Kontras tombol utama gagal WCAG AA.** 54 file memakai `bg-brand-300` (`#c49a72`) + teks putih = ±2,2:1. Demo sendiri memakai `bg-brand-500`/`brand-600` (157 + 90 kemunculan) untuk tombol.
2. **Tidak ada lapisan komponen.** Setiap halaman menulis ulang `rounded-lg bg-brand-300 px-4 py-2 text-sm text-white` (33×), `px-3 py-2` (27×). Karena itu perbaikan satu hal harus disentuh 54 file.
3. **`localStorage` dipakai untuk tema** (`layouts/app.blade.php` baris 11 + `app.js`), melanggar aturan proyek: UI tanpa `localStorage`.
4. **PRD §8.1 mengklaim porting presensi/cuti/stok "sudah jalan"** — tidak sesuai bukti. Baris status itu perlu dikoreksi supaya dokumen tidak menipu.

---

## 2. Keputusan arsitektur (ini yang menentukan aman atau tidak)

**A1. Demo adalah sumber markup & perilaku UX, bukan sumber logika.**
14.414 baris JS demo berisi fake database (`localStorage`) dan i18n. Yang diporting: struktur HTML, kelas Tailwind, state kamera/timer/modal. Yang **tidak** diporting: `*-records.js`, `demo-auth.js`, `i18n.js`, `table-data.js`, seluruh akses `localStorage`.

**A2. Satu lapisan komponen Blade wajib ada sebelum menyentuh halaman.**
`x-ui.button`, `x-ui.card`, `x-ui.table` (+ `thead`/`th`/`td`), `x-ui.badge`, `x-ui.empty`, `x-ui.field`, `x-ui.file-camera`. Halaman tidak boleh lagi menulis kelas tombol/tabel sendiri. Tanpa ini, porting = menulis ulang kode yang sama 24 kali.

**A3. Data tetap server-rendered; Alpine hanya untuk state UI.**
Alpine boleh: buka/tutup modal, dropdown, kamera (`getUserMedia`), hitung mundur jendela check-in, filter client-side. Alpine **tidak** boleh: memegang data master, menyimpan apa pun ke `localStorage`, atau memanggil endpoint baru.

**A4. Porting tidak boleh mengubah backend.**
Tidak ada route/controller/policy baru. Kalau markup butuh data tambahan (mis. `shift` untuk panel presensi), tambahkan variabel di controller yang sama dan pastikan test modul itu tetap hijau.

**A5. Kontrak anti-regresi per halaman.**
Sebelum porting: catat daftar elemen fungsional (semua `name=`, `action=`, `@csrf`, `@can`, tombol submit). Setelah porting: grep daftar itu masih ada + test fitur modul hijau + `assertSee` untuk judul/badge/aksi utama.

**A6. Tanpa `localStorage`.** Tema & preferensi UI → cookie (dibaca server, dirender ke `<html class>`), bukan JS storage.

---

## 3. Peta halaman: demo → Blade → status

| Demo (`src/pages`, `src/partials/main`) | View Laravel | Status |
|---|---|---|
| `attendance.html`, `manager-attendance.html`, `staff-attendance.html`, `partials/main/attendance/self-attendance-panel.html` (215 baris, kamera + preview + retake) | `attendance/index`, `check-in`, `check-out` | kerangka |
| `manager-attendance-history`, `staff-attendance-history` | `attendance/report` | kerangka |
| `dashboard/admin-overview/overview.html` (574) | `dashboards/admin` | sebagian |
| `dashboard/manager-dashboard.html` (989) | `dashboards/manager` | stub |
| `dashboard/staff-dashboard.html` (603) | `dashboards/staff` | stub |
| `(master-data)/branches`, `staff`, `user-management`, `master-items` | `branches/*`, `users/*`, `items/*` | selesai |
| `manager-shifts`, `staff-shifts`, `manager-schedule`, `(master-data)/shift-schedule` | `shifts/*`, `schedules/*` | selesai |
| `partials/main/...` tukar shift (tidak ada halaman khusus di demo) | `shift-swaps/*` | kerangka |
| `manager-cash`, `(main)/(reports)/reports` | `cash/*` (7 halaman) + `cash/audit` | selesai |
| `inventory.html`, `manager-inventory`, `staff-inventory` | `stock/index`, `stock/movements`, `stock-usages/*` | kerangka |
| `(purchases)/purchase-requests`, `manager-purchases`, `staff-purchases` | `purchases/index|form|show|receive` | kerangka |
| `manager-evaluation`, `staff-evaluation` | `evaluations/*` | kerangka |
| `activity-log.html` | `activity/index`, `activity/show` | selesai |
| `profile.html` | `profile` | selesai |
| `calendar.html`, `blank.html`, `basic-tables`, `charts/*`, `ui-elements/*`, `form-elements` | — | **jangan diporting** (boilerplate TailAdmin) |
| — | `leaves/*`, `sop/*`, `transfers/*` | tidak ada padanan 1:1 di demo → porting gaya, bukan salin halaman |

---

## 4. Batch kerja (kecil, terverifikasi, reversible)

### Batch 0 — Fondasi komponen (wajib pertama)
- `x-ui.button` (varian primary/secondary/danger/ghost, ukuran sm/md/lg, dukung `type=submit` & `as=link`), warna primary `brand-500`/`brand-600`, tinggi minimum 44px di mobile.
- `x-ui.card` (header/title/action slot), `x-ui.table` (thead `text-xs uppercase text-gray-500`, sel angka `text-right tabular-nums`, baris kosong baku), `x-ui.badge` (menunggu/disetujui/ditolak/diterima/final/draft), `x-ui.empty` (ikon + judul + aksi), `x-ui.field` (label + wajib + error + hint).
- `x-ui.file-camera`: tombol sekunder 48px membuka input file tersembunyi (`accept="image/*" capture="user"`), preview + tombol "Ambil ulang".
- Ganti `localStorage` tema → cookie `theme=dark|light` (middleware/kernel ringan, baca di layout).
- Guard: `grep -rn "bg-brand-300" resources/views` harus 0 setelah batch 0 selesai untuk tombol.
- Test: `ComponentRenderTest` (render tiap komponen, assert kelas kunci + atribut fungsional), `ThemePreferenceTest` (cookie → class `dark` tanpa JS storage).

### Batch 1 — Presensi (prioritas tertinggi: HP-first, modul paling berisiko)
`attendance/index` (status hari ini, shift, jam masuk/pulang, tombol check-in/out, riwayat 7 hari), `check-in` & `check-out` (panel demo: cabang, shift, jam, status GPS, preview kamera, alasan wajib saat telat/duluan, hitung mundur jendela), `report` (filter kartu + tabel komponen + badge status + export).
Gate: uji 390px; check-in & check-out nyata lewat browser tetap sukses (selfie + geofence); `AttendanceTest` hijau.

### Batch 2 — Cuti & izin
`leaves/index` (kartu saldo + tabel + badge), `form` (satu kolom, unggah surat dokter rapi), `show` (timeline keputusan + panel approval), `approvals` (antrean), `report`, `balance`.

### Batch 3 — Dashboard 3 role
Ambil widget demo yang datanya **sudah ada** di controller: kas hari ini + grafik arus kas 7 hari (admin), stok menipis, jadwal hari ini, antrean persetujuan (cuti/tukar shift/pembelian), aktivitas terakhir. Widget demo yang butuh data baru (mis. "opening/closing cash" manual) **tidak** diporting.

### Batch 4 — Stok & pengadaan
`stock/index` (kartu ringkas + tabel stok menipis), `stock/movements`, `stock-usages/*`, `purchases/index|form|show|receive` (badge status, tabel angka rata kanan, panel keputusan + riwayat), `transfers/*`.

### Batch 5 — Penilaian, tukar shift
`evaluations/*` (kartu skor, bar skor, rekap), `shift-swaps/index|form|manager-index`.

### Batch 6 — Sapu bersih
Kontras semua halaman (audit AA), uji 390px seluruh halaman, hapus kelas skeleton sisa, koreksi baris status PRD §8.1, dokumentasi singkat "cara menambah halaman baru" mengikuti komponen.

---

## 5. Gate verifikasi tiap batch (tidak boleh dilewati)

1. `npm run build` sukses (Blade berubah → wajib).
2. `php artisan test` (modul terkait) hijau; penuh di akhir batch.
3. Screenshot before/after 1280px **dan** 390px → dicek dengan vision, bukan diklaim.
4. Checklist elemen fungsional: jumlah `name=`, `action=`, `@csrf`, `@can` per file sebelum vs sesudah — tidak boleh berkurang.
5. `grep` guard komponen: tidak ada tombol/tabel yang menulis kelas sendiri di halaman yang sudah diporting.
6. `pint` hanya file PHP yang berubah.
7. Satu commit per halaman/batch dengan pesan `ui(presensi): porting panel check-in dari demo`.

---

## 6. Risiko & mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Markup baru menghilangkan field yang dipakai backend | form rusak, test merah | gate #4 (hitung `name=`/`action=`), test modul |
| Alpine dari demo membawa fake DB `localStorage` | data palsu, aturan proyek dilanggar | A1 eksplisit: `records.js`/`demo-auth.js` tidak diporting |
| Porting mengubah wewenang "sekalian" | wewenang bocor (PRD §3.3) | A4: tidak menyentuh policy/route; `@can` hanya menyembunyikan |
| 24 halaman dikerjakan serentak | konflik & regresi tak terlacak | batch per modul, commit per halaman |
| Kontras diperbaiki setengah jalan | tampilan tidak konsisten | batch 0 mengganti token tombol sekaligus, guard grep |
| Halaman demo boilerplate ikut diporting | waktu terbuang | daftar "jangan diporting" di §3 |
| Demo dianggap acuan pixel-perfect | perdebatan tanpa ujung | keputusan A: acuan = pola & hierarki, bukan piksel |

---

## 7. Estimasi

| Batch | Isi | Perkiraan |
|---|---|---|
| 0 | komponen + tema cookie | 4–6 jam |
| 1 | presensi (4 halaman, mobile) | 4–5 jam |
| 2 | cuti (6 halaman) | 4–5 jam |
| 3 | dashboard 3 role | 4–6 jam |
| 4 | stok & pengadaan (10 halaman) | 6–8 jam |
| 5 | penilaian + tukar shift (7 halaman) | 3–4 jam |
| 6 | sapu bersih + audit kontras | 3–4 jam |
| **Total** | ±30 halaman | **28–38 jam kerja** (4–6 sesi) |

---

## 8. Keputusan yang perlu diambil pemilik

1. **Acuan fidelity**: pola & hierarki demo (cepat, konsisten) atau pixel-perfect terhadap `takana-demo-ui/build/*.html` (lambat, perlu 1:1)?
2. **Kontras tombol**: `brand-300` (`#c49a72`) diganti `brand-500` (`#76513b`) seperti demo — mengubah tampilan tombol di 54 file. Setuju?
3. **Prioritas batch**: mulai dari presensi (paling berisiko, HP-first) atau dashboard (paling terlihat owner)?
4. **Halaman tanpa padanan demo** (`leaves/*`, `sop/*`, `transfers/*`): pakai gaya komponen baru (rekomendasi) — bukan menunggu desain baru.
5. **P11 compro**: porting UI compro dikerjakan bersama P11, bukan di batch ini.

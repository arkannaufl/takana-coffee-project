# Rencana Implementasi Porting UI — demo → Laravel (paritas visual tinggi)

Tanggal: 24 Desember 2026
Sasaran: tampilan aplikasi Laravel **semirip mungkin** dengan dummy `takana-demo-ui`, karena karyawan sudah terbiasa dengan UI tersebut.
Sumber acuan: `takana-demo-ui` (42 halaman, 131 partial (19.370 LOC), 14.454 LOC JS, 1.074 label id), `takana-coffee-project` (71 Blade), PRD v1.1 (440 baris).
Dokumen pendamping: `docs/ui-porting/2026-12-24-rencana-porting-ui.md` (versi ringkas, pola bukan piksel).

---

## 1. Definisi "mirip" dan cara mengukurnya

Paritas dipecah 5 level. Porting dianggap selesai kalau semua level lulus untuk satu halaman.

| Level | Isi | Ukuran lulus |
|---|---|---|
| **L1 Token** | `resources/css/app.css` punya seluruh variabel `@theme` + `@utility` yang dipakai markup demo | 0 kelas demo yang "hilang" saat dipakai di Blade |
| **L2 Komponen** | Kartu, tabel, badge, tombol, input, empty state, breadcrumb identik kelas dengan demo | screenshot komponen sama; tidak ada halaman menulis kelas tombol sendiri |
| **L3 Halaman** | Struktur section, urutan elemen, teks, jumlah kolom, ikon sama dengan partial demo | screenshot 1280px & 390px berdampingan dengan demo: tidak ada perbedaan struktur |
| **L4 Perilaku** | Kamera, hitung mundur jendela check-in, filter, modal, tab, pagination, grafik berjalan sama | uji browser nyata + rekaman langkah |
| **L5 Wording** | Label & pesan memakai teks `src/locales/id/common.json` apa adanya | `assertSee` per halaman; 0 label karangan baru |

**Harness paritas**: `takana-demo-ui/build/*.html` sudah berupa HTML statis siap layani. Tiap task porting: jalankan `python -m http.server` di folder `build` (port 8080) + aplikasi Laravel (port 8899), ambil screenshot dua-duanya di 1280×900 dan 390×844, simpan ke `docs/audit/parity/<halaman>-{demo,app}-{1280,390}.png`, lalu dicek dengan vision. Bukan klaim — bukti gambar.

---

## 2. Temuan analisa (angka, bukan kesan)

### 2.1 CSS: penyebab utama kenapa tempel-markup akan gagal

| | Demo `src/css/style.css` | Laravel `resources/css/app.css` |
|---|---|---|
| Baris | 1.097 | 158 |
| Variabel `@theme` | 101 (termasuk `--breakpoint-*` kustom, `--text-heading-*`, `--text-title-*`, `--shadow-theme-{xs,sm,md,lg,xl}`, palet `blue`/`sky`, `--z-index-*`) | 34 |
| `@utility` komponen | 28 (`menu-item`, `menu-item-active`, `menu-item-inactive`, `menu-item-icon-*`, `menu-item-arrow-*`, `menu-dropdown-*`, `nav-icon-item-*`, `no-scrollbar`, `custom-scrollbar`) | 2 (`shadow-theme-xs`, `shadow-theme-lg`) |

Varian gelap juga beda: demo `@custom-variant dark (&:is(.dark *))`, Laravel `&:where(.dark, .dark *)` (spesifisitas lebih rendah) — disamakan saat U0-1.

Markup demo memakai kelas seperti `max-w-(--breakpoint-2xl)`, `text-title-sm`, `shadow-theme-md`, `menu-item-active`. Di Laravel kelas itu **tidak terdefinisi** → Tailwind membuangnya → halaman kehilangan gaya meski HTML-nya sama. Karena itu L1 wajib lebih dulu.

### 2.2 Struktur demo: satu layout, banyak section

`src/pages/manager-*.html` semuanya menunjuk `partials/main/dashboard/manager-page-layout.html` (22 partial, 7.365 LOC) — perpindahan "halaman" dikendalikan `x-show="activeSection === '...'"`. Begitu juga staf (`staff-page-layout.html`, 20 partial, 6.503 LOC).

Konsekuensi: **unit porting = section partial**, bukan halaman. Satu section demo = satu route Laravel.

Section yang ada:
- Manager: `ringkasan`, `inventory`, `purchases`, `cash`, `shifts`, `attendance`, `attendanceHistory`, `evaluation`.
- Staf: `dashboard`, `inventory`, `purchases`, `attendance`, `attendanceHistory`, `shifts`.
- Admin: `index.html` + `admin-overview/overview.html` (574 LOC).

### 2.3 Ukuran sumber yang akan diporting

| Partial demo | LOC | Jadi halaman Laravel |
|---|---|---|
| `main/inventory/inventory.html` | 1.406 | `stock/index`, `stock/movements`, `stock-usages/*` |
| `main/purchases/purchase-requests.html` | 1.106 | `purchases/*` |
| `main/dashboard/manager-dashboard.html` | 990 | `dashboards/manager` |
| `main/attendance/attendance.html` | 791 | `attendance/report` |
| `main/master-data/table.html` | 769 | `branches/*`, `users/*`, `items/*` |
| `main/master-data/shift-schedule.html` | 703 | `shifts/*`, `schedules/*` |
| `main/reports/business-reports.html` | 645 | `cash/flow`, `cash/profit-loss`, `cash/audit` |
| `main/dashboard/staff-dashboard.html` | 604 | `dashboards/staff` |
| `layout/.../notification-dropdown.html` | 554 | header (sudah diporting, perlu paritas) |
| `layout/.../sidebar-nav-group-main.html` | 413 | sidebar admin |
| `layout/.../manager-nav-group.html` | 273 | sidebar manager |
| `layout/.../staff-nav-group.html` | 250 | sidebar staf |
| `main/evaluation/employee-evaluation.html` | 259 | `evaluations/*` |
| `main/master-data/swap-requests.html` | 259 | `shift-swaps/*` |
| `main/attendance/self-attendance-panel.html` | 216 | `attendance/check-in` + `check-out` |
| `main/activity-log/index.html` | 200 | `activity/index` |

### 2.4 JS demo: yang boleh dan tidak boleh ikut

| Komponen demo | LOC | Keputusan |
|---|---|---|
| `attendance/attendance-records.js` | 543 | **Tidak** (fake DB). Ambil hanya logika filter/pagination |
| `purchases/purchase-requests.js` | 1.042 | **Tidak**. Ambil struktur filter/tab/modal |
| `inventory/inventory-management.js` | 1.111 | **Tidak**. Ambil state modal stok masuk/keluar |
| `master-data/shift-schedule.js` | 816 | **Tidak**. Ambil tampilan grid jadwal |
| `master-data/master-data-table.js` | 462 | **Tidak**. Tabel dirender server |
| `tables/table-data.js` | 2.486 | **Tidak** (dataset demo) |
| `dashboard/{manager,staff,admin-overview}.js` | 360+533+469 | **Tidak** untuk data; **ya** untuk struktur kartu & opsi grafik |
| `reports/business-reports.js` | 558 | **Tidak**; opsi ApexCharts diambil |
| `auth/demo-auth.js` | 1.047 | **Tidak** (diganti auth Laravel) |
| `ui/{dropdown,tooltip,popover}.js` | 350+… | **Ya**, sudah setara di `app.js` |
| `i18n.js` + `locales/id/common.json` | 2.329 baris | **Ya** — jadi sumber teks |

### 2.5 Laravel saat ini

- 71 Blade; shell (layout/sidebar/header/login/profile) selesai, isi halaman campur.
- 54 file memakai `bg-brand-300` + teks putih sebagai tombol. Di demo, `bg-brand-300` adalah **varian dark mode** (`dark:bg-brand-300 dark:text-brand-950`); tombol terang demo `bg-brand-500 … hover:bg-brand-600`. Jadi warna tombol Laravel sekarang salah peran, bukan cuma kurang kontras.
- `Manager\DashboardController` & `Staff\DashboardController` tidak mengirim data (`return view('dashboards.manager')`) → dashboard demo mustahil dirender tanpa query baru.
- `resources/js/app.js` 312 baris sudah menangani sidebar/notifikasi/modal/tema (tema pakai `localStorage` — harus pindah cookie).
- `resources/js/charts.js` 70 baris sudah memuat ApexCharts secara lazy dari `data-cash-chart`, siap diperluas.

---

## 3. Aturan main porting

1. **Markup disalin dari demo, bukan ditulis ulang.** Kelas Tailwind dipertahankan apa adanya (termasuk `dark:`), hanya `x-text="$t('...')"` diganti teks Indonesia hasil konversi i18n, dan `:class` Alpine diganti kelas statis/`@class` Blade.
2. **Data dari server.** Semua `x-for` atas data demo diganti `@foreach`. Alpine hanya memegang state UI (buka/tutup, langkah kamera, filter klien).
3. **Tidak ada `localStorage`.** Tema & preferensi → cookie; state sementara → Alpine store.
4. **Backend tidak berubah perilaku.** Tambahan query hanya untuk tampilan (read-only), ditaruh di controller yang sudah ada. Policy/route/wewenang tidak disentuh.
5. **Teks memakai `locales/id/common.json`.** Tidak mengarang label baru; kalau perlu label baru, tambahkan di `resources/lang/id/ui.php` dengan gaya bahasa yang sama.
6. **Satu section = satu commit.** Commit hanya boleh menyentuh satu partial/halaman + komponen yang dipakai.
7. **Gate wajib per commit** (§8). Kalau gate gagal, commit dibatalkan, bukan dilonggarkan.

---

## 3b. Batasan PRD yang mengikat porting

| PRD | Isi | Dampak ke porting |
|---|---|---|
| §7 (baris 290) | HP dulu: tanpa framework JS, target < 200 KB JS, tombol besar, form satu kolom | Markup demo memakai Alpine (sudah ada di proyek, bukan tambahan). ApexCharts **hanya** dimuat di halaman ber-chart, tidak boleh masuk bundle halaman presensi/cuti. Baseline terukur sekarang: `app.js` 63,8 KB (21,7 KB gzip), `apexcharts.esm` 972 KB (286 KB gzip) lazy. |
| §2.3 | Wewenang di Policy/middleware; Blade hanya menyembunyikan | Setiap tombol hasil porting tetap dibungkus `@can`; gate §8 no. 3 memastikan jumlah `@can` tidak berkurang |
| §6.1 | Sidebar dibangun dari `config/menu.php` | Porting sidebar **tidak** boleh meng-hardcode daftar menu dari demo; yang diporting hanya kelas/utility & perilaku buka-tutup |
| §7 (baris 291) | HTTPS wajib untuk kamera & geolokasi | Uji kamera di `localhost`; rilis wajib SSL. Tanpa itu U3-2 gagal di produksi, bukan di kode |
| §7 | `Asia/Jakarta` | Jam & hitung mundur diffable: semua `now()` di server, JS hanya menampilkan sisa waktu |

## 4. Konflik demo ↔ PRD (harus diputuskan sebelum task terkait)

| # | Demo menampilkan | PRD / backend | Usulan |
|---|---|---|---|
| K1 | "Kas Harian" per cabang: manager input kas awal/masuk/keluar/kas akhir | Kas **tidak** per cabang; manager keuangan pemilik kas; manager ops tidak punya akses kas | Port **kartu ringkas read-only** (masuk/keluar/saldo hari ini dari `CashBalance`), hapus form input |
| K2 | Tukar shift manager "ditinjau oleh Admin" | Approve = manager operasional | Teks & alur ikut PRD, tampilan ikut demo |
| K3 | Tukar shift staf: "rekan yang dituju perlu menyetujui" | Approve = manager operasional, satu level | Idem K2 |
| K4 | "Presensi Staf Cabang" — manager terikat 1 cabang | Manager lintas 4 cabang, pilih cabang saat presensi | Tambah filter cabang di atas tabel |
| K5 | Form stok masuk/keluar oleh manager | Penyesuaian stok hanya manager purchasing + alasan wajib | Tombol tampil sesuai role; form penyesuaian mengikuti backend |
| K6 | Login demo (akun di browser) | Auth Laravel (session) | Tidak diporting |

Keputusan default di dokumen ini: **tampilan demo dipertahankan, teks/alur mengikuti PRD**. Kalau owner mau alur demo, backend harus diubah — itu pekerjaan terpisah, bukan porting.

---

## 5. Fondasi teknis (spesifikasi, bukan rencana)

### 5.1 Port CSS (L1)

`resources/css/app.css` ditambah:
- `@theme` demo baris 46–238: seluruh token (breakpoints kustom, `--text-heading-one…six`, `--text-title-sm/lg`, `--shadow-theme-{xs,sm,md,lg,xl}`, `--shadow-focus-ring`, `--z-index-*`, palet `blue`/`sky` bila markup memakai). Token flatpickr/fullcalendar **tidak** diambil (tidak dipakai; demo pakai plugin terpisah).
- `.dark { … }` blok demo baris 177–238 (override warna gelap).
- 28 `@utility` demo baris 239–367, **kecuali** `docs-*` (dokumentasi TailAdmin) dan tetap mempertahankan `no-scrollbar`/`custom-scrollbar` (dipakai sidebar).
- `@plugin "@tailwindcss/forms"` bila markup memakai kelas form hasil plugin; cek dulu per partial.
- Font Poppins tetap (sudah ada `@font-face`).

### 5.2 Komponen Blade (L2) — kelas persis dari demo

| Komponen | Kelas inti (dari demo) |
|---|---|
| `x-ui.card` | `rounded-2xl border border-coffee-200 bg-coffee-100 p-5 sm:p-6 dark:border-coffee-800 dark:bg-coffee-card` |
| `x-ui.btn.primary` | `inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400` |
| `x-ui.badge` | `inline-flex w-fit items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium ring-1 ring-inset` + warna per status (amber = menunggu, green = disetujui/diterima, red = ditolak, gray = final/arsip) |
| `x-ui.table` | thead `border-y border-coffee-200 bg-coffee-50 dark:border-gray-800 dark:bg-gray-900`; th `px-5 py-3 text-start text-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400`; tbody `divide-y divide-coffee-200 dark:divide-gray-800`; td `px-5 py-4 text-sm text-gray-600 sm:px-6 dark:text-gray-300` |
| `x-ui.empty` | `flex h-40 items-center justify-center rounded-xl border border-dashed border-coffee-200 bg-coffee-50 text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400` |
| `x-ui.pagination` | aktif `border-brand-500 bg-brand-500 text-white dark:border-brand-300 dark:bg-brand-300 dark:text-brand-950`; non-aktif `border-coffee-200 text-gray-600 hover:bg-coffee-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800` |
| breadcrumb | `mb-6 flex justify-end`, item `text-sm text-gray-500`, halaman aktif `text-sm text-gray-800 dark:text-white/90` |
| sidebar item | memakai utility `menu-item` / `menu-item-active` / `menu-item-inactive` (bukan kelas manual seperti sekarang) |

Tombol 44px minimum tetap dijaga di mobile (`py-2.5`/`py-3` demo sudah memenuhi).

### 5.3 JS (L4)

- `resources/js/app.js`: tema dari cookie (`document.cookie` dibaca server → `<html class="dark">`), bukan `localStorage`. Hapus `localStorage.setItem('darkMode')`.
- Alpine store `ui` untuk modal/tab; `auth` tidak perlu (data user dirender Blade + `@json` untuk kebutuhan klien).
- `attendance-camera.js` (baru, ± 120 baris): `getUserMedia({ video: { facingMode: 'user' } })` → `<video>` → `canvas.toBlob('image/jpeg', 0.85)` → isi `DataTransfer` ke input file → submit form biasa (tanpa fetch, supaya CSRF & validasi Laravel tetap). Fallback tanpa JS: input `accept="image/*" capture="user"` seperti sekarang.
- `attendance-countdown.js`: hitung mundur "Check-in dibuka 30 menit sebelum shift mulai pukul HH:MM" dari `@json` shift & `settings`, format `id-ID`.
- `charts.js`: tambah tipe `dashboard-line`, `dashboard-bar`, `dashboard-donut` mengikuti opsi demo.
- i18n: `resources/lang/id/ui.php` (array bersarang, 1.074 kunci dari `common.json`) + helper `__('ui.presensi....')`. Tidak memakai i18next.

---

## 6. Peta section demo → halaman Laravel

| Section demo | Rute Laravel | Data yang sudah ada | Data yang perlu ditambah (read-only) |
|---|---|---|---|
| manager `ringkasan` | `manager.dashboard` | – | stok menipis, pengajuan menunggu, presensi hari ini, kas hari ini |
| manager `inventory` | `stock.index`, `stock.movements` | `rows`, `branches`, `movements`, `items` | ringkasan min-stock per cabang |
| manager `purchases` | `purchases.index` | `purchases` | hitungan status per tab |
| manager `cash` | `cash.flow`, `cash.profit-loss` | lengkap | – (form input kas **tidak** diporting, K1) |
| manager `shifts` | `shift-swaps.manager.index`, `shifts.index`, `schedules.index` | lengkap | – |
| manager `attendance` | `attendance.check-in`, `attendance.check-out` | `branches` | shift hari ini + `settings` jendela waktu |
| manager `attendanceHistory` | `attendance.report` | `attendances` | ringkasan hadir/terlambat/alpha |
| manager `evaluation` | `evaluations.recap` | lengkap | – |
| staff `dashboard` | `staff.dashboard` | – | stok menipis, presensi hari ini, pengajuan menunggu, tukar shift masuk |
| staff `inventory` | `stock-usages.*`, `stock.index` | `items`, `usages` | stok per item cabang |
| staff `purchases` | `purchases.*` | lengkap | – |
| staff `attendance` | `attendance.check-in/check-out` | `branches` | shift + settings |
| staff `attendanceHistory` | `attendance.report` | `attendances` | ringkasan |
| staff `shifts` | `shift-swaps.*` | lengkap | rekan sedivisi/cabang |
| admin overview | `admin.dashboard` | kas, jumlah user | grafik arus kas 7 hari, antrean persetujuan, log terakhir |
| master-data table | `branches.*`, `users.*`, `items.*` | lengkap | – |
| shift-schedule | `schedules.*`, `shifts.*` | lengkap | – |
| swap-requests | `shift-swaps.*` | lengkap | – |
| business-reports | `cash.flow`, `cash.profit-loss`, `cash.audit` | lengkap | – |
| activity-log | `activity.index` | lengkap | – |
| profile | `profile` | lengkap | – |

Modul tanpa padanan demo (memakai komponen baru): **cuti** (`leaves.*`), **SOP** (`sop.*`), **transfer stok** (`transfers.*`), **kas detail** (`cash/accounts|categories|drafts`), **rekap penilaian admin**, **persetujuan cuti**.

---

## 7. Task list

Legenda: **F** = file utama, **S** = sumber demo, **D** = data, **A** = acceptance, **E** = estimasi jam.

### U0 — Fondasi CSS & komponen (wajib pertama)

| ID | Task | F | S | A | E |
|---|---|---|---|---|---|
| U0-1 | Port seluruh token `@theme` + blok `.dark` demo | `resources/css/app.css` | `style.css:46–238` | `text-title-sm`, `max-w-(--breakpoint-2xl)`, `shadow-theme-md` menghasilkan CSS di build | 2 |
| U0-2 | Port 28 `@utility` (kecuali `docs-*`) | idem | `style.css:239–367` | `menu-item-active` ada di `public/build`; sidebar boleh memakainya | 2 |
| U0-3 | Komponen `x-ui.card`, `x-ui.btn`, `x-ui.badge`, `x-ui.table`, `x-ui.empty`, `x-ui.pagination`, `x-ui.breadcrumb` | `resources/views/components/ui/*` | §5.2 | `ComponentParityTest` render tiap komponen, assert kelas inti | 3 |
| U0-4 | Tema pindah dari `localStorage` ke cookie | `app.js`, `layouts/app.blade.php`, middleware kecil | – | `ThemeCookieTest`: cookie `theme=dark` → `<html class="dark">`; grep `localStorage` di `resources/` = 0 | 1,5 |
| U0-5 | `resources/lang/id/ui.php` (1.074 kunci) + helper `__('ui.…')` | `resources/lang/id/ui.php` | `locales/id/common.json` (16 namespace dipakai) | `I18nParityTest`: jumlah kunci = jumlah kunci demo untuk 16 namespace; tidak ada teks Inggris | 2 |

### U1 — Shell: sidebar, header, breadcrumb

| ID | Task | F | S | A | E |
|---|---|---|---|---|---|
| U1-1 | Sidebar memakai `menu-item*`, grup dari `config/menu.php`, active state per route | `partials/sidebar.blade.php`, `config/menu.php` | `sidebar/index.html`, `manager-nav-group.html`, `staff-nav-group.html`, `sidebar-nav-group-main.html` | tiap halaman menyorot menunya sendiri; grup aktif terbuka; `SidebarActiveTest` per role | 3 |
| U1-2 | Header: notifikasi, user dropdown, theme toggler paritas kelas | `layouts/app.blade.php` | `header/*.html` | screenshot 1280 & 390 setara demo | 2 |
| U1-3 | Breadcrumb + page title standar di semua halaman | `x-ui.breadcrumb`, semua view | `common/page-breadcrumb.html` | tiap halaman punya breadcrumb kanan-atas seperti demo | 1,5 |
| U1-4 | Sidebar mobile: backdrop, tombol buka/tutup, ikon, label | `app.js` | `sidebar/index.html` | uji 390px: sidebar menutup setelah navigasi | 1 |

### U2 — Dashboard

| ID | Task | F | S | A | E |
|---|---|---|---|---|---|
| U2-1 | Query ringkasan manager (stok menipis, pengajuan menunggu, presensi hari ini, kas hari ini) | `Manager\DashboardController` | – | `ManagerDashboardTest`: 4 angka benar untuk data seed | 2 |
| U2-2 | Tampilan dashboard manager: 4 kartu ringkasan + pintasan kerja + status divisi | `dashboards/manager.blade.php` | `manager-dashboard.html` (ringkasan 94–460) | screenshot setara demo; kartu kas **read-only** (K1) | 3 |
| U2-3 | Query + tampilan dashboard staf: ringkasan, pintasan, kartu presensi ringkas | `Staff\DashboardController`, `dashboards/staff.blade.php` | `staff-dashboard.html:2–300` | `StaffDashboardTest`; tombol mengikuti checklist menu staf | 3 |
| U2-4 | Dashboard admin: grafik arus kas 7 hari, antrean persetujuan, log terakhir | `Admin\DashboardController`, `dashboards/admin.blade.php`, `charts.js` | `admin-overview/overview.html` | chart muncul (ApexCharts), data dari `cash_transactions` final | 3 |

### U3 — Presensi (paling berisiko)

| ID | Task | F | S | A | E |
|---|---|---|---|---|---|
| U3-1 | Panel presensi staf: cabang, shift, jam tercatat, status, badge | `partials/attendance/panel.blade.php` | `self-attendance-panel.html` | semua label dari `ui.php`; status 4 varian tampil benar | 3 |
| U3-2 | Kamera: `getUserMedia`, preview, ambil, ambil ulang, fallback input file | `resources/js/attendance-camera.js`, panel | `self-attendance-panel.html:88–145` | uji browser: selfie terkirim, tersimpan sebagai `attachments` kind `selfie` | 3 |
| U3-3 | Hitung mundur & jendela check-in, pesan "dibuka pukul", "jendela berakhir" | `resources/js/attendance-window.js`, panel | idem `:150–190` | pesan sesuai `attendance_checkin_open_minutes`; `AttendanceWindowTest` | 2 |
| U3-4 | Halaman `check-in` & `check-out` memakai panel + validasi alasan telat/duluan | `attendance/check-in.blade.php`, `check-out.blade.php` | idem | E2E browser tetap sukses; `AttendanceTest` hijau | 2 |
| U3-5 | Layout HP: satu kolom, tombol ≥44px, kontras AA | panel + CSS | – | uji 390px; kontras tombol utama ≥4.5:1 | 1 |

### U4 — Rekap presensi

| ID | Task | F | S | A | E |
|---|---|---|---|---|---|
| U4-1 | Filter bar (status, cabang, rentang tanggal) + ringkasan hadir/terlambat/alpha | `attendance/report.blade.php` | `attendance/attendance.html` (791) | filter bekerja; jumlah baris cocok dengan query | 2 |
| U4-2 | Tabel + badge status + selfie via signed URL + export | idem | idem | `AttendanceReportTest`; export xlsx tetap jalan | 1,5 |

### U5 — Cuti (tanpa padanan demo → perluas design system)

| ID | Task | F | A | E |
|---|---|---|---|---|
| U5-1 | `leaves/index`: kartu saldo + tabel pengajuan + badge status | view | `assertSee` label dari `ui.php`; saldo benar | 1,5 |
| U5-2 | `leaves/form`: form satu kolom, unggah surat dokter rapi (drag area demo) | view | submit nyata tetap sukses | 1,5 |
| U5-3 | `leaves/show`: ringkasan periode, saldo sebelum/sesudah, panel keputusan | view | keputusan approve/tolak jalan; `@can` tetap | 1,5 |
| U5-4 | `leaves/approvals`: antrean + filter jenis/cabang | view | manager ops melihat antrean; staf 403 | 1 |
| U5-5 | `leaves/report` + `leaves/balance` | view | export jalan; kuota bisa diubah admin | 1,5 |
| U5-6 | Uji 390px tiga halaman cuti | – | tidak ada scroll horizontal | 0,5 |

### U6 — Stok & pemakaian

| ID | Task | F | S | A | E |
|---|---|---|---|---|---|
| U6-1 | `stock/index`: kartu ringkas + tab stok aman/menipis + tabel per cabang | view | `inventory/inventory.html` | badge status, angka rata kanan `tabular-nums` | 2,5 |
| U6-2 | Modal penyesuaian stok (masuk/keluar) dengan alasan wajib | view + Alpine | idem | penyesuaian tersimpan; qty > stok ditolak pesan rapi | 2 |
| U6-3 | `stock/movements`: filter tipe/tanggal/barang + tabel | view | idem | filter bekerja | 1,5 |
| U6-4 | `stock-usages/*`: daftar, form pemakaian, detail | view | `staff-dashboard.html:269–300` + inventory partial | pemakaian memotong stok; qty > stok ditolak | 2 |
| U6-5 | Uji 390px + kontras tombol di halaman stok | – | – | lulus AA | 0,5 |

### U7 — Pengadaan & transfer

| ID | Task | F | S | A | E |
|---|---|---|---|---|---|
| U7-1 | `purchases/index`: tab status + tabel + badge + pagination demo | view | `purchase-requests.html` | jumlah per tab benar | 2 |
| U7-2 | `purchases/form`: modal/panel pengajuan (cabang, item berulang, qty, harga, needed_at) | view + Alpine | `purchase-request-create-modal.html` | PR baru dibuat; validasi tetap | 2 |
| U7-3 | `purchases/show`: ringkasan, tabel qty disetujui, panel keputusan + alasan, riwayat keputusan, status badge | view | `purchase-requests.html` | tombol hanya muncul untuk role berwenang; keputusan tersimpan | 2 |
| U7-4 | `purchases/receive`: qty aktual + unggah foto barang & nota | view | idem | penerimaan sukses; draft kas lahir | 1,5 |
| U7-5 | `transfers/*` (index/form/show) memakai komponen yang sama | view | pola purchase | approve/receive jalan | 2 |

### U8 — Kas & laporan (port tampilan laporan demo ke halaman kas yang sudah ada)

| ID | Task | F | S | A | E |
|---|---|---|---|---|---|
| U8-1 | `cash/flow` + `cash/profit-loss`: filter periode demo, kartu ringkas, grafik | view | `business-reports.html` | angka sama dengan query; chart muncul | 2 |
| U8-2 | `cash/audit`: tabel 12 bulan, kategori, saldo per akun | view | idem | 12 baris selalu lengkap | 1,5 |
| U8-3 | `cash/accounts|categories|drafts|index|form|show` disamakan komponen | view | pola tabel demo | tidak ada tombol manual; `bg-brand-300` hilang | 2 |

### U9 — Penilaian

| ID | Task | F | S | A | E |
|---|---|---|---|---|---|
| U9-1 | Form penilaian: kartu skor 1–5 per kriteria + catatan | view | `employee-evaluation.html` | skor tersimpan; total 2 desimal | 1,5 |
| U9-2 | Rekap: filter periode/cabang/nama + bar skor | view | idem | export tetap jalan | 1,5 |
| U9-3 | Detail penilaian (read-only) | view | idem | yang dinilai tetap 403 | 0,5 |

### U10 — Shift, jadwal, tukar shift

| ID | Task | F | S | A | E |
|---|---|---|---|---|---|
| U10-1 | `schedules/index`: grid jadwal per tanggal/cabang seperti demo | view | `shift-schedule.html` | jadwal tersimpan; unique tetap | 2,5 |
| U10-2 | `shifts/index|form` memakai komponen | view | idem | CRUD jalan | 1 |
| U10-3 | `shift-swaps/*`: kartu pengajuan, panel approve/tolak (teks sesuai PRD, K2/K3) | view | `swap-requests.html` | approve sukses, bentrok ditolak pesan | 2 |
| U10-4 | Uji 390px halaman jadwal | – | – | tidak ada scroll horizontal | 0,5 |

### U11 — SOP, log aktivitas, profil

| ID | Task | F | S | A | E |
|---|---|---|---|---|---|
| U11-1 | `sop/*` memakai kartu/tabel komponen | view | pola tabel | PDF 404 bila tidak ada; tetap | 1,5 |
| U11-2 | `activity/index|show`: filter + diff lama→baru bergaya tabel demo | view | `activity-log/index.html` | filter bekerja; cakupan role tetap | 1,5 |
| U11-3 | `profile` disamakan (modal edit, keamanan) | view | `profile/*.html` | ubah profil & password jalan | 1 |

### U12 — Penutup

| ID | Task | A | E |
|---|---|---|---|
| U12-1 | Sapu bersih: `grep -rn "bg-brand-300" resources/views` = 0; `grep -rn "localStorage" resources/` = 0 | guard lulus | 1 |
| U12-2 | Paritas visual akhir: 24 halaman × 1280 & 390 screenshot berdampingan demo, perbaiki sisa selisih | arsip di `docs/audit/parity/` | 3 |
| U12-3 | Koreksi PRD §8.1 (status porting) + dokumen "cara menambah halaman" | PRD akurat | 1 |

**Total estimasi: ± 88–100 jam kerja** (≈ 12–15 sesi 6 jam). Kalau hanya mengejar L1–L3 tanpa L4 penuh (tanpa kamera & countdown), ± 62 jam.

---

## 8. Gate verifikasi tiap commit

1. `npm run build` sukses; tidak ada kelas hilang (cek `public/build` memuat `menu-item-active`, `text-title-sm`).
2. `php artisan test` modul terkait hijau; penuh di akhir batch.
3. Checklist elemen fungsional: jumlah `name=`, `action=`, `@csrf`, `@can` per view **tidak berkurang** dibanding sebelum porting (script hitung, bukan mata).
4. Screenshot 1280 & 390 untuk halaman itu, disimpan dan diperiksa dengan vision terhadap screenshot demo.
5. `grep` guard: halaman yang sudah diporting tidak lagi memakai `bg-brand-300` sebagai tombol, tidak memakai `localStorage`.
6. `pint` hanya file PHP yang berubah.
7. Satu commit per task/section, pesan `ui(presensi): panel check-in sesuai demo`.
8. Anggaran JS: halaman presensi & cuti tidak memuat chunk `apexcharts`; ukur `public/build/assets/*.js` gzip dan catat angkanya di commit.

---

## 9. Risiko

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Token CSS belum lengkap tapi markup sudah disalin | halaman "hilang gaya" dan sulit dilacak | U0-1/U0-2 wajib hijau sebelum batch lain |
| Alpine demo membawa fake DB `localStorage` | data palsu, melanggar aturan proyek | §2.4 daftar hitam; review diff wajib |
| Teks demo bertentangan PRD (K1–K3) | UI berbohong soal alur | tabel §4 diputuskan dulu |
| Query dashboard baru memperlambat halaman | dashboard lambat | agregasi `selectRaw` + index yang sudah ada; ukur waktu render |
| Kamera butuh HTTPS | check-in gagal di produksi | uji `localhost` (diizinkan), deploy SSL sebelum rilis |
| 71 view disentuh | regresi tak terlihat | satu section per commit + gate 3 |
| Estimasi melebar | jadwal geser | kerjakan urutan U0→U3 dulu (nilai tertinggi), sisanya bertahap |

---

## 10. Urutan eksekusi yang disarankan

1. **U0** fondasi (tanpa ini sisanya sia-sia).
2. **U1** shell: sidebar active state — paling terasa "mirip" bagi karyawan.
3. **U3** presensi + **U4** rekap: modul harian semua karyawan.
4. **U2** dashboard 3 role.
5. **U6/U7** stok & pengadaan.
6. **U5/U8/U9/U10/U11** sisanya.
7. **U12** penutup + arsip paritas.

Definisi selesai: untuk 24 halaman produk, screenshot 1280 & 390 tidak menunjukkan perbedaan struktur/tata letak dengan demo, seluruh label berasal dari `ui.php`, tidak ada `localStorage`, `bg-brand-300` hanya muncul sebagai varian `dark:`, dan `php artisan test` hijau.

---

## 11. Yang tidak dikerjakan

- Halaman boilerplate TailAdmin: `calendar`, `blank`, `basic-tables`, `charts/*`, `ui-elements/*`, `form-elements`, `signin` demo.
- Widget promo sidebar (`sidebar-widget.html`) dan semua tautan TailAdmin.
- `demo-auth.js`, `i18n.js` (i18next), `table-data.js`, seluruh layer fake data.
- Flatpickr & Dropzone sebagai dependensi baru (form tanggal tetap native; unggah tetap input file + komponen kita). Kalau owner ingin kalender rentang ala demo, itu task tambahan tersendiri.
- Perubahan alur/wewenang backend (lihat K1–K6): porting hanya tampilan.

## 12. Catatan progres eksekusi

| Tanggal | Task | Commit | Bukti |
| --- | --- | --- | --- |
| 2026-12-24 | U0-1 token `@theme` + `.dark` | `2d98a07` | `DesignTokenParityTest` hijau (4 test) |
| 2026-12-24 | U0-2 28 `@utility` (+ `table-th/td/num`, `nav-group`) | `2d98a07` | `menu-item-active` ada di `public/build` |
| 2026-12-24 | U0-3 `x-ui` card/btn/badge/table/empty/pagination | `2d98a07` | `ComponentParityTest` 7 test / 39 assertion |
| 2026-12-24 | U0-4 tema lewat cookie (bukan `localStorage`) | `2d98a07` | `ThemePreferenceTest` 3 test, grep `localStorage` = 0 |
| 2026-12-24 | U0-5 `resources/lang/id/ui.php` 1.074 label | `2d98a07` | `UiLocaleParityTest` 3 test / 26 assertion |
| 2026-12-24 | U1-1 sidebar `menu-item*` + grup `menu-dropdown*` | (U1) | `SidebarActiveTest` 6 test |
| 2026-12-24 | U1-2 header paritas ukuran tombol | (U1) | `ShellParityTest` — `size-10 lg:size-11` |
| 2026-12-24 | U1-3 breadcrumb otomatis semua halaman | (U1) | `ShellParityTest` — `aria-label="Breadcrumb"` |
| 2026-12-24 | U1-4 sidebar mobile: backdrop z-50, tombol X, tutup saat navigasi | `6cd374b` | screenshot 390 px + `ShellParityTest` |
| 2026-12-24 | U3-1..U3-5 panel presensi, badge status, kamera, jendela check-in, check-out | `8346bce` | `AttendancePanelTest` 9 test; suite presensi 55 |
| 2026-12-24 | U4-1..U4-2 rekap: filter, kartu ringkasan, tabel, selfie signed URL, ekspor | `0457443` | `AttendanceReportUiTest` 6 test; suite presensi 61 |
| 2026-12-24 | U2-1..U2-2 dashboard manager: ringkasan divisi, kas read-only, pintasan | `5f54fb3` | `ManagerDashboardUiTest` 4 test |
| 2026-12-24 | U2-3..U2-4 dashboard staf & admin: kartu harian, tren presensi SVG | `81a1b36` | `StaffDashboardUiTest` 3 + `AdminDashboardUiTest` 2; suite penuh 647 (646 pass, 1 skip) |
| 2026-12-24 | U5-1..U5-6 cuti: daftar, form, detail, antrean, saldo, rekap | `5554e27` | `LeavesUiTest` 7 test; suite cuti 70 / 341 assertion; 390 px tiga halaman |
| 2026-12-24 | U6-1..U6-5 stok & pemakaian: ringkasan, tab, modal, pergerakan, pemakaian | `cafff13` | `StockUiTest` 4 + `StockUsageUiTest` 3; suite penuh 661 (660 pass, 1 skip) |
| 2026-12-24 | U7-1..U7-5 pengadaan & transfer: metrik, tab status, detail keputusan, penerimaan, tukar cabang | `4df4048` | `PurchasesUiTest` 5 + `TransfersUiTest` 3; suite Purchase|Transfer 55 / 294 assertion; tabel 862 px = wrapper 862 px |
| 2026-12-24 | U8-1..U8-6 kas & laporan: transaksi, form/detail, draft, arus kas, laba rugi, audit, akun, kategori | `393b239` | `CashUiTest` 4; suite kas 124 / 716 assertion |
| 2026-12-24 | U9-1..U9-3 penilaian: form skor 1–5, daftar, rekap kartu, detail | `4a0382b` | `EvaluationUiTest` 3; suite Evaluation|P8 47 / 246 assertion; state terpilih diverifikasi lewat klik radio |
| 2026-12-24 | U10-1..U10-4 jadwal, shift, tukar shift, uji 390 px | `ca3b72f` | `ScheduleUiTest` 4; suite Schedule|Shift|Attendance 92 / 343 assertion; tabel 390 px 316 = 316 |
| 2026-12-24 | U11-1..U11-3 SOP, log aktivitas, profil + sapu `bg-brand-300` | `56b042e` | `ActivityUiTest` 3; suite Activity|Profile|Sop 111; suite penuh 683 (682 pass, 1 skip) |
| 2026-12-24 | U12-1..U12-3 sapu bersih, paritas 24 halaman, PRD §8.1 + panduan halaman baru | (U12) | `docs/audit/parity/` 48 screenshot, `overflow.json` 0 meluber; `grep bg-brand-300` (non-dark) = 0; `grep localStorage` = 0 |
| 2026-12-24 | U15 sidebar paritas demo: rel ikon 90px, drawer mobile, animasi grup, tombol toggle | `30dbbbf` + `b9c8d32` + `4ea3397` | `ShellParityTest` 4 + `SidebarActiveTest` 6 hijau; suite penuh 689 (688 pass, 1 skip, 3373 assertion); PINT bersih; CDP 1440: lebar 320 / rel 90, item 279x40 vs 49x40, ikon svg 24 di x=32 sama demo |
| 2026-12-24 | U14-4 paritas terukur vs demo + kontras | (commit U14-4) | `table-th`/`table-td` disamakan (12/500, tanpa uppercase, gray-500 & gray-700, px-6); hover baris `coffee-50`; placeholder light `gray-500`, dark `white/50`; ukur CDP demo `master-items.html` vs `/admin/items`: th/td/tinggi baris/tombol tambah/ikon aksi/modal tambah/ubah/modal hapus identik |
| 2026-12-24 | U14-1..U14-3 interaksi CRUD ala demo: tombol aksi ikon, modal tambah/ubah, modal konfirmasi hapus | `a40d9e2` + `886eb85` | `MasterGuardUiTest` + `ModalValidasiTest` + `ModalAksiUiTest` (4) hijau; suite penuh 688 (687 pass, 1 skip); CDP: modal 672 px isian terisi, hapus mengisi action + nama |
| 2026-12-24 | U13-1..U13-2 sisa master data (pengguna, cabang, barang) belum ter-porting saat U12 — tabel, filter, form, badge, pagination | `529e56e` | `MasterGuardUiTest` 8 + `User|Branch|Item` 41; tabel 852/852 (1280) dan 316/316 (390); 7 tangkapan di `docs/audit/parity/u13-*.png` |

Catatan deviasi:
- U0-1 dan U0-2 digabung satu commit karena satu berkas (`app.css`); build asset juga ikut satu commit agar manifest konsisten.
- `@custom-variant dark` memakai `&:is(.dark *)` sesuai demo (bukan `:where`).
- Breadcrumb dirender layout untuk semua halaman (bukan menyunting 71 view) — label diambil dari `@section('title')` tanpa akhiran " | Takana …".
- Sidebar memakai tombol + panel `.menu-panel` (grid `0fr`→`1fr`, 300 ms) untuk animasi buka-tutup grup, bukan Alpine `x-collapse`; tetap tanpa Alpine dan tanpa localStorage. Status lipat disimpan di cookie `sidebar` agar server merender state awal.
- Breakpoint sidebar mengikuti demo: `lg` (1024) diganti `xl` (1280) supaya rel ikon baru aktif saat ruang cukup; konten utama tetap satu kolom di bawah 1280.
- `x-ui.table` menerima header array dengan `mobile => false` agar kolom bisa disembunyikan konsisten antara `thead` dan `tbody` (dipakai jadwal & log aktivitas).
- Breadcrumb men-decode judul halaman sekali (`html_entity_decode`) karena `yieldContent` sudah ter-escape; tanpa ini teks `SOP & Resep` tampil `&amp;amp;`.
- Warna teks sekunder dinaikkan `text-gray-500` → `text-gray-600` di 62 view agar kontras AA di atas latar `coffee-100`.
- Formula skor penilaian memakai radio 44 px + `has-[:checked]` (bukan Alpine) supaya tetap jalan tanpa JS.
- U13 menutup tiga halaman master data yang masih memakai tabel lama (`bg-white` + `border-gray-200`): pengguna, cabang, barang. Kolom tidak esensial dipindah ke bawah nama (divisi, leader, qty/kemasan, stok minimal) agar tabel muat 316 px tanpa scroll; padding sel `table-th`/`table-td` menjadi `px-3 sm:px-5`.
- U14 mengikuti `table.html` demo: aksi baris jadi ikon 32 px (`x-ui.icon-action`), tambah/ubah lewat `x-ui.form-modal` yang diisi dari atribut `data-fields` (tanpa Alpine/localStorage), dan hapus lewat `x-ui.delete-modal`. Route `create`/`edit` tetap ada dan tetap berfungsi (form penuh memakai partial `_fields` yang sama), jadi flow aplikasi tidak berubah.
- Bug UI ditemukan saat U14: `schedules/index` memakai `@can('update', $schedule)` yang mencari `ShiftSchedulePolicy` (tidak ada), sehingga tombol ubah/hapus jadwal tidak pernah tampil walau gate `schedule.update` mengizinkan. Diganti ke `@can('schedule.update', $schedule)` sesuai `Gate::define` di `AppServiceProvider`.
### U14-4 — paritas terukur dan kontras

Angka di bawah diambil dari computed style Chrome (1440x900), demo `master-items.html` (hasil `npx webpack` lalu disajikan statis) dibanding `/admin/items`.

- Header tabel: 12px / bobot 500 / `text-transform: none` / `letter-spacing: normal` / warna `#76513b` / padding 12px 24px — sama.
- Sel: 14px / `#50372a` / padding 16px 24px / tinggi baris 73px — sama.
- Tombol tambah: tinggi 44px, radius 8px, `#76513b`, 14px/500, padding 16px — sama.
- Tombol aksi baris: kotak 32x32, radius 8px, ikon SVG 20px, latar transparan — sama.
- Modal tambah/ubah: 672px, radius 24px, padding 32px, latar `#fbf8f3`, judul 24px/600 — sama. Input: tinggi 44px, radius 8px, border `#d3c3ae`, padding 10px 16px, teks 14px — sama. Footer: Batal 71x42, Simpan 87x42 (merah untuk hapus 77x42) — sama.
- Modal hapus: 584px, radius 24px, padding 40px — sama.
- Deviasi sengaja: judul modal hapus memakai nama data ("Hapus barang Biji Arabika?") alih-alih teks generik demo, supaya aktor tahu apa yang dihapus.
- Kontras (WCAG 1.4.3) diukur dari teks yang benar-benar dirender: 0 pelanggaran di `/login`, `/admin/branches`, `/admin/users`, `/admin/dashboard`, `/cash`, `/sop`, modal ubah, dan modal hapus. Placeholder diperbaiki: light `gray-400` (2,61:1) menjadi `gray-500` (6,58:1); dark `white/30` (2,69:1) menjadi `white/50` (5,31:1). Ini satu-satunya titik yang sengaja menyimpang dari demo karena demo gagal AA.

- `x-ui.table` menerima `class` per header (mis. `w-[28%]`), dan checkbox `x-ui.form-input` memakai `accent-brand-600` agar tidak biru bawaan Chrome.

### U15 — sidebar paritas demo

Diukur dengan CDP pada Chrome 1440x900 (demo `master-items.html` di :8090 vs aplikasi `/admin/items` di :8899), lalu diulang di 390x844 untuk mobile.

- Lebar: demo 320 px (terbuka) dan 90 px (rel ikon); aplikasi 320 px dan 90 px — sama. Padding samping 20 px, latar `#38251c`, border kanan `brand-900`, transisi `all 300ms` — sama.
- Butir menu: 279x40 px (terbuka) dan 49x40 px (rel), padding 8/12, gap 12, radius 8, teks 14px/500, ikon SVG 24px di `x=32` — sama di kedua keadaan, jadi ikon tidak bergeser saat dilipat.
- Header sidebar: tinggi 84 px; saat rel, logo teks disembunyikan, logo ikon tampil, dan header `justify-content: center` — sama. Label "MENU" berganti ikon titik-tiga, persis demo.
- Mobile: sidebar 320 px `fixed`, `-translate-x-full` saat tutup (x = -320) dan `translate-x-0` saat buka (x = 0); backdrop `bg-gray-900/50` + blur, `opacity 0`→`1` 300 ms, `pointer-events` mengikuti state — sama.
- Perilaku: satu tombol toggle untuk dua mode (desktop melipat, mobile menggeser drawer), klik backdrop/tombol X/tautan menutup drawer, layar melebar menutup drawer otomatis, dan hanya satu panel grup terbuka pada satu waktu (`aria-expanded` + `aria-controls`).
- Deviasi sengaja: demo menyimpan status sidebar di localStorage (`$persist`); aplikasi memakai cookie `sidebar` karena UI dilarang memakai localStorage. Tautan dan tombol grup diberi `title`/`aria-label` supaya tetap terbaca saat teks disembunyikan di rel ikon (demo tidak punya).

#### Revisi U15 (umpan balik pemilik produk)

- Jarak antar butir: sebelumnya tiap daftar memakai `mb-6` (24px) dan judul `mt-4`, sehingga antar grup 24px sementara demo 4px. Sekarang judul tanpa margin atas dan daftar `mb-1`, jadi posisi baris demo dan aplikasi sama: Dashboard y=120, induk grup y=164, anak pertama y=212 (jarak induk→anak 8px), pitch antar butir 44px.
- Tombol X di header sidebar dihapus (demo tidak punya). Drawer mobile ditutup via backdrop, klik di luar sidebar, tautan, atau saat layar melebar.
- Semua ikon menu memakai Heroicons outline 24px stroke 1.5 (13 ikon di `config/menu.php`), berlaku untuk semua role; `ShellParityTest` memastikan setiap ikon di config ada di peta sehingga role baru tidak bisa memakai ikon yang belum dipetakan.

#### U16 header paritas demo

Diukur dengan CDP pada Chrome 1440x900 (demo `master-items.html` di :8090 vs aplikasi `/admin/items` di :8899).

- Tinggi header: 77 px di demo dan 77 px di aplikasi. Angka ini datang dari padding demo (`py-3` mobile, `xl:py-4`) ditambah tombol 44 px, bukan `h-16` seperti sebelumnya (64 px).
- Tombol hamburger: 44x44 px di `x=344`, radius 10 px, border 1 px — sama. Di bawah 1024 px tombol mengecil ke 40 px (`size-10 lg:size-11`), sama demo.
- Kotak pencarian desktop: 430x44 px di `x=404` (`xl:w-107.5`), ikon kaca pembesar 20 px, chip `⌘K` di kanan — sama. Demo memakai kotak ini sebagai hiasan; di aplikasi ia benar-benar menyaring tautan sidebar yang dirender untuk role aktif (Enter membuka hasil pertama, `Ctrl/Cmd+K` fokus). Deviasi sengaja karena demo tidak punya backend.
- Blok kanan (tema, notifikasi, pengguna) rata kanan pada `1440-24=1416`; selisih 10 px yang terukur di aplikasi berasal dari scrollbar halaman, bukan padding.
- Tombol tema dan notifikasi 44x44 px, jarak antar tombol 8 px (`gap-2 2xsm:gap-3`), titik notifikasi oranye menempel di pojok kanan-atas tombol — sama.
- Tombol pengguna: avatar 44 px `rounded-lg` (demo `rounded-lg`, sebelumnya aplikasi `rounded-full`), nama satu baris `text-sm/500` lalu panah 20 px yang berputar saat menu terbuka; dropdown `w-65` (260 px) dengan header nama+email, pemisah, "Edit profil", "Keluar" — sama strukturnya.
- Di bawah 1280 px blok kanan pindah ke baris kedua yang tersembunyi, dibuka lewat tombol titik-tiga di baris pertama (`hidden` → `flex`, `shadow-theme-md`, tinggi 76 px) — sama demo. Tidak ada tombol X.
- Perbedaan yang tersisa dan disengaja: tema default aplikasi gelap sementara demo terang; avatar aplikasi memakai inisial bila pengguna belum unggah foto. Keduanya soal data, bukan geometri.

#### U16 lanjutan: posisi dropdown header lintas breakpoint

Sebelum diperbaiki, panel notifikasi memakai `absolute right-0` sehingga menempel pada pemicunya di baris kedua header. Pemicu ada di kiri baris itu, jadi panel melebar keluar layar: terukur `x = -230` pada 390x844, `x = -241` pada 768x1024, dan `x = -241` pada 1024x768 (demo: `x = 32`, `76`, `76`). Di desktop 1280 dan 1440 posisi sudah benar.

Perbaikan mengikuti mekanisme demo (`@floating-ui/dom` di `dropdown.js`): panel `fixed`, jarak 8 px, rata kanan pemicu; bila melewati tepi kiri pindah rata kiri pemicu, lalu dijepit 8 px di dalam layar. Posisi dihitung ulang saat `resize` dan `scroll`.

Hasil ukur setelah perbaikan (panel, px):

- 390x844: demo 32/133/350x519, aplikasi 32/133/350x519 — sama.
- 600x900: demo 76/133/350x519, aplikasi 76/133/350x519 — sama.
- 768x1024: demo 76/133/361x519, aplikasi 76/133/361x519 — sama.
- 1024x768: demo 76/137/361x519, aplikasi 76/137/361x519 — sama.
- 1280x800: demo 637/68, aplikasi 742/68 — selisih 105 px karena lebar chip pengguna berbeda (demo "Musharof Chowdhury", aplikasi "Admin"); panel tetap rata kanan pemicunya masing-masing.
- 1440x900: demo 797/68, aplikasi 902/68 — sebab sama.

Menu pengguna juga identik di semua breakpoint (390: 110/133/260x206; 1024x500: 734/137/260x206; 1440x600: 1146/68/260x206).

Deviasi sengaja, layar pendek: demo membiarkan panel meluber ke bawah (390x480 meluber 172 px, 1024x500 meluber 27 px, 320x568 meluber 84 px). Aplikasi memendekkan panel ke tinggi layar dikurangi 16 px dan mengizinkan gulir, jadi tidak ada isi terpotong: 390x480 jadi 350x464 di `y=8`, 1024x500 jadi 361x484 di `y=8`, 320x568 tetap 304x519 di `y=41` (masih muat).

#### U18 pagination tabel (paritas demo)

Footer tabel demo terdiri dari dua klaster: kiri "Baris per halaman" + select 5/10/20 dan teks "Menampilkan X - Y dari N"; kanan tombol panah plus maksimal lima nomor halaman dengan jendela bergeser (`master-data-table.js`: `pageSize: 5`, `visiblePageCount` 5). Komponen `x-ui.pagination` lama memakai kotak bergaris dan teks berbeda, dan seluruh controller memakai angka tetap (`paginate(15)`), tanpa pilihan ukuran halaman.

Sesudah perubahan:

- `x-ui.pagination` memakai markup dan kelas yang sama dengan demo (footer `flex flex-col ... px-5 py-4 sm:flex-row sm:justify-between sm:px-6`, tombol `size-9` tanpa garis, halaman aktif `bg-brand-500 text-white dark:bg-brand-300 dark:text-brand-950`, aria-label "Navigasi halaman tabel", "Ke halaman N", "Halaman sebelumnya/berikutnya").
- Ukuran halaman fungsional: select mengirim GET `per_page` (5/10/20) sambil membawa filter lain sebagai input tersembunyi; `App\Support\PerPage::resolve()` membatasi nilai dan dipakai 24 controller. Default 10 (demo 5) — satu konstanta bila ingin disamakan.
- 22 pembungkus `border-t ... p-5` dihapus agar footer menempel kartu seperti demo. Terukur di 1440: tinggi footer 69 px, padding 16/24, garis atas 1 px, select 80x36 (dilebarkan dari `w-16` demo supaya "10"/"20" tidak terpotong), tombol halaman 36x36 — sama dengan demo kecuali lebar select. Di 390: footer menumpuk, tinggi 149 px, sama dengan demo.
- Tabel arus kas kini dipecah per halaman (`LengthAwarePaginator`), total dan tren tetap dari seluruh baris.
- Daftar tukar shift staf dan persetujuan manager ikut dipaginasi.

Sengaja tidak dipaginasi: laporan agregat dengan jumlah baris tetap (Audit 12 Bulan = 12 baris, Laba Rugi per kategori), dan tabel anak pada halaman detail (item pembelian, item transfer, item pemakaian, kriteria penilaian, diff log aktivitas) yang jumlahnya terikat satu dokumen induk.

##### U18b cakupan penuh + ukuran halaman bisa dipilih

Permintaan lanjutan: bawaan 10 baris, tapi pengguna bisa memilih 15 lewat dropdown, dan setiap tabel di aplikasi harus punya pagination.

- `PerPage::OPTIONS` kini `[10, 15, 25, 50]` (bawaan 10). Dropdown demo memakai 5/10/20; pilihan diganti karena permintaan eksplisit — markup dan perilakunya tetap sama.
- `App\Support\Tabel::dari()` memecah kumpulan baris (array/Collection) jadi `LengthAwarePaginator` dengan nama penanda halaman sendiri, dipakai untuk tabel laporan dan tabel anak yang sudah dihitung lebih dulu.
- Tabel yang sebelumnya satu halaman penuh dan sekarang dipaginasi: rekap bulanan, kategori, dan saldo per akun di Audit 12 Bulan; periode dan kategori di Laba Rugi; rincian log aktivitas; rincian transfer; rincian pemakaian stok; rincian pengajuan pembelian; rincian skor penilaian; draft kas pada halaman penerimaan barang.
- Halaman yang memuat beberapa tabel memakai penanda halaman berbeda (`bulan_page`, `kategori_page`, `akun_page`, `periode_page`, `kategori_page`, `barang_page`, `skor_page`, `perubahan_page`, `draft_page`) supaya nomor halaman tidak saling menimpa; select `per_page` membuang semua penanda `*_page` agar tidak tersisa halaman lama.
- Dikecualikan dengan sengaja: tabel grid input penerimaan barang (`items[i][qty_received]`). Memecahnya per halaman membuat baris di halaman lain tidak ikut terkirim saat formulir disimpan.
- Baris total pada rekap bulanan hanya tampil di halaman terakhir agar tidak terbaca sebagai total per halaman.

Bukti: `PaginationTest` 11 test (batas ukuran halaman, `per_page=15/25/50`, penjaga statis bahwa setiap view bertabel punya footer) dan `PaginationDetailTest` 3 test (transfer 12 baris → 10 + halaman 2, pemakaian 12 baris, pengajuan 12 baris tetap mengirim 24 input formulir). Suite penuh 707 test / 706 lulus / 1 dilewati / 3468 assertion. Diukur lewat CDP: `/admin/items` bawaan 10 baris dengan opsi 10/15/25/50; `/admin/users?per_page=15` menampilkan "Menampilkan 1 - 15 dari 17" dengan dua halaman; footer 1440 tinggi 69 px, 390 tinggi 149 px — sama dengan demo.

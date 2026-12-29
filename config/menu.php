<?php

use App\Enums\StaffMenu;

return [
    [
        'group' => 'Utama',
        'items' => [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'grid', 'roles' => ['admin']],
            ['label' => 'Dashboard', 'route' => 'manager.dashboard', 'icon' => 'grid', 'roles' => ['manager']],
            ['label' => 'Dashboard', 'route' => 'staff.dashboard', 'icon' => 'grid', 'roles' => ['staf']],
            ['label' => 'Dashboard', 'route' => 'compro.dashboard', 'icon' => 'grid', 'roles' => ['admin_compro']],
        ],
    ],
    [
        'group' => 'Master Data',
        'icon' => 'circle-stack',
        'items' => [
            ['label' => 'Master Cabang', 'route' => 'branches.index', 'icon' => 'store', 'roles' => ['admin']],
            ['label' => 'Master Pengguna', 'route' => 'users.index', 'icon' => 'users', 'roles' => ['admin', 'manager'], 'divisions' => ['operasional']],
            ['label' => 'Master Barang', 'route' => 'items.index', 'icon' => 'box', 'roles' => ['admin', 'manager'], 'divisions' => ['purchasing']],
        ],
    ],
    [
        'group' => 'Operasional',
        'icon' => 'cube',
        'items' => [
            ['label' => 'Jadwal Shift', 'route' => 'shifts.index', 'icon' => 'calendar', 'roles' => ['admin', 'manager'], 'divisions' => ['operasional']],
            ['label' => 'Jadwal Staf', 'route' => 'schedules.index', 'icon' => 'calendar', 'roles' => ['admin', 'manager'], 'divisions' => ['operasional']],
            ['label' => 'Persetujuan Tukar Shift', 'route' => 'shift-swaps.manager.index', 'icon' => 'swap', 'roles' => ['manager'], 'divisions' => ['operasional']],
            ['label' => 'Presensi', 'route' => 'attendance.index', 'icon' => 'clock', 'roles' => ['staf']],
            ['label' => 'Cuti & Izin', 'route' => 'leaves.index', 'icon' => 'file', 'roles' => ['staf']],
            ['label' => 'Persetujuan Cuti', 'route' => 'leaves.approvals', 'icon' => 'file', 'roles' => ['admin', 'manager'], 'divisions' => ['operasional']],
            ['label' => 'Rekap Cuti & Presensi', 'route' => 'leaves.report', 'icon' => 'file', 'roles' => ['admin', 'manager'], 'divisions' => ['operasional']],
            ['label' => 'Transaksi Kas', 'route' => 'manager.cash.index', 'icon' => 'wallet', 'roles' => ['admin', 'manager'], 'divisions' => ['keuangan']],
            ['label' => 'Draft Kas', 'route' => 'cash.drafts.index', 'icon' => 'file', 'roles' => ['admin', 'manager'], 'divisions' => ['keuangan']],
            ['label' => 'Arus Kas', 'route' => 'cash.flow', 'icon' => 'chart', 'roles' => ['admin', 'manager'], 'divisions' => ['keuangan']],
            ['label' => 'Akun Kas', 'route' => 'cash.accounts.index', 'icon' => 'wallet', 'roles' => ['admin', 'manager'], 'divisions' => ['keuangan']],
            ['label' => 'Kategori Pengeluaran', 'route' => 'cash.categories.index', 'icon' => 'list', 'roles' => ['admin', 'manager'], 'divisions' => ['keuangan']],
            ['label' => 'Laba Rugi', 'route' => 'cash.profit-loss', 'icon' => 'chart', 'roles' => ['admin']],
            ['label' => 'Audit 12 Bulan', 'route' => 'cash.audit', 'icon' => 'chart', 'roles' => ['admin', 'manager'], 'divisions' => ['keuangan']],
            ['label' => 'Stok Cabang', 'route' => 'stock.index', 'icon' => 'box', 'roles' => ['admin', 'manager'], 'divisions' => ['purchasing']],
            ['label' => 'Pergerakan Stok', 'route' => 'stock.movements', 'icon' => 'list', 'roles' => ['admin', 'manager'], 'divisions' => ['purchasing']],
            ['label' => 'Pengajuan Pembelian', 'route' => 'purchases.index', 'icon' => 'cart', 'roles' => ['admin', 'manager'], 'divisions' => ['purchasing']],
            ['label' => 'Transfer Stok', 'route' => 'transfers.index', 'icon' => 'swap', 'roles' => ['admin', 'manager'], 'divisions' => ['purchasing']],
            ['label' => 'Penilaian Karyawan', 'route' => 'evaluations.index', 'icon' => 'star', 'roles' => ['admin', 'manager'], 'divisions' => ['operasional']],
            ['label' => 'SOP & Resep', 'route' => 'sop.index', 'icon' => 'file', 'roles' => ['admin', 'manager', 'staf'], 'divisions' => ['operasional']],
            ['label' => 'Log Aktivitas', 'route' => 'activity.index', 'icon' => 'list', 'roles' => ['admin', 'manager']],
        ],
    ],
    [
        'group' => 'Menu Staf',
        'items' => [
            ['label' => StaffMenu::PemakaianStok->label(), 'route' => 'staff.stock-usage.index', 'icon' => 'box', 'roles' => ['staf'], 'menu' => StaffMenu::PemakaianStok->value],
            ['label' => StaffMenu::PengajuanPembelian->label(), 'route' => 'staff.purchase-requests.index', 'icon' => 'cart', 'roles' => ['staf'], 'menu' => StaffMenu::PengajuanPembelian->value],
            ['label' => StaffMenu::TukarShift->label(), 'route' => 'shift-swaps.index', 'icon' => 'swap', 'roles' => ['staf'], 'menu' => StaffMenu::TukarShift->value],
            ['label' => StaffMenu::LogAktivitas->label(), 'route' => 'activity.index', 'icon' => 'list', 'roles' => ['staf'], 'menu' => StaffMenu::LogAktivitas->value],
            ['label' => StaffMenu::PenilaianKaryawan->label(), 'route' => 'staff.evaluations.index', 'icon' => 'star', 'roles' => ['staf'], 'menu' => StaffMenu::PenilaianKaryawan->value],
        ],
    ],
    [
        'group' => 'Company Profile',
        'items' => [
            ['label' => 'Profil Perusahaan', 'route' => 'compro.profile.edit', 'icon' => 'store', 'roles' => ['admin_compro']],
            ['label' => 'Berita', 'route' => 'compro.posts.index', 'icon' => 'file', 'roles' => ['admin_compro']],
        ],
    ],
    [
        'group' => 'Pengaturan Sistem',
        'flat' => true,
        'icon' => 'cog-6-tooth',
        'items' => [
            ['label' => 'Pengaturan Sistem', 'route' => 'settings.index', 'icon' => 'cog-6-tooth', 'roles' => ['admin', 'manager'], 'divisions' => ['operasional']],
        ],
    ],
];

import Alpine from 'alpinejs';

import './attendance-camera.js';
import './datepicker.js';

// Pratinjau berkas dipakai semua form unggah: tampilkan gambar, ganti, atau hapus
// sebelum dikirim. Tidak ada penyimpanan browser; URL objek dilepas setiap ganti.
Alpine.data('filePicker', ({ multiple = false } = {}) => ({
    multiple,
    items: [],
    pick() {
        this.$refs.input?.click();
    },
    onChange(event) {
        this.load(event.target.files);
    },
    sync() {
        this.load(this.$refs.input?.files ?? []);
    },
    load(fileList) {
        this.release();
        this.items = Array.from(fileList ?? []).map((file) => ({
            key: `${file.name}-${file.size}-${Math.random().toString(36).slice(2, 8)}`,
            name: file.name,
            size: this.formatSize(file.size),
            url: file.type.startsWith('image/') ? URL.createObjectURL(file) : null,
        }));
    },
    remove(index) {
        const input = this.$refs.input;
        const transfer = new DataTransfer();
        Array.from(input?.files ?? []).forEach((file, i) => {
            if (i !== index) transfer.items.add(file);
        });
        if (input) input.files = transfer.files;

        const [removed] = this.items.splice(index, 1);
        if (removed?.url) URL.revokeObjectURL(removed.url);
    },
    clearAll() {
        if (this.$refs.input) this.$refs.input.value = '';
        this.release();
        this.items = [];
    },
    release() {
        this.items.forEach((item) => item.url && URL.revokeObjectURL(item.url));
    },
    formatSize(bytes) {
        if (bytes >= 1048576) return `${(bytes / 1048576).toFixed(1)} MB`;
        if (bytes >= 1024) return `${Math.round(bytes / 1024)} KB`;

        return `${bytes} B`;
    },
}));

window.Alpine = Alpine;
Alpine.start();

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const openEye = button.querySelector('[data-password-eye-open]');
    const offEye = button.querySelector('[data-password-eye-off]');

    if (!input) {
        return;
    }

    button.addEventListener('click', () => {
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        openEye?.classList.toggle('hidden', isPassword);
        offEye?.classList.toggle('hidden', !isPassword);
        button.setAttribute(
            'aria-label',
            isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi',
        );
    });
});

const syncThemeIcons = () => {
    const isDark = document.documentElement.classList.contains('dark');
    document.querySelector('[data-theme-sun]')?.classList.toggle('hidden', isDark);
    document.querySelector('[data-theme-moon]')?.classList.toggle('hidden', !isDark);
};

syncThemeIcons();

document.querySelector('[data-theme-toggle]')?.addEventListener('click', () => {
    const isDark = document.documentElement.classList.toggle('dark');
    // Preferensi tema disimpan di cookie agar server bisa merender kelas dark.
    document.cookie = `theme=${isDark ? 'dark' : 'light'}; path=/; max-age=31536000; samesite=lax`;
    syncThemeIcons();
});

const sidebar = document.querySelector('[data-sidebar]');
const sidebarBackdrop = document.querySelector('[data-sidebar-backdrop]');
const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
const isDesktopSidebar = () => window.innerWidth >= 1280;

const setSidebarCookie = (collapsed) => {
    document.cookie = `sidebar=${collapsed ? 'collapsed' : 'open'}; path=/; max-age=31536000; samesite=lax`;
};

// Status buka dipublikasikan ke atribut ARIA: pembaca layar tahu drawer
// terbuka/tertutup, dan menu yang tergeser keluar layar tidak bisa difokus.
const syncSidebarA11y = () => {
    if (!sidebar) {
        return;
    }

    const terbuka = isDesktopSidebar() ? sidebar.dataset.collapsed !== 'true' : sidebar.dataset.mobileOpen === 'true';

    sidebarToggle?.setAttribute('aria-expanded', String(terbuka));
    sidebar.setAttribute('aria-hidden', String(!terbuka && !isDesktopSidebar()));
    sidebar.toggleAttribute('inert', !terbuka && !isDesktopSidebar());
};

const syncSidebarIcons = (open) => {
    document.querySelector('[data-sidebar-menu-icon]')?.classList.toggle('hidden', open);
    document.querySelector('[data-sidebar-close-icon]')?.classList.toggle('hidden', !open);
    syncSidebarA11y();
};

const setCollapsed = (collapsed) => {
    if (!sidebar) {
        return;
    }

    sidebar.dataset.collapsed = String(collapsed);
    setSidebarCookie(collapsed);
    syncSidebarA11y();
};

// Mobile: drawer masuk/keluar lewat translate + backdrop fade, bukan display.
// Status disimpan di dataset supaya tidak bentrok dengan kelas translate dari desktop.
const setMobileOpen = (open) => {
    if (!sidebar) {
        return;
    }

    sidebar.dataset.mobileOpen = String(open);
    sidebar.classList.toggle('translate-x-0', open);
    sidebar.classList.toggle('-translate-x-full', !open);
    sidebarBackdrop?.classList.toggle('opacity-0', !open);
    sidebarBackdrop?.classList.toggle('pointer-events-none', !open);
    syncSidebarIcons(open);
};

const closeSidebar = () => setMobileOpen(false);

sidebarToggle?.addEventListener('click', () => {
    if (!sidebar) {
        return;
    }

    if (isDesktopSidebar()) {
        setCollapsed(sidebar.dataset.collapsed !== 'true');

        return;
    }

    setMobileOpen(sidebar.dataset.mobileOpen !== 'true');
});

sidebarBackdrop?.addEventListener('click', closeSidebar);

// Demo tidak punya tombol X: klik di luar sidebar juga menutup drawer.
document.addEventListener('click', (event) => {
    if (!sidebar || sidebar.dataset.mobileOpen !== 'true') {
        return;
    }

    const target = event.target;

    if (!(target instanceof Element) || target.closest('[data-sidebar]') || target.closest('[data-sidebar-toggle]')) {
        return;
    }

    closeSidebar();
});

// Ganti mode layar: drawer mobile ditutup supaya translate tidak menggantung.
window.addEventListener('resize', () => {
    if (isDesktopSidebar()) {
        closeSidebar();
    }

    syncSidebarA11y();
});

// Escape menutup drawer mobile dan mengembalikan fokus ke tombol pembukanya.
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || isDesktopSidebar() || sidebar?.dataset.mobileOpen !== 'true') {
        return;
    }

    closeSidebar();
    sidebarToggle?.focus();
});

syncSidebarA11y();

// Di HP sidebar menutup sendiri setelah navigasi supaya konten langsung terlihat.
sidebar?.querySelectorAll('a[data-sidebar-item][href]').forEach((tautan) => {
    tautan.addEventListener('click', () => {
        if (!isDesktopSidebar()) {
            closeSidebar();
        }
    });
});

// Konten dan sidebar bergulir di kontainernya sendiri, bukan di window, jadi
// browser tidak memulihkan posisinya saat kembali dari halaman lain. Tanpa ini
// halaman master data terasa "ngulang dari atas" tiap kali dibuka lagi.
const navSidebar = document.querySelector('[data-sidebar-nav]');
const areaGulir = document.querySelector('[data-scroll-area]');

const bacaPosisi = (kunci) => {
    try {
        const nilai = window.sessionStorage.getItem(kunci);

        return nilai === null ? null : Number(nilai);
    } catch {
        return null;
    }
};

const simpanPosisi = (kunci, nilai) => {
    try {
        window.sessionStorage.setItem(kunci, String(Math.round(nilai)));
    } catch {
        // Mode privat atau kuota penuh: gulir tetap jalan, hanya tidak diingat.
    }
};

const pantauGulir = (elemen, kunci) => {
    if (!elemen) {
        return null;
    }

    let jeda;

    elemen.addEventListener(
        'scroll',
        () => {
            window.clearTimeout(jeda);
            jeda = window.setTimeout(() => simpanPosisi(kunci, elemen.scrollTop), 120);
        },
        { passive: true },
    );

    window.addEventListener('pagehide', () => simpanPosisi(kunci, elemen.scrollTop));

    return {
        pulihkan: () => {
            const posisi = bacaPosisi(kunci);

            if (posisi !== null) {
                elemen.scrollTop = posisi;
            }
        },
    };
};

const pantauSidebar = pantauGulir(navSidebar, 'gulir:sidebar');
const pantauKonten = pantauGulir(areaGulir, `gulir:konten:${window.location.pathname}${window.location.search}`);

if (pantauSidebar) {
    pantauSidebar.pulihkan();

    // Grup menu lain bisa terbuka/tertutup antar halaman, jadi pastikan item
    // aktif tetap kelihatan walaupun posisi gulir lama sudah dipulihkan.
    const itemAktif = navSidebar?.querySelector('[aria-current="page"]');
    const kotakNav = navSidebar?.getBoundingClientRect();
    const kotakItem = itemAktif?.getBoundingClientRect();

    if (itemAktif && kotakNav && kotakItem && (kotakItem.top < kotakNav.top || kotakItem.bottom > kotakNav.bottom)) {
        itemAktif.scrollIntoView({ block: 'nearest' });
        simpanPosisi('gulir:sidebar', navSidebar.scrollTop);
    }
}

// Kembali ke halaman sebelumnya atau reload: konten kembali ke posisi terakhir.
// Navigasi biasa ke halaman baru tetap mulai dari atas.
const tipeNavigasi = () => performance.getEntriesByType('navigation')[0]?.type ?? 'navigate';
const pulihkanKonten = () => {
    if (['back_forward', 'reload'].includes(tipeNavigasi())) {
        pantauKonten?.pulihkan();
    }
};

pulihkanKonten();

window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        pantauSidebar?.pulihkan();
        pantauKonten?.pulihkan();
    }
});

// Grup menu: satu panel terbuka, tinggi dianimasikan lewat .menu-panel.
const menuGroups = sidebar ? [...sidebar.querySelectorAll('[data-menu-group-btn]')] : [];

// Sorotan induk mengikuti status buka, sama seperti demo: grup tertutup tidak
// ikut menyala walau salah satu anaknya sedang dibuka.
const paintMenuGroup = (button, open) => {
    const panel = document.getElementById(button.getAttribute('aria-controls') ?? '');

    button.setAttribute('aria-expanded', String(open));
    panel?.setAttribute('data-open', String(open));
    button.classList.toggle('menu-item-active', open);
    button.classList.toggle('menu-item-inactive', !open);

    const ikon = button.querySelector('svg');
    if (ikon) {
        ikon.classList.toggle('menu-item-icon-active', open);
        ikon.classList.toggle('menu-item-icon-inactive', !open);
    }

    const panah = button.querySelector('.menu-item-arrow');
    if (panah) {
        panah.classList.toggle('menu-item-arrow-active', open);
        panah.classList.toggle('menu-item-arrow-inactive', !open);
    }
};

menuGroups.forEach((button) => {
    paintMenuGroup(button, button.getAttribute('aria-expanded') === 'true');

    button.addEventListener('click', () => {
        const akanBuka = button.getAttribute('aria-expanded') !== 'true';

        menuGroups.forEach((lain) => {
            if (lain !== button) {
                paintMenuGroup(lain, false);
            }
        });
        paintMenuGroup(button, akanBuka);
    });
});

const dropdownAnimations = new WeakMap();
const dropdownTimers = new WeakMap();

// Panel melayang gaya demo (@floating-ui): fixed, jarak 8px dari pemicu,
// membalik ke atas bila bawah tidak muat, dan selalu 8px di dalam layar.
const posisikanMengambang = (pemicu, panel, jarak = 8, tepi = 8) => {
    if (!pemicu || !panel || panel.classList.contains('hidden')) {
        return;
    }

    const r = pemicu.getBoundingClientRect();
    const lebar = panel.offsetWidth;
    const tinggi = panel.offsetHeight;
    const layarL = window.innerWidth;
    const layarT = window.innerHeight;

    const muatBawah = layarT - r.bottom - jarak - tepi;
    const muatAtas = r.top - jarak - tepi;
    const keBawah = tinggi <= muatBawah || muatBawah >= muatAtas;

    let atas = keBawah ? r.bottom + jarak : r.top - jarak - tinggi;
    // Demo (floating-ui flip + shift): rata kanan pemicu; kalau melewati tepi kiri,
    // pindah rata kiri pemicu, lalu dijepit 8px di dalam layar.
    let kiri = r.right - lebar;
    const rataKanan = kiri >= tepi;

    if (!rataKanan) {
        kiri = r.left;
    }

    kiri = Math.min(Math.max(kiri, tepi), Math.max(tepi, layarL - lebar - tepi));
    atas = Math.min(Math.max(atas, tepi), Math.max(tepi, layarT - tinggi - tepi));

    // Layar pendek: panel dipendekkan dan bisa digulir supaya isinya tidak terpotong.
    const batasTinggi = layarT - tepi * 2;
    const terlaluTinggi = tinggi > batasTinggi;

    if (terlaluTinggi) {
        atas = tepi;
    }

    Object.assign(panel.style, {
        position: 'fixed',
        left: `${Math.round(kiri)}px`,
        top: `${Math.round(atas)}px`,
        maxHeight: terlaluTinggi ? `${batasTinggi}px` : '',
        overflowY: terlaluTinggi ? 'auto' : '',
        transformOrigin: `${keBawah ? 'top' : 'bottom'} ${rataKanan ? 'right' : 'left'}`,
    });
};

const panelTerbuka = () => [...document.querySelectorAll('[data-notification-menu], [data-user-menu-content]')].filter((panel) => !panel.classList.contains('hidden'));

const segarkanPosisiPanel = () => {
    panelTerbuka().forEach((panel) => {
        const wadah = panel.closest('[data-notification], [data-user-menu]');
        posisikanMengambang(wadah?.querySelector('button'), panel);
    });
};

['resize', 'scroll'].forEach((peristiwa) => window.addEventListener(peristiwa, segarkanPosisiPanel, { passive: true }));

const animateDropdown = (content, open) => {
    dropdownAnimations.get(content)?.cancel();
    const pendingTimer = dropdownTimers.get(content);
    if (pendingTimer) {
        window.clearTimeout(pendingTimer);
        dropdownTimers.delete(content);
    }

    if (open) {
        content.classList.remove('hidden');
        content.classList.add('flex');
        content.style.transformOrigin = 'top right';
        const animation = content.animate(
            [
                { opacity: 0, transform: 'scale(.95)' },
                { opacity: 1, transform: 'scale(1)' },
            ],
            { duration: 100, easing: 'ease-out', fill: 'none' },
        );
        dropdownAnimations.set(content, animation);
        return;
    }

    if (content.classList.contains('hidden')) return;
    content.style.transformOrigin = 'top right';
    const animation = content.animate(
        [
            { opacity: 1, transform: 'scale(1)' },
            { opacity: 0, transform: 'scale(.95)' },
        ],
        { duration: 75, easing: 'ease-in', fill: 'none' },
    );
    dropdownAnimations.set(content, animation);
    const timer = window.setTimeout(() => {
        content.classList.add('hidden');
        content.classList.remove('flex');
        dropdownTimers.delete(content);
    }, 75);
    dropdownTimers.set(content, timer);
};

document.querySelectorAll('[data-notification], [data-user-menu]').forEach((container) => {
    const content = container.querySelector('[data-notification-menu], [data-user-menu-content]');
    const toggles = container.querySelectorAll('[data-notification-toggle], [data-user-menu-toggle]');

    const setOpen = (open) => {
        if (!content) return;
        animateDropdown(content, open);
        toggles.forEach((button) => button.setAttribute('aria-expanded', String(open)));
        // Panah di tombol pengguna berputar seperti demo.
        container.querySelector('[data-user-chevron]')?.classList.toggle('rotate-180', open);

        if (open) {
            posisikanMengambang(container.querySelector('button'), content);
        }
    };

    toggles.forEach((button) => {
        button.addEventListener('click', (event) => {
            event.stopPropagation();
            const willOpen = content.classList.contains('hidden');

            document.querySelectorAll('[data-notification-menu], [data-user-menu-content]').forEach((menu) => {
                if (menu !== content && !menu.classList.contains('hidden')) {
                    animateDropdown(menu, false);
                    menu.closest('[data-notification], [data-user-menu]')
                        ?.querySelectorAll('[aria-expanded]')
                        .forEach((control) => control.setAttribute('aria-expanded', 'false'));
                }
            });
            setOpen(willOpen);
        });
    });

    content?.addEventListener('dropdown-close', () => setOpen(false));
});

// Mobile: tombol titik-tiga membuka blok kanan (tema, notifikasi, pengguna).
document.querySelector('[data-header-apps-toggle]')?.addEventListener('click', () => {
    const panel = document.querySelector('[data-header-apps]');

    if (!panel) {
        return;
    }

    panel.classList.toggle('hidden');
    panel.classList.toggle('flex');
});

// Pencarian header: menyaring tautan sidebar yang dirender untuk role aktif.
(() => {
    const form = document.querySelector('[data-global-search]');
    const input = document.querySelector('[data-global-search-input]');
    const hasil = document.querySelector('[data-global-search-results]');
    const tautan = [];

    const kumpulkan = () => {
        if (tautan.length > 0) {
            return tautan;
        }

        document.querySelectorAll('a[data-sidebar-item][href]').forEach((anchor) => {
            tautan.push({ label: anchor.dataset.sidebarLabel ?? anchor.textContent.trim(), href: anchor.getAttribute('href') });
        });

        return tautan;
    };

    const sembunyikan = () => {
        hasil?.classList.add('hidden');
        hasil?.classList.remove('flex');
    };

    const tampilkan = (daftar) => {
        if (!hasil) {
            return;
        }

        hasil.replaceChildren();

        daftar.slice(0, 8).forEach(({ label, href }) => {
            const tautanHasil = document.createElement('a');
            tautanHasil.href = href;
            tautanHasil.textContent = label;
            tautanHasil.className = 'block rounded-lg px-3 py-2 text-sm text-gray-700 transition-colors hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5';
            hasil.appendChild(tautanHasil);
        });

        hasil.classList.toggle('hidden', daftar.length === 0);
        hasil.classList.toggle('flex', daftar.length > 0);
    };

    const cari = (kata) => {
        const kunci = kata.trim().toLowerCase();

        if (kunci === '') {
            sembunyikan();

            return [];
        }

        return kumpulkan().filter(({ label }) => label.toLowerCase().includes(kunci));
    };

    input?.addEventListener('input', () => tampilkan(cari(input.value)));
    input?.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            sembunyikan();
            input.blur();
        }

        if (event.key === 'Enter') {
            event.preventDefault();
            const [pertama] = cari(input.value);

            if (pertama) {
                window.location.href = pertama.href;
            }
        }
    });

    form?.addEventListener('submit', (event) => event.preventDefault());

    document.addEventListener('click', (event) => {
        if (!form?.contains(event.target)) {
            sembunyikan();
        }
    });

    // ⌘K / Ctrl+K seperti demo.
    window.addEventListener('keydown', (event) => {
        if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            input?.focus();
        }
    });
})();

document.addEventListener('click', (event) => {
    document.querySelectorAll('[data-notification], [data-user-menu]').forEach((container) => {
        if (!container.contains(event.target)) {
            container
                .querySelector('[data-notification-menu], [data-user-menu-content]')
                ?.dispatchEvent(new CustomEvent('dropdown-close'));
        }
    });
});

const setModalOpen = (modal, open) => {
    if (!modal) {
        return;
    }

    const id = modal.dataset.modal;
    const dialog = modal.querySelector(`[data-modal-dialog="${id}"]`);
    const backdrop = modal.querySelector(`[data-modal-backdrop="${id}"]`);

    if (open) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        backdrop?.classList.remove('modal-backdrop-leave');
        dialog?.classList.remove('modal-dialog-leave');
        requestAnimationFrame(() => {
            backdrop?.classList.add('modal-backdrop-enter');
            dialog?.classList.add('modal-dialog-enter');
        });
        // Komponen Alpine di dalam modal bisa menyetel ulang isian saat dibuka.
        modal.dispatchEvent(new CustomEvent('modal-open', { bubbles: true }));
    } else {
        backdrop?.classList.remove('modal-backdrop-enter');
        dialog?.classList.remove('modal-dialog-enter');
        backdrop?.classList.add('modal-backdrop-leave');
        dialog?.classList.add('modal-dialog-leave');
        window.setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            backdrop?.classList.remove('modal-backdrop-leave');
            dialog?.classList.remove('modal-dialog-leave');
        }, 100);
    }

    document.body.classList.toggle('overflow-hidden', open);
};

document.querySelector('[data-profile-edit-open]')?.addEventListener('click', () => {
    setModalOpen(document.querySelector('[data-modal="profile"]'), true);
});

document.querySelector('[data-password-modal-open]')?.addEventListener('click', () => {
    setModalOpen(document.querySelector('[data-modal="password"]'), true);
});

document.querySelectorAll('[data-modal-close], [data-modal-backdrop]').forEach((control) => {
    control.addEventListener('click', () => {
        const id = control.dataset.modalClose || control.dataset.modalBackdrop;
        setModalOpen(document.querySelector(`[data-modal="${id}"]`), false);
    });
});

// Modal generik: tombol apa pun bisa membuka modal lewat data-modal-open="id".
// Mode ubah mengirim data-action (URL update), data-method="PUT", data-title, dan
// data-fields (JSON nilai baris) — mode tambah cukup data-action URL store.
const isiFormModal = (modal, trigger) => {
    const form = modal.querySelector('[data-form-modal]');

    if (!form) {
        return;
    }

    form.reset();
    form.setAttribute('action', trigger.dataset.url || form.getAttribute('action') || '');

    const methodInput = form.querySelector('[data-modal-method]');

    if (methodInput) {
        methodInput.value = trigger.dataset.method || '';
    }

    if (!trigger.dataset.fields) {
        return;
    }

    let fields = {};

    try {
        fields = JSON.parse(trigger.dataset.fields);
    } catch {
        return;
    }

    Object.entries(fields).forEach(([name, value]) => {
        form.querySelectorAll(`[name="${name}"], [name="${name}[]"]`).forEach((control) => {
            if (control.name === 'password') {
                return;
            }

            if (control.type === 'checkbox') {
                control.checked = Array.isArray(value)
                    ? value.map(String).includes(control.value)
                    : Boolean(value);

                return;
            }

            if (control.tagName === 'SELECT') {
                control.value = value ?? '';
                control.dispatchEvent(new Event('change', { bubbles: true }));

                return;
            }

            control.value = value ?? '';
        });
    });
};

// Pemilih peran menentukan blok isian yang tampil (divisi vs cabang/menu staf).
const sinkronBlokPeran = (select) => {
    const modal = select.closest('[data-modal]');

    if (!modal) {
        return;
    }

    modal.querySelectorAll('[data-role-block]').forEach((blok) => {
        blok.classList.toggle('hidden', blok.dataset.roleBlock !== select.value);
    });
};

document.querySelectorAll('[data-role-switch]').forEach((select) => {
    select.addEventListener('change', () => sinkronBlokPeran(select));
    sinkronBlokPeran(select);
});

// Modal detail: mengisi bidang dari data-detail (JSON) tanpa halaman baru.
const isiDetailModal = (modal, mentah) => {
    let detail = {};

    try {
        detail = JSON.parse(mentah);
    } catch {
        return;
    }

    modal.querySelectorAll('[data-detail-field]').forEach((target) => {
        const nilai = detail[target.dataset.detailField];
        target.textContent = nilai === undefined || nilai === null || nilai === '' ? '-' : String(nilai);
    });

    const body = modal.querySelector('[data-detail-changes]');
    const kosong = modal.querySelector('[data-detail-empty]');

    if (body) {
        body.replaceChildren();

        const baris = Array.isArray(detail.changes) ? detail.changes : [];

        baris.forEach((ubah) => {
            const tr = document.createElement('tr');
            const sel = (teks, kelas) => {
                const td = document.createElement('td');
                td.className = kelas;
                td.textContent = teks === null || teks === undefined || teks === '' ? '—' : String(teks);

                return td;
            };

            tr.append(
                sel(ubah.field, 'table-td font-medium'),
                sel(ubah.before, 'table-td text-sm text-gray-600 dark:text-gray-400'),
                sel(ubah.after, 'table-td text-sm'),
            );
            body.append(tr);
        });

        const ada = baris.length > 0;
        body.closest('table')?.classList.toggle('hidden', !ada);
        kosong?.classList.toggle('hidden', ada);
    }
};

document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
        const modal = document.querySelector(`[data-modal="${trigger.dataset.modalOpen}"]`);

        if (!modal) {
            return;
        }

        isiFormModal(modal, trigger);

        if (trigger.dataset.detail) {
            isiDetailModal(modal, trigger.dataset.detail);
        }

        const deleteForm = modal.querySelector('[data-delete-form]');
        const aksiHapus = trigger.dataset.hapus || trigger.dataset.url;

        if (deleteForm && aksiHapus) {
            deleteForm.setAttribute('action', aksiHapus);
        }

        const deleteTarget = modal.querySelector('[data-delete-target]');

        if (deleteTarget) {
            deleteTarget.textContent = trigger.dataset.name || '';
        }

        const judul = modal.querySelector('[data-modal-title]');

        if (judul && trigger.dataset.title) {
            judul.textContent = trigger.dataset.title;
        }

        setModalOpen(modal, true);
        window.setTimeout(() => {
            modal.querySelector('input:not([type="hidden"]), select, textarea')?.focus();
        }, 120);
    });
});

// Modal yang dibuka ulang otomatis setelah validasi server gagal.
document.querySelectorAll('[data-modal-auto-open]').forEach((modal) => setModalOpen(modal, true));

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.querySelectorAll('[data-modal]:not(.hidden)').forEach((modal) => {
            setModalOpen(modal, false);
        });
    }
});

const dismissToast = (toast) => {
    if (!toast || toast.dataset.dismissing === 'true') {
        return;
    }

    toast.dataset.dismissing = 'true';
    toast.classList.add('translate-x-4', 'opacity-0');
    window.setTimeout(() => toast.remove(), 300);
};

const initializeToast = (toast) => {
    toast.querySelector('[data-toast-close]')?.addEventListener('click', () => {
        dismissToast(toast);
    });

    const duration = Number(toast.dataset.duration || 6000);
    if (duration > 0) {
        window.setTimeout(() => dismissToast(toast), duration);
    }
};

document.querySelectorAll('[data-toast]').forEach(initializeToast);

// Satu tumpukan tetap di kanan atas; toast baru masuk ke bawahnya supaya
// beberapa pesan sekaligus tidak saling menimpa.
const toastStack = () => {
    let stack = document.querySelector('[data-toast-stack]');

    if (!stack) {
        stack = document.createElement('div');
        stack.dataset.toastStack = '';
        stack.className =
            'pointer-events-none fixed top-5 right-5 z-999999 flex w-[calc(100%-2.5rem)] max-w-sm flex-col items-end gap-3';
        document.body.append(stack);
    }

    return stack;
};

const toastIcons = {
    success: '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg>',
    warning: '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4m0 4h.01"/><path d="M10.3 3.8 2.7 17a2 2 0 0 0 1.75 3h15.1a2 2 0 0 0 1.75-3L13.7 3.8a2 2 0 0 0-3.4 0Z"/></svg>',
    info: '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg>',
    error: '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16h.01M12 8v4"/><path d="M15.312 2a2 2 0 0 1 1.414.586l4.688 4.688A2 2 0 0 1 22 8.688v6.624a2 2 0 0 1-.586 1.414l-4.688 4.688A2 2 0 0 1 15.312 22H8.688a2 2 0 0 1-1.414-.586l-4.688-4.688A2 2 0 0 1 2 15.312V8.688a2 2 0 0 1 .586-1.414l4.688-4.688A2 2 0 0 1 8.688 2z"/></svg>',
};

window.TakanaToast = {
    show({
        type = 'error',
        title = 'Notifikasi',
        message = '',
        duration = 6000,
    } = {}) {
        const colors = {
            success: ['border-green-500/80', 'bg-green-50', 'text-green-500'],
            warning: ['border-amber-500/80', 'bg-amber-50', 'text-amber-500'],
            info: ['border-blue-500/80', 'bg-blue-50', 'text-blue-500'],
            error: ['border-red-500/80', 'bg-red-50', 'text-red-500'],
        };
        const [border, background, iconColor] = colors[type] || colors.error;
        const toast = document.createElement('div');
        toast.dataset.toast = '';
        toast.dataset.duration = String(duration);
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'assertive');
        toast.className = 'pointer-events-auto w-full max-w-sm transition-all duration-300';

        const card = document.createElement('div');
        card.className =
            `rounded-xl border ${border} ${background} p-4 shadow-2xl dark:bg-gray-900`;

        const row = document.createElement('div');
        row.className = 'flex items-start gap-3';

        const icon = document.createElement('div');
        icon.className = `mt-0.5 ${iconColor}`;
        icon.innerHTML = toastIcons[type] || toastIcons.error;

        const content = document.createElement('div');
        content.className = 'min-w-0 flex-1';
        const heading = document.createElement('h2');
        heading.className = 'text-sm font-semibold text-gray-800 dark:text-white/90';
        heading.textContent = title;
        const paragraph = document.createElement('p');
        paragraph.className = 'mt-1 text-sm leading-5 text-gray-600 dark:text-gray-400';
        paragraph.textContent = message;
        content.append(heading, paragraph);

        const close = document.createElement('button');
        close.type = 'button';
        close.dataset.toastClose = '';
        close.setAttribute('aria-label', 'Tutup notifikasi');
        close.className =
            'text-gray-400 transition hover:text-gray-700 dark:hover:text-gray-200';
        close.innerHTML =
            '<svg class="size-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M5 5l10 10M15 5 5 15"/></svg>';

        row.append(icon, content, close);
        card.append(row);
        toast.append(card);
        // Toast terbaru di paling atas tumpukan.
        toastStack().prepend(toast);
        initializeToast(toast);
    },
};

// ApexCharts hanya diunduh di halaman yang punya wadah grafik kas.
if (document.querySelector('[data-cash-chart]')) {
    import('./charts').then(({ initCashCharts }) => initCashCharts());
}

// Aksi massal pada tabel: checkbox pilih semua, tombol hapus terpilih, dan
// konfirmasi lewat modal (bukan window.confirm) seperti demo.
document.querySelectorAll('[data-bulk-all]').forEach((semua) => {
    const wadah = semua.closest('section') ?? document;
    // Tombol & modal bisa dirender di header halaman, di luar kartu tabel.
    const cari = (pemilih) => wadah.querySelector(pemilih) ?? document.querySelector(pemilih);
    const tombol = cari('[data-bulk-submit]');
    const hitungan = cari('[data-bulk-count]');
    const konfirmasi = cari('[data-bulk-confirm]');
    const hitunganModal = cari('[data-bulk-modal-count]');
    const form = tombol?.dataset.modalOpen
        ? wadah.querySelector(`#${tombol.dataset.modalOpen.replace('-konfirmasi', '')}`)
        : null;
    const baris = () => Array.from(wadah.querySelectorAll('[data-bulk-item]'));

    const segarkan = () => {
        const terpilih = baris().filter((k) => k.checked).length;

        if (hitungan) {
            hitungan.textContent = String(terpilih);
        }

        if (hitunganModal) {
            hitunganModal.textContent = String(terpilih);
        }

        if (tombol) {
            tombol.hidden = terpilih === 0;
            tombol.disabled = terpilih === 0;
        }

        semua.checked = terpilih > 0 && terpilih === baris().length;
        semua.indeterminate = terpilih > 0 && terpilih < baris().length;
    };

    semua.addEventListener('change', () => {
        baris().forEach((k) => { k.checked = semua.checked; });
        segarkan();
    });

    baris().forEach((k) => k.addEventListener('change', segarkan));

    konfirmasi?.addEventListener('click', () => {
        if (form) {
            form.submit();
        }
    });

    segarkan();
});

// Tampilkan nama file terpilih pada label Indonesia (input file native
// memakai teks Inggris "No file chosen" yang tidak bisa dilokalisasi).
document.querySelectorAll('[data-file-name]').forEach((target) => {
    const input = document.getElementById(target.dataset.fileName);

    if (! input) {
        return;
    }

    const kosong = target.textContent;

    input.addEventListener('change', () => {
        target.textContent = input.files?.[0]?.name ?? kosong;
    });
});

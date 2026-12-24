import Alpine from 'alpinejs';

import './attendance-camera.js';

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

const closeSidebar = () => {
    if (!sidebar) {
        return;
    }

    sidebar.classList.add('hidden');
    sidebar.classList.remove('flex');
    sidebarBackdrop?.classList.add('hidden');
    document.querySelector('[data-sidebar-menu-icon]')?.classList.remove('hidden');
    document.querySelector('[data-sidebar-close-icon]')?.classList.add('hidden');
};

document.querySelector('[data-sidebar-toggle]')?.addEventListener('click', () => {
    if (!sidebar) {
        return;
    }

    if (window.innerWidth >= 1024) {
        const isCollapsed = sidebar.dataset.collapsed === 'true';
        sidebar.dataset.collapsed = String(!isCollapsed);
        sidebar.classList.toggle('w-80', isCollapsed);
        sidebar.classList.toggle('w-22.5', !isCollapsed);
        sidebar.querySelectorAll('.menu-item-text, [data-sidebar-label]').forEach((label) => {
            label.classList.toggle('hidden', !isCollapsed);
        });
        sidebar.querySelector('[data-sidebar-brand]')?.classList.toggle(
            'justify-center',
            !isCollapsed,
        );
        return;
    }

    const isOpen = sidebar.classList.contains('flex');
    sidebar.classList.toggle('hidden', isOpen);
    sidebar.classList.toggle('flex', !isOpen);
    sidebarBackdrop?.classList.toggle('hidden', isOpen);
    document.querySelector('[data-sidebar-menu-icon]')?.classList.toggle('hidden', !isOpen);
    document.querySelector('[data-sidebar-close-icon]')?.classList.toggle('hidden', isOpen);
});

sidebarBackdrop?.addEventListener('click', closeSidebar);
document.querySelector('[data-sidebar-close]')?.addEventListener('click', closeSidebar);

// Di HP sidebar menutup sendiri setelah navigasi supaya konten langsung terlihat.
sidebar?.querySelectorAll('a[data-sidebar-item][href]').forEach((tautan) => {
    tautan.addEventListener('click', () => {
        if (window.innerWidth < 1024) {
            closeSidebar();
        }
    });
});

const dropdownAnimations = new WeakMap();
const dropdownTimers = new WeakMap();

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

document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
        const modal = document.querySelector(`[data-modal="${trigger.dataset.modalOpen}"]`);

        if (!modal) {
            return;
        }

        isiFormModal(modal, trigger);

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
        toast.className =
            'fixed top-5 right-5 z-[9999] w-[calc(100%-2.5rem)] max-w-sm transition-all duration-300';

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
        document.body.append(toast);
        initializeToast(toast);
    },
};

// ApexCharts hanya diunduh di halaman yang punya wadah grafik kas.
if (document.querySelector('[data-cash-chart]')) {
    import('./charts').then(({ initCashCharts }) => initCashCharts());
}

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

import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';

/*
 * Kalender tanggal bergaya demo (flatpickr) untuk semua input type="date".
 * Nilai yang dikirim form tetap format Y-m-d, sedangkan yang dilihat pengguna
 * dd/mm/yyyy lewat altInput, jadi backend tidak berubah.
 */
const PANAH_KIRI =
    '<svg class="stroke-current" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M15.25 6L9 12.25L15.25 18.5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
const PANAH_KANAN =
    '<svg class="stroke-current" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8.75 19L15 12.75L8.75 6.5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';

export function initDatePickers(akar = document) {
    akar.querySelectorAll('input[type="date"]:not([data-tanpa-kalender])').forEach((el) => {
        if (el._flatpickr) {
            return;
        }

        const butuhIsi = el.required;
        const idAsli = el.id;

        const fp = flatpickr(el, {
            locale: Indonesian,
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd/m/Y',
            allowInput: false,
            disableMobile: true,
            monthSelectorType: 'static',
            prevArrow: PANAH_KIRI,
            nextArrow: PANAH_KANAN,
            minDate: el.getAttribute('min') || null,
            maxDate: el.getAttribute('max') || null,
            onOpen: (_tanggal, _teks, instance) => {
                // Kalender harus muat di bawah field kalau ruangnya habis, dan posisi
                // bawaan flatpickr kadang menempel/menutup input. Posisi dihitung
                // sendiri: bawah field kalau cukup, kalau tidak flip ke atasnya.
                const kalender = instance.calendarContainer;
                const jangkar = instance.altInput || instance.input;
                const rapikan = () => {
                    const kotak = jangkar.getBoundingClientRect();
                    const tinggi = kalender.offsetHeight;
                    const batasBawah = window.innerHeight - 8;
                    let atas = kotak.bottom + 8;
                    let dibalik = false;

                    if (atas + tinggi > batasBawah) {
                        const atasAlternatif = kotak.top - tinggi - 8;

                        if (atasAlternatif >= 8) {
                            atas = atasAlternatif;
                            dibalik = true;
                        } else {
                            atas = Math.max(8, batasBawah - tinggi);
                        }
                    }

                    // Digeser dari posisi yang sedang terbaca, jadi tetap benar walau
                    // kalender menempel di induk dengan offset sendiri. Transform animasi
                    // (translate/scale) dibuang dulu supaya koreksi tidak ikut bergeser.
                    const gaya = getComputedStyle(kalender);
                    const matriks = gaya.transform === 'none' ? null : new DOMMatrixReadOnly(gaya.transform);
                    const geserY = matriks ? matriks.m42 : 0;
                    const sekarang = kalender.getBoundingClientRect().top - geserY;
                    const atasSekarang = parseFloat(gaya.top) || 0;
                    const selisih = atas - sekarang;

                    if (selisih !== 0) {
                        kalender.style.top = `${atasSekarang + selisih}px`;
                    }

                    kalender.classList.toggle('arrowBottom', dibalik);
                    kalender.classList.toggle('arrowTop', !dibalik);
                };

                // Koreksi pertama dijalankan setelah flatpickr selesai menata posisi
                // (satu antrean mikro), supaya tidak ada lompatan sebelum animasi buka.
                queueMicrotask(rapikan);
                clearTimeout(instance._pewaktu);
                instance._pewaktu = setTimeout(rapikan, 120);
                instance._pemantauUkuran?.disconnect();
                instance._pemantauUkuran = new ResizeObserver(rapikan);
                instance._pemantauUkuran.observe(kalender);
            },
            onClose: (_tanggal, _teks, instance) => {
                clearTimeout(instance._pewaktu);
                instance._pemantauUkuran?.disconnect();
                instance._pemantauUkuran = null;
            },
        });

        if (!fp.altInput) {
            return;
        }

        // Label dan validasi harus menunjuk ke input yang terlihat, bukan yang tersembunyi.
        if (idAsli) {
            fp.altInput.id = idAsli;
            el.removeAttribute('id');
        }

        if (butuhIsi) {
            fp.altInput.required = true;
        }

        fp.altInput.classList.add('cursor-pointer');

        // flatpickr menutup kalender dengan display:none seketika. Penutupan dibungkus
        // supaya sempat memutar animasi pudar dulu, baru benar-benar disembunyikan.
        const kalender = fp.calendarContainer;
        const tutupAsli = fp.close.bind(fp);

        fp.close = (...argumen) => {
            if (!fp.isOpen || kalender.dataset.menutup === 'ya') {
                tutupAsli(...argumen);

                return;
            }

            kalender.dataset.menutup = 'ya';
            kalender.classList.add('menutup');

            const selesai = () => {
                kalender.removeEventListener('animationend', selesai);
                delete kalender.dataset.menutup;
                kalender.classList.remove('menutup');
                tutupAsli(...argumen);
            };

            kalender.addEventListener('animationend', selesai, { once: true });
            setTimeout(selesai, 220);
        };
    });
}

document.addEventListener('DOMContentLoaded', () => initDatePickers());
document.addEventListener('modal-open', (event) => {
    if (event.target instanceof Element) {
        initDatePickers(event.target);
    }
});

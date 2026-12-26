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
                // Lebar kalender bisa lebih tinggi dari sisa ruang di bawah field,
                // jadi geser naik agar tidak terpotong tepi jendela.
                const kalender = instance.calendarContainer;
                requestAnimationFrame(() => {
                    const kotak = kalender.getBoundingClientRect();
                    const lebih = kotak.bottom - (window.innerHeight - 8);

                    if (lebih > 0) {
                        kalender.style.top = `${parseFloat(getComputedStyle(kalender).top) - lebih}px`;
                        kalender.classList.replace('arrowTop', 'arrowBottom');
                    }
                });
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
    });
}

document.addEventListener('DOMContentLoaded', () => initDatePickers());
document.addEventListener('modal-open', (event) => {
    if (event.target instanceof Element) {
        initDatePickers(event.target);
    }
});

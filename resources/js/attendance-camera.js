// Panel presensi: kamera depan, fallback unggah file, dan pengisian lokasi.
// Aksi tetap dikirim ke controller Laravel lewat form biasa (bukan fake-DB).

// Teks sama dengan lang/id/ui.php (staffDashboard.attendance.camera*).
const templates = {
    permission: 'Kamera tidak dapat dibuka. Izinkan akses kamera dan coba lagi.',
    unavailable: 'Kamera tidak tersedia pada perangkat ini.',
    location: 'Lokasi tidak dapat diambil. Izinkan akses lokasi dan coba lagi.',
};

const toBlob = async (dataUrl) => (await fetch(dataUrl)).blob();

function setupCamera(panel) {
    const video = panel.querySelector('[data-attendance-video]');
    const image = panel.querySelector('[data-attendance-image]');
    const preview = panel.querySelector('[data-attendance-preview]');
    const startButton = panel.querySelector('[data-attendance-start]');
    const captureButton = panel.querySelector('[data-attendance-capture]');
    const retakeButton = panel.querySelector('[data-attendance-retake]');
    const fileInput = panel.querySelector('input[type="file"][name="selfie"]');
    const submit = document.querySelector('[data-attendance-submit]');
    let stream = null;
    let dataUrl = '';

    // Galat kamera memakai toast yang sama dengan pesan lain di aplikasi.
    const showError = (message) => {
        if (!message) return;
        window.TakanaToast?.show({ type: 'error', title: 'Presensi', message, duration: 8000 });
    };

    const stopCamera = () => {
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        if (video) {
            video.srcObject = null;
            video.classList.add('hidden');
        }
        if (captureButton) captureButton.hidden = true;
        if (startButton) startButton.hidden = false;
    };

    const syncSubmit = () => {
        if (submit && submit.dataset.windowAllows === 'false') return;
        if (submit) submit.disabled = !(dataUrl || fileInput?.files?.length);
    };

    if (submit) submit.dataset.windowAllows = document.querySelector('[data-attendance-form]')?.dataset.attendanceWindowOpen ?? 'true';

    startButton?.addEventListener('click', async () => {
        showError('');
        if (!navigator.mediaDevices?.getUserMedia) {
            showError(templates.unavailable);
            return;
        }

        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 960 } },
                audio: false,
            });
            video.srcObject = stream;
            video.classList.remove('hidden');
            captureButton.hidden = false;
            startButton.hidden = true;
        } catch {
            showError(templates.permission);
        }
    });

    captureButton?.addEventListener('click', () => {
        if (!video?.videoWidth) return;
        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
        dataUrl = canvas.toDataURL('image/jpeg', 0.9);
        image.src = dataUrl;
        preview.hidden = false;
        stopCamera();

        // Selfie kamera dikirim sebagai file pada input form.
        toBlob(dataUrl).then((blob) => {
            const file = new File([blob], 'selfie.jpg', { type: 'image/jpeg' });
            const transfer = new DataTransfer();
            transfer.items.add(file);
            fileInput.files = transfer.files;
            // Komponen pratinjau mendengarkan event ini agar foto kamera ikut tampil.
            fileInput.dispatchEvent(new CustomEvent('file-picker:sync', { bubbles: true }));
            syncSubmit();
        });
    });

    retakeButton?.addEventListener('click', () => {
        dataUrl = '';
        preview.hidden = true;
        fileInput.value = '';
        fileInput.dispatchEvent(new CustomEvent('file-picker:sync', { bubbles: true }));
        syncSubmit();
        startButton?.click();
    });

    fileInput?.addEventListener('change', () => {
        dataUrl = '';
        preview.hidden = true;
        syncSubmit();
    });

    if (submit) {
        const windowOpen = document.querySelector('[data-attendance-form]')?.dataset.attendanceWindowOpen === 'true';
        if (!windowOpen) {
            submit.disabled = true;
        } else {
            syncSubmit();
        }
    }
}

document.querySelectorAll('[data-attendance-camera]').forEach(setupCamera);

// Lokasi dikirim bersama form; server tetap memvalidasi radius cabang.
// Hanya dijalankan di halaman presensi supaya tidak memicu peringatan di
// halaman lain.
if (document.querySelector('[data-attendance-form]') && navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
        (position) => {
            const lat = document.querySelector('[data-attendance-geo="latitude"]');
            const lng = document.querySelector('[data-attendance-geo="longitude"]');
            if (lat) lat.value = position.coords.latitude;
            if (lng) lng.value = position.coords.longitude;
        },
        () => window.TakanaToast?.show({
            type: 'warning',
            title: 'Presensi',
            message: templates.location,
            duration: 8000,
        }),
        { enableHighAccuracy: true, timeout: 10000 },
    );
}

@extends('layouts.app')

@section('title', 'Profil | Takana Coffee')

@section('content')
    <x-ui.breadcrumb :items="[
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Profil'],
    ]" />

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <h3 class="mb-5 text-lg font-semibold text-gray-800 lg:mb-7 dark:text-white/90">Profil</h3>
        <div class="space-y-6">
            <section class="relative space-y-6 overflow-hidden rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 lg:p-7 dark:border-gray-800 dark:bg-white/3">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="text-base font-semibold text-gray-800 sm:text-lg dark:text-white/90">Informasi Pribadi</h2>
                    <button type="button" data-profile-edit-open class="inline-flex h-9 shrink-0 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-3.5 text-sm font-medium text-gray-700 shadow-theme-xs transition-all hover:bg-gray-50 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50">
                        <svg class="size-4.5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M4 20h4l11-11-4-4L4 16v4ZM13.5 6.5l4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        Ubah
                    </button>
                </div>
                <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
                    <x-ui.avatar :name="auth()->user()->name" :path="auth()->user()->avatar_path" size="size-20 sm:size-24" />
                    <div class="grid flex-1 grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2">
                        <div>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Nama</p>
                            <p class="mt-2 text-sm font-medium text-gray-800 dark:text-white/90">{{ auth()->user()->name ?: 'Tidak tersedia' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Alamat Email</p>
                            <p class="mt-2 text-sm font-medium text-gray-800 dark:text-white/90">{{ auth()->user()->email }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Nomor Telepon</p>
                            <p class="mt-2 text-sm font-medium text-gray-800 dark:text-white/90">{{ auth()->user()->phone }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600 dark:text-gray-400">ID Pegawai</p>
                            <p class="mt-2 text-sm font-medium text-gray-800 dark:text-white/90">{{ auth()->user()->employee_id ?: 'Tidak tersedia' }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
                <h4 class="text-lg font-semibold text-gray-800 dark:text-white/90">Keamanan Akun</h4>
                <div class="mt-1 flex flex-col justify-between gap-4 py-4 first:pt-0 sm:flex-row sm:items-center">
                    <div>
                        <h4 class="mb-1 text-base font-medium text-gray-800 dark:text-white/90">Ubah Kata Sandi</h4>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Perbarui kata sandi untuk menjaga keamanan akun Anda.</p>
                    </div>
                    <button type="button" data-password-modal-open class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs transition-all hover:bg-gray-50 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50">
                        <svg class="size-5" viewBox="0 0 21 21" fill="none" aria-hidden="true">
                            <path fill-rule="evenodd" clip-rule="evenodd" d="M17.091 3.532a2.25 2.25 0 0 0-3.182 0l-8.302 8.302c-.308.308-.52.7-.61 1.126l-.735 3.485a.75.75 0 0 0 .888.889l3.485-.735a2.25 2.25 0 0 0 1.127-.611l8.301-8.302a2.25 2.25 0 0 0 0-3.182l-.972-.972Zm-2.121 1.06a.75.75 0 0 1 1.06 0l.973.973a.75.75 0 0 1 0 1.06l-.899.899-2.033-2.033.899-.898Zm-1.96 1.96-6.342 6.342a.75.75 0 0 0-.203.376l-.498 2.358 2.358-.497a.75.75 0 0 0 .376-.204l6.343-6.342-2.033-2.033Z" fill="currentColor"/>
                        </svg>
                        Ubah Kata Sandi
                    </button>
                </div>
            </section>

            <section class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
                <h4 class="text-lg font-semibold text-gray-800 dark:text-white/90">Zona Berbahaya</h4>
                <div class="mt-1 flex flex-col justify-between gap-4 py-4 first:pt-0 sm:flex-row sm:items-center">
                    <div>
                        <h4 class="mb-1 text-base font-medium text-gray-800 dark:text-white/90">Keluar dari Semua Perangkat</h4>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Keluar dari semua sesi aktif pada akun ini.</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-red-300 px-4 py-2.5 text-sm font-medium text-red-500 transition-all hover:bg-red-50 active:translate-y-px dark:border-red-500/40 dark:text-red-400 dark:hover:bg-red-500/10">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M4 12h7.75M8 8l-3.998 4L8 16M9.75 4.996V4.25a1.5 1.5 0 0 1 1.5-1.5h6a1.5 1.5 0 0 1 1.5 1.5v15.5a1.5 1.5 0 0 1-1.5 1.5h-6a1.5 1.5 0 0 1-1.5-1.5V19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            Keluar
                        </button>
                    </form>
                </div>
            </section>
        </div>
    </div>

    <x-ui.modal id="profile" title="Ubah Informasi Pribadi" description="Perbarui informasi profil Anda." max-width="max-w-2xl" padding="p-6 sm:p-8">
            <form id="profile-form" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-4 space-y-6" novalidate>
                @csrf @method('PUT')
                <div class="space-y-4">
                    <h4 class="text-base font-medium text-gray-800 dark:text-white/90">Foto Profil</h4>
                    <div class="flex items-center gap-4 sm:gap-6">
                        <div class="relative">
                            <x-ui.avatar :name="auth()->user()->name" :path="auth()->user()->avatar_path" size="size-20 sm:size-24" />
                            <label for="profile-avatar-file-input" class="absolute right-0 bottom-0 flex size-8 cursor-pointer items-center justify-center rounded-full border border-gray-200 bg-white text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                <svg class="size-4.5" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M12.673 3.419c-.236-.316-.607-.502-1.001-.502H8.328c-.394 0-.765.186-1.001.502l-.495.663c-.236.316-.607.502-1.001.502H3.542a1.25 1.25 0 0 0-1.25 1.25v8.541c0 .691.559 1.25 1.25 1.25h12.916c.691 0 1.25-.559 1.25-1.25V5.834c0-.691-.559-1.25-1.25-1.25h-2.289c-.394 0-.765-.186-1.001-.502l-.495-.663Z" stroke="currentColor" stroke-width="1.5"/><circle cx="10" cy="9.793" r="3.333" stroke="currentColor" stroke-width="1.5"/></svg>
                            </label>
                            <input id="profile-avatar-file-input" name="avatar" type="file" accept="image/png,image/jpeg,image/webp" class="hidden">
                        </div>
                        <div class="flex flex-col gap-1 text-sm text-gray-600 dark:text-gray-400">
                            <p>Unggah gambar berbentuk persegi (200×200 piksel).</p>
                            <p>Format yang didukung: JPEG atau PNG.</p>
                        </div>
                    </div>
                </div>
                <div class="space-y-4">
                    <h4 class="text-base font-medium text-gray-800 dark:text-white/90">Informasi Pribadi</h4>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <x-ui.form-input id="profile-name" name="name" label="Nama" :value="auth()->user()->name" placeholder="Masukkan nama" required />
                        </div>
                        <x-ui.form-input id="profile-email" name="email" type="email" label="Alamat Email" :value="auth()->user()->email" placeholder="nama@contoh.com" required />
                        <x-ui.form-input id="profile-phone" name="phone" label="Nomor Telepon" :value="auth()->user()->phone" placeholder="Masukkan nomor telepon" required />
                    </div>
                </div>
            </form>

            <x-slot:footer>
                <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                    <button type="button" data-modal-close="profile" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white px-4 py-2.5 text-sm font-medium">Batal</button>
                    <button type="submit" form="profile-form" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 active:translate-y-px">Simpan Perubahan</button>
                </div>
            </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal id="password" title="Ubah Kata Sandi" description="Gunakan kata sandi yang kuat untuk melindungi akun Anda." max-width="max-w-[calc(100%-2rem)] sm:max-w-146" padding="p-6 sm:p-10" header-padding="pe-14" close-top="top-5 sm:top-7" close-right="right-5 sm:right-7">
            <form id="password-form" method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5" novalidate>
                @csrf @method('PUT')
                <x-ui.form-input id="password-current" name="current_password" type="password" label="Kata Sandi Saat Ini" placeholder="Masukkan kata sandi saat ini" required />
                <x-ui.form-input id="password-new" name="password" type="password" label="Kata Sandi Baru" placeholder="Masukkan kata sandi baru" required />
                <x-ui.form-input id="password-confirmation" name="password_confirmation" type="password" label="Konfirmasi Kata Sandi Baru" placeholder="Masukkan kembali kata sandi baru" required />
            </form>

            <x-slot:footer>
                <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                    <button type="button" data-modal-close="password" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white px-4 py-2.5 text-sm font-medium">Batal</button>
                    <button type="submit" form="password-form" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 active:translate-y-px">Simpan Perubahan</button>
                </div>
            </x-slot:footer>
    </x-ui.modal>
@endsection

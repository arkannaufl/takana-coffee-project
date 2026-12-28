@extends('layouts.app')
@section('title', 'Check-in | Takana Coffee')

@section('content')
    <form method="POST" action="{{ route('attendance.check-in.store') }}" enctype="multipart/form-data" class="space-y-5"
          data-attendance-form data-attendance-window-open="{{ $windowOpen ? 'true' : 'false' }}"
          data-opens-at="{{ $opensAt?->toIso8601String() }}">
        @csrf
        <input type="hidden" name="work_date" value="{{ today()->toDateString() }}">
        <input type="hidden" name="latitude" id="latitude" data-attendance-geo="latitude">
        <input type="hidden" name="longitude" id="longitude" data-attendance-geo="longitude">

        @include('partials.attendance.panel', [
            'schedule' => $schedule,
            'attendance' => $attendance,
            'branch' => $branch,
            'startsAt' => $startsAt,
            'opensAt' => $opensAt,
            'windowOpen' => $windowOpen,
            'isLate' => $isLate,
            'lateLimitAt' => $lateLimitAt,
            'openAttendance' => $openAttendance,
            'mode' => 'check-in',
        ])

        <x-ui.card title="Verifikasi check-in">
            @unless ($windowOpen)
                <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                    {{ ui_text('staffDashboard.attendance.checkInOpens', ['time' => $opensAt?->format('H:i') ?? '—']) }}
                </p>
            @endunless

            <div class="mt-4 rounded-xl border border-coffee-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900" data-attendance-camera>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-semibold text-gray-800 dark:text-white/90">{{ __('ui.staffDashboard.attendance.selfie') }}</p>
                        <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ __('ui.staffDashboard.attendance.selfieHint') }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" data-attendance-start
                                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white px-4 py-2.5 text-sm font-medium transition-colors">
                            {{ __('ui.staffDashboard.attendance.openCamera') }}
                        </button>
                        <button type="button" data-attendance-capture hidden
                                class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-brand-600 disabled:opacity-50 dark:bg-brand-300 dark:text-brand-950">
                            {{ __('ui.staffDashboard.attendance.captureSelfie') }}
                        </button>
                    </div>
                </div>

                <video data-attendance-video autoplay playsinline muted
                       class="mt-4 hidden max-h-80 w-full rounded-xl bg-gray-950 object-cover"></video>

                <div class="mt-4 flex flex-wrap items-center gap-4" data-attendance-preview hidden>
                    <img data-attendance-image alt="Pratinjau selfie presensi"
                         class="size-24 rounded-xl border border-coffee-200 object-cover dark:border-gray-700">
                    <button type="button" data-attendance-retake
                            class="text-sm font-medium text-brand-600 hover:underline dark:text-brand-300">
                        {{ __('ui.staffDashboard.attendance.retakeSelfie') }}
                    </button>
                </div>


                <div class="mt-4 border-t border-coffee-200 pt-4 dark:border-gray-700">
                    <label for="selfie" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Atau unggah foto dari galeri
                    </label>
                    <input id="selfie" name="selfie" type="file" accept="image/*" capture="user" required
                           class="block w-full cursor-pointer rounded-lg border border-coffee-200 bg-white px-3 py-2.5 text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-brand-500 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-white dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    <p class="mt-1.5 text-xs text-gray-600 dark:text-gray-400">
                        Foto dari kamera akan dilampirkan otomatis sebagai selfie.
                    </p>
                </div>
            </div>

            <p class="mt-3 text-xs text-gray-600 dark:text-gray-400">Batas telat check-in pukul {{ $lateLimitAt?->format('H:i') ?? '—' }}; lewat dari itu check-in ditolak dan hari ini dicatat alpha.</p>

            @if ($isLate)
                <label for="check_in_reason" class="mt-4 block">
                    <span class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('ui.staffDashboard.attendance.lateReason') }}</span>
                    <textarea id="check_in_reason" name="check_in_reason" rows="3" maxlength="300" minlength="10" required
                              placeholder="{{ __('ui.staffDashboard.attendance.lateReasonPlaceholder') }}"
                              class="w-full rounded-lg border border-coffee-200 bg-white px-3 py-2 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500">{{ old('check_in_reason') }}</textarea>
                </label>
            @endif

            <div class="mt-5 flex flex-col gap-3 sm:flex-row">
                <button type="submit" data-attendance-submit @disabled(! $windowOpen)
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white transition-colors hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                    {{ __('ui.staffDashboard.attendance.checkIn') }}
                </button>
                <x-ui.btn :href="route('attendance.index')" variant="secondary">{{ __('ui.common.cancel') }}</x-ui.btn>
            </div>
        </x-ui.card>
    </form>
@endsection

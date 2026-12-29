@extends('layouts.app')

@section('title', 'Pengaturan Sistem | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Pengaturan Sistem</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Nilai di sini dipakai seluruh sistem: presensi, kuota cuti, pengajuan, dan penilaian.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('settings.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <x-ui.card title="Presensi & Kuota Cuti">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    @foreach (collect($definitions)->whereIn('key', ['cuti_quota_days', 'checkin_late_limit_minutes', 'checkout_reason_grace_minutes', 'checkout_max_days', 'attendance_radius_default', 'photo_retention_months']) as $definition)
                        <div>
                            <x-ui.form-input
                                :id="$definition['key']"
                                :name="$definition['key']"
                                :label="$definition['label'].($definition['suffix'] ? ' ('.$definition['suffix'].')' : '')"
                                type="number"
                                :value="$definition['value']"
                                :required="true"
                                min="{{ $definition['min'] }}"
                            />
                            <p class="mt-1.5 text-xs text-gray-600 dark:text-gray-400">{{ $definition['help'] }}</p>
                        </div>
                    @endforeach

                    @foreach (collect($definitions)->where('key', 'izin_with_attachment_exempts_quota') as $definition)
                        <div class="sm:col-span-2">
                            <x-ui.form-input
                                :id="$definition['key']"
                                :name="$definition['key']"
                                :label="$definition['label']"
                                type="checkbox"
                                :value="1"
                                :checked="(bool) $definition['value']"
                            />
                            <p class="mt-1.5 text-xs text-gray-600 dark:text-gray-400">{{ $definition['help'] }}</p>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <x-ui.card title="Pengajuan Barang">
                    <div class="grid grid-cols-1 gap-5">
                        @foreach (collect($definitions)->whereIn('key', ['item_photo_retention_months', 'approval_threshold']) as $definition)
                            <div>
                                <x-ui.form-input
                                    :id="$definition['key']"
                                    :name="$definition['key']"
                                    :label="$definition['label'].($definition['suffix'] ? ' ('.$definition['suffix'].')' : '')"
                                    type="number"
                                    :value="$definition['value']"
                                    :required="true"
                                    min="{{ $definition['min'] }}"
                                />
                                <p class="mt-1.5 text-xs text-gray-600 dark:text-gray-400">{{ $definition['help'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>

                <x-ui.card title="Penilaian Karyawan">
                    @foreach (collect($definitions)->where('key', 'evaluation_criteria') as $definition)
                        <div>
                            <label for="{{ $definition['key'] }}" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ $definition['label'] }}</label>
                            <textarea id="{{ $definition['key'] }}" name="{{ $definition['key'] }}" rows="8"
                                      class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs outline-none focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">{{ $definition['value'] }}</textarea>
                            <p class="mt-1.5 text-xs text-gray-600 dark:text-gray-400">{{ $definition['help'] }}</p>
                        </div>
                    @endforeach
                </x-ui.card>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-ui.btn :href="route('settings.index')" variant="secondary">Batal</x-ui.btn>
                <x-ui.btn type="submit">Simpan Pengaturan</x-ui.btn>
            </div>
        </form>
    </section>
@endsection

@props([
    'headers' => [],
    'empty' => null,
    'selectable' => false,
])

@php
    // Header boleh string ('Cabang') atau array: ['label' => 'Total', 'align' => 'right', 'mobile' => false, 'class' => 'w-[24%]']
    // untuk menyembunyikan kolom di layar kecil (sel harus memakai kelas yang sama).
    $columns = collect($headers)->map(function ($header) {
        if (is_array($header)) {
            return [
                'label' => $header['label'] ?? '',
                'align' => $header['align'] ?? 'left',
                'mobile' => $header['mobile'] ?? true,
                'class' => $header['class'] ?? null,
            ];
        }

        return ['label' => $header, 'align' => 'left', 'mobile' => true, 'class' => null];
    });

    // Kolom aksi dibuat menempel di kanan saat tabel digulir di layar kecil,
    // supaya tombol baris tidak hilang ke luar layar.
    $kolomAksi = $columns->isNotEmpty() && mb_strtolower(trim((string) $columns->last()['label'])) === 'aksi';
@endphp

<div class="w-full overflow-x-auto">
    <table {{ $attributes->merge(['class' => 'w-full min-w-full text-left'.($kolomAksi ? ' table-aksi' : '')]) }}>
        @if ($columns->isNotEmpty())
            <thead class="border-y border-coffee-200 bg-coffee-50 dark:border-gray-800 dark:bg-gray-900">
                <tr>
                    @if ($selectable)
                        <th scope="col" class="table-th w-12">
                            <x-ui.checkbox data-bulk-all aria-label="Pilih semua data" />
                        </th>
                    @endif
                    @foreach ($columns as $column)
                        <th scope="col"
                            @class([
                                'table-th',
                                $column['class'],
                                'hidden sm:table-cell' => $column['mobile'] === false,
                                'text-end' => $column['align'] === 'right',
                                'text-center' => $column['align'] === 'center',
                            ])>
                            {{ $column['label'] }}
                        </th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody class="divide-y divide-coffee-200 dark:divide-gray-800 [&>tr]:transition-colors [&>tr:hover]:bg-coffee-50 dark:[&>tr:hover]:bg-white/[0.03]">
            {{ $slot }}
        </tbody>
    </table>
</div>

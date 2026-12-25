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
@endphp

<div class="w-full overflow-x-auto">
    <table {{ $attributes->merge(['class' => 'w-full min-w-full text-left']) }}>
        @if ($columns->isNotEmpty())
            <thead class="border-y border-coffee-200 bg-coffee-50 dark:border-gray-800 dark:bg-gray-800/60">
                <tr>
                    @if ($selectable)
                        <th scope="col" class="table-th w-10">
                            <input type="checkbox" data-bulk-all aria-label="Pilih semua baris"
                                   class="size-4 rounded border-coffee-300 text-brand-500 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-900">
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

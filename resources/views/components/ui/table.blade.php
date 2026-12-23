@props([
    'headers' => [],
    'empty' => null,
])

@php
    // Header boleh string ('Cabang') atau array (['label' => 'Total', 'align' => 'right']).
    $columns = collect($headers)->map(function ($header) {
        if (is_array($header)) {
            return ['label' => $header['label'] ?? '', 'align' => $header['align'] ?? 'left'];
        }

        return ['label' => $header, 'align' => 'left'];
    });
@endphp

<div class="w-full overflow-x-auto no-scrollbar">
    <table {{ $attributes->merge(['class' => 'w-full min-w-full text-left']) }}>
        @if ($columns->isNotEmpty())
            <thead class="border-y border-coffee-200 bg-coffee-50 dark:border-gray-800 dark:bg-gray-800/60">
                <tr>
                    @foreach ($columns as $column)
                        <th scope="col"
                            @class([
                                'table-th',
                                'text-end' => $column['align'] === 'right',
                                'text-center' => $column['align'] === 'center',
                            ])>
                            {{ $column['label'] }}
                        </th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody class="divide-y divide-coffee-200 dark:divide-gray-800">
            {{ $slot }}
        </tbody>
    </table>
</div>

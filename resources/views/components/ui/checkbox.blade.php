@props([
    'id',
    'name' => null,
    'value' => '1',
    'checked' => false,
    'disabled' => false,
])

{{-- Checkbox tunggal dengan gaya demo (master-data/table.html). --}}
<input
    @if ($id ?? null) id="{{ $id }}" @endif
    @if ($name) name="{{ $name }}" @endif
    type="checkbox"
    value="{{ $value }}"
    @checked($checked)
    @disabled($disabled)
    {{ $attributes->merge(['class' => 'size-4 rounded border-gray-300 text-brand-600 checked:border-brand-600 checked:bg-brand-600 focus:ring-brand-600 dark:border-gray-500 dark:bg-gray-800 dark:text-brand-500 dark:checked:border-brand-500 dark:checked:bg-brand-500 dark:focus:ring-brand-500']) }}
>

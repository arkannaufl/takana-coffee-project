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
    {{ $attributes->merge(['class' => 'form-checkbox']) }}
>

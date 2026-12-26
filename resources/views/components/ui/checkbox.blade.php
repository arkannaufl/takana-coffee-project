@props([
    'id',
    'name' => null,
    'value' => '1',
    'checked' => false,
    'disabled' => false,
])

{{-- Checkbox tunggal dengan gaya demo (master-data/table.html).
     Kotak 16px dibungkus label 24px supaya area klik memenuhi target sentuh minimum. --}}
<label class="inline-flex size-6 shrink-0 cursor-pointer items-center justify-center align-middle">
    <input
        @if ($id ?? null) id="{{ $id }}" @endif
        @if ($name) name="{{ $name }}" @endif
        type="checkbox"
        value="{{ $value }}"
        @checked($checked)
        @disabled($disabled)
        {{ $attributes->merge(['class' => 'form-checkbox']) }}
    >
</label>

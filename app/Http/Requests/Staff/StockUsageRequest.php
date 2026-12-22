<?php

namespace App\Http\Requests\Staff;

use App\Models\StockUsage;
use Illuminate\Foundation\Http\FormRequest;

class StockUsageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', StockUsage::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'usage_date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'usage_date.required' => 'Tanggal pemakaian wajib diisi.',
            'usage_date.before_or_equal' => 'Tanggal pemakaian tidak boleh melewati hari ini.',
            'items.required' => 'Minimal satu barang harus diisi.',
            'items.min' => 'Minimal satu barang harus diisi.',
            'items.*.item_id.required' => 'Barang wajib dipilih.',
            'items.*.item_id.exists' => 'Barang tidak ditemukan.',
            'items.*.qty.required' => 'Jumlah pemakaian wajib diisi.',
            'items.*.qty.gt' => 'Jumlah pemakaian harus lebih besar dari 0.',
            'items.*.qty.numeric' => 'Jumlah pemakaian harus berupa angka.',
            'note.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}

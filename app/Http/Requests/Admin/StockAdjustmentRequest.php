<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('stock.adjust') ?? false;
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'direction' => ['required', 'in:tambah,kurang'],
            'qty' => ['required', 'numeric', 'gt:0'],
            'note' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.required' => 'Cabang wajib dipilih.',
            'branch_id.exists' => 'Cabang tidak ditemukan.',
            'item_id.required' => 'Barang wajib dipilih.',
            'item_id.exists' => 'Barang tidak ditemukan.',
            'direction.required' => 'Arah penyesuaian wajib dipilih.',
            'direction.in' => 'Arah penyesuaian harus tambah atau kurang.',
            'qty.required' => 'Jumlah penyesuaian wajib diisi.',
            'qty.gt' => 'Jumlah penyesuaian harus lebih besar dari 0.',
            'qty.numeric' => 'Jumlah penyesuaian harus berupa angka.',
            'note.required' => 'Alasan penyesuaian wajib diisi.',
            'note.min' => 'Alasan penyesuaian minimal 10 karakter.',
            'note.max' => 'Alasan penyesuaian maksimal 500 karakter.',
        ];
    }
}

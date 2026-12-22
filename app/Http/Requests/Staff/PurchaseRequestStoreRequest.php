<?php

namespace App\Http\Requests\Staff;

use App\Models\PurchaseRequest;
use Illuminate\Foundation\Http\FormRequest;

class PurchaseRequestStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', PurchaseRequest::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'needed_at' => ['required', 'date', 'after_or_equal:today'],
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'items.*.qty_requested' => ['required', 'numeric', 'gt:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.required' => 'Cabang wajib dipilih.',
            'branch_id.exists' => 'Cabang tidak ditemukan.',
            'needed_at.required' => 'Tanggal kebutuhan wajib diisi.',
            'needed_at.after_or_equal' => 'Tanggal kebutuhan tidak boleh sebelum hari ini.',
            'items.required' => 'Minimal satu barang harus diisi.',
            'items.min' => 'Minimal satu barang harus diisi.',
            'items.*.item_id.required' => 'Barang wajib dipilih.',
            'items.*.item_id.exists' => 'Barang tidak ditemukan.',
            'items.*.qty_requested.required' => 'Jumlah pengajuan wajib diisi.',
            'items.*.qty_requested.gt' => 'Jumlah pengajuan harus lebih besar dari 0.',
            'items.*.qty_requested.numeric' => 'Jumlah pengajuan harus berupa angka.',
            'note.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}

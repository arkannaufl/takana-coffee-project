<?php

namespace App\Http\Requests\Admin;

use App\Enums\PurchaseStatus;
use App\Models\PurchaseRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class PurchaseReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        $purchase = $this->route('purchaseRequest');

        return $purchase instanceof PurchaseRequest
            && ($this->user()?->can('receive', $purchase) ?? false);
    }

    public function rules(): array
    {
        return [
            'received_at' => ['required', 'date', 'before_or_equal:today'],
            'cash_account_id' => ['required', 'integer', 'exists:cash_accounts,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.qty_received' => ['required', 'numeric', 'min:0'],
            'foto_barang' => ['nullable', 'array'],
            'foto_barang.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'nota' => ['nullable', 'array'],
            'nota.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ];
    }

    public function messages(): array
    {
        return [
            'received_at.required' => 'Tanggal penerimaan wajib diisi.',
            'received_at.before_or_equal' => 'Tanggal penerimaan tidak boleh melewati hari ini.',
            'cash_account_id.required' => 'Akun kas wajib dipilih.',
            'cash_account_id.exists' => 'Akun kas tidak ditemukan.',
            'items.required' => 'Daftar barang wajib diisi.',
            'items.*.qty_received.required' => 'Jumlah diterima wajib diisi.',
            'items.*.qty_received.min' => 'Jumlah diterima tidak boleh negatif.',
            'foto_barang.*.image' => 'Foto barang harus berupa gambar.',
            'foto_barang.*.mimes' => 'Foto barang harus berformat jpg, jpeg, png, atau webp.',
            'foto_barang.*.max' => 'Foto barang maksimal 8 MB.',
            'nota.*.image' => 'Nota harus berupa gambar.',
            'nota.*.mimes' => 'Nota harus berformat jpg, jpeg, png, atau webp.',
            'nota.*.max' => 'Nota maksimal 8 MB.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $purchase = $this->route('purchaseRequest');

            if (! $purchase instanceof PurchaseRequest) {
                return;
            }

            if (! in_array($purchase->status, [PurchaseStatus::Disetujui, PurchaseStatus::DisetujuiSebagian], true)) {
                $validator->errors()->add('status', 'Pengajuan ini belum disetujui.');

                return;
            }

            $rows = $purchase->items()->get()->keyBy('id');
            $totalReceived = 0.0;

            foreach ((array) $this->input('items', []) as $index => $row) {
                $item = $rows->get((int) ($row['id'] ?? 0));

                if ($item === null) {
                    $validator->errors()->add("items.{$index}.id", 'Barang bukan bagian dari pengajuan ini.');

                    continue;
                }

                $qty = (float) ($row['qty_received'] ?? 0);

                if ($qty > (float) $item->qty_approved) {
                    $validator->errors()->add(
                        "items.{$index}.qty_received",
                        'Jumlah diterima melebihi jumlah disetujui.'
                    );
                }

                $totalReceived += $qty;
            }

            $files = count((array) $this->file('foto_barang', [])) + count((array) $this->file('nota', []));

            if ($files === 0) {
                $validator->errors()->add('bukti', 'Wajib melampirkan minimal satu bukti: foto barang atau nota.');
            }

            if ($totalReceived <= 0) {
                $validator->errors()->add('items', 'Minimal satu barang harus diterima.');
            }
        });
    }
}

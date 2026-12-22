<?php

namespace App\Http\Requests\Admin;

use App\Models\PurchaseRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class PurchaseDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'in:setuju,setuju_sebagian,tolak'],
            'reason' => ['nullable', 'string', 'min:10', 'max:1000', 'required_unless:action,setuju'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.qty_approved' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'action.required' => 'Keputusan wajib dipilih.',
            'action.in' => 'Keputusan tidak dikenal.',
            'reason.required_unless' => 'Catatan keputusan wajib diisi.',
            'reason.min' => 'Catatan keputusan minimal 10 karakter.',
            'items.required' => 'Daftar barang wajib diisi.',
            'items.*.id.required' => 'Barang tidak dikenali.',
            'items.*.qty_approved.required' => 'Jumlah disetujui wajib diisi.',
            'items.*.qty_approved.min' => 'Jumlah disetujui tidak boleh negatif.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $purchase = $this->route('purchaseRequest');

            if (! $purchase instanceof PurchaseRequest) {
                return;
            }

            $rows = $purchase->items()->get()->keyBy('id');

            foreach ((array) $this->input('items', []) as $index => $row) {
                $id = (int) ($row['id'] ?? 0);
                $item = $rows->get($id);

                if ($item === null) {
                    $validator->errors()->add("items.{$index}.id", 'Barang bukan bagian dari pengajuan ini.');

                    continue;
                }

                $qty = (float) ($row['qty_approved'] ?? 0);

                if ($qty > (float) $item->qty_requested) {
                    $validator->errors()->add(
                        "items.{$index}.qty_approved",
                        'Jumlah disetujui melebihi jumlah diajukan.'
                    );
                }
            }

            $submitted = collect((array) $this->input('items', []))->pluck('id')->map(fn ($id) => (int) $id)->sort()->values();
            $expected = $rows->keys()->map(fn ($id) => (int) $id)->sort()->values();

            if ($submitted->all() !== $expected->all()) {
                $validator->errors()->add('items', 'Semua barang pada pengajuan harus diputuskan.');
            }
        });
    }
}

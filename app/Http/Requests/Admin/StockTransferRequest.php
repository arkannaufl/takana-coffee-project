<?php

namespace App\Http\Requests\Admin;

use App\Models\StockTransfer;
use App\Services\StockService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class StockTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', StockTransfer::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'from_branch_id' => ['required', 'integer', 'exists:branches,id'],
            'to_branch_id' => ['required', 'integer', 'exists:branches,id', 'different:from_branch_id'],
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'from_branch_id.required' => 'Cabang asal wajib dipilih.',
            'from_branch_id.exists' => 'Cabang asal tidak ditemukan.',
            'to_branch_id.required' => 'Cabang tujuan wajib dipilih.',
            'to_branch_id.exists' => 'Cabang tujuan tidak ditemukan.',
            'to_branch_id.different' => 'Cabang tujuan tidak boleh sama dengan cabang asal.',
            'items.required' => 'Minimal satu barang harus diisi.',
            'items.min' => 'Minimal satu barang harus diisi.',
            'items.*.item_id.required' => 'Barang wajib dipilih.',
            'items.*.item_id.exists' => 'Barang tidak ditemukan.',
            'items.*.qty.required' => 'Jumlah wajib diisi.',
            'items.*.qty.gt' => 'Jumlah harus lebih besar dari 0.',
            'note.max' => 'Catatan maksimal 500 karakter.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $branchId = (int) $this->input('from_branch_id');

            if ($branchId === 0) {
                return;
            }

            foreach ((array) $this->input('items', []) as $index => $row) {
                $itemId = (int) ($row['item_id'] ?? 0);

                if ($itemId === 0) {
                    continue;
                }

                try {
                    app(StockService::class)->assertAvailable($branchId, $itemId, (float) ($row['qty'] ?? 0));
                } catch (ValidationException $exception) {
                    foreach ($exception->errors()['items'] ?? [] as $message) {
                        $validator->errors()->add("items.{$index}.qty", $message);
                    }
                }
            }
        });
    }
}

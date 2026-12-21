<?php

namespace App\Http\Requests\Admin;

use App\Enums\ItemUnit;
use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Item::class);
    }

    public function rules(): array
    {
        $item = $this->route('item');
        $isUpdate = $item !== null;

        return [
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', Rule::in(array_column(ItemUnit::cases(), 'value'))],
            'package_qty' => ['required', 'numeric', 'gt:0'],
            'package_price' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama barang wajib diisi.',
            'unit.required' => 'Satuan barang wajib dipilih.',
            'package_qty.required' => 'Jumlah per kemasan wajib diisi.',
            'package_qty.gt' => 'Jumlah per kemasan harus lebih besar dari 0.',
            'package_price.required' => 'Harga per kemasan wajib diisi.',
            'min_stock.required' => 'Stok minimal wajib diisi.',
        ];
    }
}

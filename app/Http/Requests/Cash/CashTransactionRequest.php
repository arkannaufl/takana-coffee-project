<?php

namespace App\Http\Requests\Cash;

use App\Models\CashAccount;
use App\Models\CashTransaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class CashTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('cashTransaction') instanceof CashTransaction
            ? Gate::allows('cash.update')
            : Gate::allows('cash.create');
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date', 'before_or_equal:today'],
            'type' => ['required', 'in:masuk,keluar'],
            'cash_account_id' => ['required', 'integer', 'exists:cash_accounts,id'],
            'expense_category_id' => ['nullable', 'integer', 'exists:expense_categories,id', 'required_if:type,keluar', 'prohibited_if:type,masuk'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required' => 'Tanggal transaksi wajib diisi.',
            'date.date' => 'Tanggal transaksi tidak valid.',
            'date.before_or_equal' => 'Tanggal tidak boleh melewati hari ini.',
            'type.required' => 'Jenis transaksi wajib dipilih.',
            'type.in' => 'Jenis transaksi harus masuk atau keluar.',
            'cash_account_id.required' => 'Akun kas wajib dipilih.',
            'cash_account_id.exists' => 'Akun kas tidak ditemukan.',
            'expense_category_id.exists' => 'Kategori pengeluaran tidak ditemukan.',
            'expense_category_id.required_if' => 'Kategori wajib dipilih untuk kas keluar.',
            'expense_category_id.prohibited_if' => 'Kas masuk tidak boleh memakai kategori pengeluaran.',
            'amount.required' => 'Nominal wajib diisi.',
            'amount.numeric' => 'Nominal harus berupa angka.',
            'amount.gt' => 'Nominal harus lebih besar dari 0.',
            'note.max' => 'Catatan maksimal 500 karakter.',
        ];
    }

    /**
     * Akun kas nonaktif tidak boleh dipakai transaksi baru.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $account = CashAccount::query()->find($this->integer('cash_account_id'));

            if ($account !== null && ! $account->is_active) {
                $validator->errors()->add('cash_account_id', 'Akun kas tidak aktif.');
            }
        });
    }
}

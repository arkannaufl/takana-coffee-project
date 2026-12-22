<?php

namespace App\Http\Requests\Cash;

use App\Models\CashAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CashAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $cashAccount = $this->route('cashAccount');

        return $cashAccount instanceof CashAccount
            ? Gate::allows('update', $cashAccount)
            : Gate::allows('create', CashAccount::class);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('cash_accounts', 'name')->ignore($this->route('cashAccount')),
            ],
            'type' => ['required', 'in:bank,cash'],
            'opening_balance' => ['required', 'numeric', 'min:0'],
            'opening_date' => ['required', 'date'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama akun kas wajib diisi.',
            'name.max' => 'Nama akun kas maksimal 50 karakter.',
            'name.unique' => 'Nama akun kas sudah dipakai.',
            'type.required' => 'Jenis akun wajib dipilih.',
            'type.in' => 'Jenis akun harus bank atau tunai.',
            'opening_balance.required' => 'Saldo awal wajib diisi.',
            'opening_balance.numeric' => 'Saldo awal harus berupa angka.',
            'opening_balance.min' => 'Saldo awal tidak boleh negatif.',
            'opening_date.required' => 'Tanggal saldo awal wajib diisi.',
            'opening_date.date' => 'Tanggal saldo awal tidak valid.',
            'is_active.boolean' => 'Status aktif tidak valid.',
        ];
    }
}

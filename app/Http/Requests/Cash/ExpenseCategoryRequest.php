<?php

namespace App\Http\Requests\Cash;

use App\Models\ExpenseCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ExpenseCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $expenseCategory = $this->route('expenseCategory');

        return $expenseCategory instanceof ExpenseCategory
            ? Gate::allows('update', $expenseCategory)
            : Gate::allows('create', ExpenseCategory::class);
    }

    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:20',
                'regex:/^\d+(\.\d{1,2})?$/',
                Rule::unique('expense_categories', 'code')->ignore($this->route('expenseCategory')),
            ],
            'name' => ['required', 'string', 'max:60'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode kategori wajib diisi.',
            'code.max' => 'Kode kategori maksimal 20 karakter.',
            'code.regex' => 'Kode kategori harus berupa angka, misalnya 1.2 atau 2.1.3.',
            'code.unique' => 'Kode kategori sudah dipakai.',
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 60 karakter.',
            'is_active.boolean' => 'Status aktif tidak valid.',
        ];
    }

    /**
     * Kategori sistem dilindungi: kode tidak boleh berubah dan tidak boleh dinonaktifkan.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $expenseCategory = $this->route('expenseCategory');

            if (! $expenseCategory instanceof ExpenseCategory || ! $expenseCategory->is_system) {
                return;
            }

            if ((string) $this->input('code') !== (string) $expenseCategory->code) {
                $validator->errors()->add('code', 'Kode kategori sistem tidak boleh diubah.');
            }

            if (! $this->boolean('is_active')) {
                $validator->errors()->add('is_active', 'Kategori sistem tidak boleh dinonaktifkan.');
            }
        });
    }
}

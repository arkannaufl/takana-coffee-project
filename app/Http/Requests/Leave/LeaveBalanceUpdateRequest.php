<?php

namespace App\Http\Requests\Leave;

use Illuminate\Foundation\Http\FormRequest;

class LeaveBalanceUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin' && $this->user()->is_active;
    }

    public function rules(): array
    {
        return [
            'year' => ['required', 'integer', 'between:2000,2200'],
            'quota_days' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'year.required' => 'Tahun wajib diisi.',
            'year.integer' => 'Tahun harus berupa angka.',
            'quota_days.required' => 'Kuota wajib diisi.',
            'quota_days.integer' => 'Kuota harus berupa angka bulat.',
            'quota_days.min' => 'Kuota minimal 1 hari.',
        ];
    }
}

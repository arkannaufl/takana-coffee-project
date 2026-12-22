<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StockTransferDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:setuju,tolak'],
            'reason' => ['nullable', 'string', 'min:10', 'max:1000', 'required_if:decision,tolak'],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required' => 'Keputusan wajib dipilih.',
            'decision.in' => 'Keputusan tidak dikenal.',
            'reason.required_if' => 'Alasan penolakan wajib diisi.',
            'reason.min' => 'Alasan minimal 10 karakter.',
        ];
    }
}

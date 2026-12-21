<?php

namespace App\Http\Requests\Leave;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeaveDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('leave.decide', $this->route('leaveRequest')) ?? false;
    }

    public function rules(): array
    {
        $leaveRequest = $this->route('leaveRequest');
        $requiresNote = $this->input('decision') === 'ditolak'
            || ($this->input('decision') === 'disetujui'
                && $leaveRequest?->type?->value === 'sakit'
                && ! $leaveRequest->attachment
                && setting('sick_without_letter_cuts_balance', false));

        return [
            'decision' => ['required', Rule::in(['disetujui', 'ditolak'])],
            'decision_note' => [$requiresNote ? 'required' : 'nullable', 'string', $requiresNote ? 'min:10' : 'sometimes'],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required' => 'Keputusan wajib dipilih.',
            'decision.in' => 'Keputusan tidak valid.',
            'decision_note.required' => 'Catatan keputusan wajib diisi.',
            'decision_note.min' => 'Catatan keputusan minimal 10 karakter.',
        ];
    }
}

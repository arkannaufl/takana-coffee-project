<?php

namespace App\Http\Requests\Manager;

use Illuminate\Foundation\Http\FormRequest;

class AttendanceCorrectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['admin', 'manager'], true)
            && ($this->user()->role === 'admin' || $this->user()->division === 'operasional');
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:hadir,terlambat,pulang_cepat,alpha,izin,cuti,sakit'],
            'check_in_reason' => ['nullable', 'string', 'min:10'],
            'check_out_reason' => ['required', 'string', 'min:10'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status presensi wajib dipilih.',
            'status.in' => 'Status presensi tidak valid.',
            'check_out_reason.required' => 'Alasan koreksi wajib diisi.',
            'check_out_reason.min' => 'Alasan koreksi minimal 10 karakter.',
        ];
    }
}

<?php

namespace App\Http\Requests\Leave;

use App\Enums\LeaveType;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeaveRequestStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['manager', 'staf'], true)
            && $this->user()->is_active;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(LeaveType::class)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:10'],
            'doctor_letter' => [
                'nullable',
                'prohibited_unless:type,sakit',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:8192',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator): void {
                $start = $this->input('start_date');
                $end = $this->input('end_date');

                if (! is_string($start) || ! is_string($end)) {
                    return;
                }

                try {
                    if (Carbon::parse($start)->year !== Carbon::parse($end)->year) {
                        $validator->errors()->add('end_date', 'Rentang cuti tidak boleh melewati tahun; buat pengajuan terpisah per tahun.');
                    }
                } catch (\Throwable) {
                    // format tanggal tidak valid sudah ditangani rule date
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Jenis pengajuan wajib dipilih.',
            'type.enum' => 'Jenis pengajuan tidak valid.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'start_date.date' => 'Tanggal mulai tidak valid.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.date' => 'Tanggal selesai tidak valid.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'reason.required' => 'Alasan wajib diisi.',
            'reason.min' => 'Alasan wajib minimal 10 karakter.',
            'doctor_letter.prohibited_unless' => 'Surat dokter hanya dapat diunggah untuk pengajuan sakit.',
            'doctor_letter.image' => 'Surat dokter harus berupa gambar.',
            'doctor_letter.mimes' => 'Surat dokter harus berformat JPG, JPEG, PNG, atau WEBP.',
            'doctor_letter.max' => 'Ukuran surat dokter maksimal 8 MB.',
        ];
    }
}

<?php

namespace App\Http\Requests\Staff;

use App\Models\ShiftSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AttendanceCheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['manager', 'staf'], true)
            && $this->user()->is_active;
    }

    public function rules(): array
    {
        return [
            'work_date' => ['required', 'date'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'check_in_reason' => ['nullable', 'string', 'min:10'],
            'selfie' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ];
    }

    public function messages(): array
    {
        return [
            'work_date.required' => 'Tanggal presensi wajib diisi.',
            'branch_id.exists' => 'Cabang presensi tidak valid.',
            'latitude.required' => 'Lokasi latitude wajib dikirim.',
            'longitude.required' => 'Lokasi longitude wajib dikirim.',
            'selfie.required' => 'Selfie wajib diambil dari kamera.',
            'selfie.image' => 'File selfie harus berupa gambar.',
            'selfie.mimes' => 'Selfie harus berformat JPG, JPEG, PNG, atau WEBP.',
            'selfie.max' => 'Ukuran selfie maksimal 8 MB.',
            'check_in_reason.min' => 'Alasan wajib minimal 10 karakter.',
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $user = $this->user();
            if (! $user) {
                return;
            }

            $schedule = ShiftSchedule::with(['shift', 'branch'])
                ->where('user_id', $user->id)
                ->whereDate('work_date', $this->input('work_date'))
                ->first();

            if (! $schedule) {
                $validator->errors()->add('work_date', 'Tidak ada jadwal shift pada tanggal tersebut.');

                return;
            }

            if ($user->role === 'staf' && (int) $schedule->branch_id !== (int) $user->branch_id) {
                $validator->errors()->add('branch_id', 'Cabang jadwal staf tidak valid.');
            }

            if ($user->role === 'manager' && ! $this->filled('branch_id')) {
                $validator->errors()->add('branch_id', 'Manager wajib memilih cabang presensi.');
            }
        });
    }
}

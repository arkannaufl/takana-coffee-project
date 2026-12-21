<?php

namespace App\Http\Requests\Staff;

use Illuminate\Foundation\Http\FormRequest;

class AttendanceCheckOutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['manager', 'staf'], true)
            && $this->user()->is_active;
    }

    public function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'reason' => ['nullable', 'string', 'min:10'],
            'selfie' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ];
    }

    public function messages(): array
    {
        return [
            'latitude.required' => 'Lokasi latitude wajib dikirim.',
            'longitude.required' => 'Lokasi longitude wajib dikirim.',
            'selfie.required' => 'Selfie wajib diambil dari kamera.',
            'selfie.image' => 'File selfie harus berupa gambar.',
            'selfie.mimes' => 'Selfie harus berformat JPG, JPEG, PNG, atau WEBP.',
            'selfie.max' => 'Ukuran selfie maksimal 8 MB.',
            'reason.min' => 'Alasan wajib minimal 10 karakter.',
        ];
    }
}

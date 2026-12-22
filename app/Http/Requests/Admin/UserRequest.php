<?php

namespace App\Http\Requests\Admin;

use App\Enums\Division;
use App\Enums\StaffMenu;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        if ($actor === null) {
            return false;
        }

        $target = $this->route('user');

        if ($target instanceof User) {
            return Gate::forUser($actor)->allows('update', $target);
        }

        return match ($this->input('role')) {
            'manager' => Gate::forUser($actor)->allows('createManager', User::class),
            'staf' => Gate::forUser($actor)->allows('createStaff', User::class),
            default => false,
        };
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $isUpdate = $user !== null;

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'string', 'email', 'max:150',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'password' => [$isUpdate ? 'nullable' : 'required', 'string', 'min:8'],
            'phone' => ['required', 'string', 'max:30'],
            'role' => [$isUpdate ? 'sometimes' : 'required', Rule::in(['manager', 'staf'])],
            'division' => [
                'nullable',
                'required_if:role,manager',
                Rule::in(array_column(Division::cases(), 'value')),
            ],
            'branch_id' => [
                'nullable',
                'required_if:role,staf',
                'integer',
                'exists:branches,id',
            ],
            'employee_id' => ['nullable', 'string', 'max:50'],
            'is_leader' => ['boolean'],
            'is_active' => ['boolean'],
            'staff_menus' => ['nullable', 'array'],
            'staff_menus.*' => [Rule::in(array_column(StaffMenu::cases(), 'value'))],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai.',
            'phone.required' => 'Telepon wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'role.required' => 'Peran wajib dipilih.',
            'division.required_if' => 'Divisi wajib dipilih untuk manager.',
            'branch_id.required_if' => 'Cabang wajib dipilih untuk staf.',
        ];
    }

    /**
     * Menu penilaian hanya sah untuk staf yang ditandai leader cabang.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('role') !== 'staf') {
                return;
            }

            $menus = $this->input('staff_menus', []);
            $menus = is_array($menus) ? $menus : [];

            if (in_array(StaffMenu::PenilaianKaryawan->value, $menus, true) && ! $this->boolean('is_leader')) {
                $validator->errors()->add('staff_menus', 'Menu Penilaian Karyawan hanya untuk staf yang ditandai leader cabang.');
            }
        });
    }
}

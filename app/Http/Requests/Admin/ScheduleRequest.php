<?php

namespace App\Http\Requests\Admin;

use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = User::find($this->input('user_id'));
        $actor = $this->user();

        if (! $target || ! $actor) {
            return false;
        }

        if ($actor->role === 'admin') {
            return $target->role === 'manager';
        }

        return $actor->role === 'manager'
            && $actor->division === 'operasional'
            && $target->role === 'staf'
            && (int) $target->branch_id === (int) $actor->branch_id;
    }

    public function rules(): array
    {
        $scheduleId = $this->route('schedule')?->id;

        return [
            'user_id' => ['required', 'exists:users,id', Rule::unique('shift_schedules', 'user_id')->ignore($scheduleId)],
            'shift_id' => ['required', 'exists:shifts,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'work_date' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.unique' => 'Staf ini sudah punya jadwal pada tanggal tersebut.',
            'work_date.after_or_equal' => 'Tanggal jadwal harus hari ini atau setelahnya.',
            'user_id.required' => 'Staf atau manager wajib dipilih.',
            'shift_id.required' => 'Shift wajib dipilih.',
            'branch_id.exists' => 'Cabang tidak valid.',
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $target = User::find($this->input('user_id'));
            if (! $target) {
                return;
            }

            $scheduleId = $this->route('schedule')?->id;
            $duplicate = ShiftSchedule::query()
                ->where('user_id', $target->id)
                ->whereDate('work_date', $this->input('work_date'))
                ->when($scheduleId, fn ($query) => $query->where('id', '!=', $scheduleId))
                ->exists();

            if ($duplicate) {
                $validator->errors()->add('user_id', 'Staf ini sudah punya jadwal pada tanggal tersebut.');
            }

            if ($target->role === 'staf' && ! $this->filled('branch_id')) {
                $validator->errors()->add('branch_id', 'Cabang wajib dipilih untuk staf.');
            }

            if ($target->role === 'manager' && $this->filled('branch_id')) {
                $validator->errors()->add('branch_id', 'Jadwal manager tidak boleh memiliki cabang.');
            }
        });
    }
}

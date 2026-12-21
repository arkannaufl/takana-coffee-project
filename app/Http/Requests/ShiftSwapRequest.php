<?php

namespace App\Http\Requests;

use App\Models\ShiftSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ShiftSwapRequest extends FormRequest
{
    public function authorize(): bool
    {
        $schedule = ShiftSchedule::with('user')->find($this->input('requester_schedule_id'));

        return $schedule?->user_id === $this->user()?->id;
    }

    public function rules(): array
    {
        return [
            'requester_schedule_id' => ['required', 'exists:shift_schedules,id'],
            'target_schedule_id' => ['required', 'exists:shift_schedules,id', 'different:requester_schedule_id'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'target_schedule_id.different' => 'Jadwal tujuan harus berbeda.',
            'target_schedule_id.exists' => 'Jadwal tujuan tidak valid.',
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $requester = ShiftSchedule::with('user')->find($this->input('requester_schedule_id'));
            $target = ShiftSchedule::with('user')->find($this->input('target_schedule_id'));

            if (! $requester || ! $target) {
                return;
            }

            if ($requester->branch_id !== $target->branch_id) {
                $validator->errors()->add('target_schedule_id', 'Rekan tukar shift harus satu cabang.');
            }

            if ($requester->user?->role !== $target->user?->role) {
                $validator->errors()->add('target_schedule_id', 'Role rekan tukar shift harus sama.');
            }

            if ($requester->work_date->lt(today()) || $target->work_date->lt(today())) {
                $validator->errors()->add('target_schedule_id', 'Hanya jadwal yang akan datang.');
            }
        });
    }
}

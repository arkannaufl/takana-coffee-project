<?php

namespace App\Http\Requests\Staff;

use App\Models\EmployeeEvaluation;
use App\Models\User;
use App\Support\EvaluationQuery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class EvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        if ($actor === null) {
            return false;
        }

        $evaluation = $this->route('evaluation');

        if ($evaluation instanceof EmployeeEvaluation) {
            return Gate::forUser($actor)->allows('update', $evaluation);
        }

        $subject = User::query()->find($this->input('subject_id'));

        if ($subject === null) {
            // Subjek kosong/tidak ada: biarkan validasi yang menolak (422 dari rule
            // `required`/`exists`), bukan 403 yang menyembunyikan kesalahan isian.
            return Gate::forUser($actor)->allows('viewAny', EmployeeEvaluation::class);
        }

        return Gate::forUser($actor)->allows('create', [EmployeeEvaluation::class, $subject]);
    }

    public function rules(): array
    {
        $rules = [
            'subject_id' => ['required', 'integer', 'exists:users,id'],
            'period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'scores' => ['required', 'array', 'min:1'],
            'scores.*' => ['required', 'integer', 'between:1,5'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];

        foreach (EvaluationQuery::criteria() as $criterion) {
            $rules['scores.'.$criterion] = ['required', 'integer', 'between:1,5'];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $criteria = EvaluationQuery::criteria();
            $data = $validator->getData();
            $scores = $data['scores'] ?? null;

            if (is_array($scores)) {
                $asing = array_diff(array_keys($scores), $criteria);

                if ($asing !== []) {
                    $validator->errors()->add('scores', 'Kriteria tidak dikenal: '.implode(', ', $asing).'.');
                }
            }

            $period = (string) ($data['period'] ?? '');

            if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) === 1
                && $period > EvaluationQuery::period(null)) {
                $validator->errors()->add('period', 'Periode tidak boleh masa depan.');
            }
        });
    }

    public function messages(): array
    {
        $messages = [
            'subject_id.required' => 'Karyawan wajib dipilih.',
            'subject_id.exists' => 'Karyawan tidak ditemukan.',
            'period.required' => 'Periode wajib diisi.',
            'period.regex' => 'Format periode harus YYYY-MM.',
            'scores.required' => 'Skor wajib diisi.',
            'scores.array' => 'Skor tidak valid.',
            'scores.*.required' => 'Skor wajib diisi.',
            'scores.*.integer' => 'Skor harus bilangan bulat 1 sampai 5.',
            'scores.*.between' => 'Skor harus antara 1 sampai 5.',
            'note.max' => 'Catatan maksimal 1000 karakter.',
        ];

        foreach (EvaluationQuery::criteria() as $criterion) {
            $messages['scores.'.$criterion.'.required'] = 'Skor '.$criterion.' wajib diisi.';
            $messages['scores.'.$criterion.'.between'] = 'Skor '.$criterion.' harus antara 1 sampai 5.';
            $messages['scores.'.$criterion.'.integer'] = 'Skor '.$criterion.' harus bilangan bulat 1 sampai 5.';
        }

        return $messages;
    }
}

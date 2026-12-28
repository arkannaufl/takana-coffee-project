<?php

namespace App\Http\Requests\Admin;

use App\Http\Controllers\Admin\SettingController;
use Illuminate\Foundation\Http\FormRequest;

class SettingUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('settings.manage');
    }

    public function rules(): array
    {
        $rules = [];

        foreach (SettingController::definitions() as $definition) {
            $rules[$definition['key']] = match ($definition['type']) {
                'bool' => ['nullable', 'boolean'],
                'lines' => ['nullable', 'string'],
                default => ['required', 'integer', 'min:'.$definition['min']],
            };
        }

        return $rules;
    }

    public function messages(): array
    {
        $messages = [];

        foreach (SettingController::definitions() as $definition) {
            $messages[$definition['key'].'.required'] = $definition['label'].' wajib diisi.';
            $messages[$definition['key'].'.integer'] = $definition['label'].' harus berupa angka bulat.';
            $messages[$definition['key'].'.min'] = $definition['label'].' minimal '.$definition['min'].'.';
        }

        return $messages;
    }
}

<?php

namespace App\Http\Requests\Sop;

use App\Enums\SopCategory;
use App\Models\SopDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SopDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = $this->route('sopDocument');

        if ($document instanceof SopDocument) {
            return Gate::allows('update', $document);
        }

        return Gate::allows('create', SopDocument::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', Rule::enum(SopCategory::class)],
            'body' => ['nullable', 'string', 'max:20000'],
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * FR-13.1/spec §8.11: "Salah satu dari body/pdf wajib ada."
     *
     * Saat update, dokumen yang sudah punya PDF tersimpan boleh tetap tanpa isi teks
     * walau tidak mengunggah berkas baru.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $body = $this->input('body');
                $hasBody = is_string($body) && trim($body) !== '';
                $hasNewPdf = $this->hasFile('pdf');

                $document = $this->route('sopDocument');
                $hasStoredPdf = $document instanceof SopDocument
                    && is_string($document->pdf_path)
                    && $document->pdf_path !== '';

                if (! $hasBody && ! $hasNewPdf && ! $hasStoredPdf) {
                    $validator->errors()->add('body', 'Isi teks atau unggah PDF, minimal salah satu.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul dokumen wajib diisi.',
            'title.max' => 'Judul dokumen maksimal 200 karakter.',
            'category.required' => 'Kategori wajib dipilih.',
            'category.enum' => 'Kategori harus SOP atau Resep.',
            'body.string' => 'Isi teks harus berupa teks.',
            'body.max' => 'Isi teks maksimal 20.000 karakter.',
            'pdf.file' => 'Berkas PDF gagal diunggah.',
            'pdf.mimes' => 'Berkas harus berformat PDF.',
            'pdf.max' => 'Ukuran PDF maksimal 10 MB.',
        ];
    }
}

<?php

namespace App\Models;

use App\Enums\SopCategory;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SopDocument extends Model
{
    use LogsActivity;

    protected $fillable = [
        'title',
        'category',
        'body',
        'pdf_path',
        'uploaded_by',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'category' => SopCategory::class,
            'is_active' => 'boolean',
        ];
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Ringkasan bentuk isi: teks, PDF, atau keduanya.
     */
    public function contentLabel(): string
    {
        $hasBody = is_string($this->body) && trim($this->body) !== '';
        $hasPdf = is_string($this->pdf_path) && $this->pdf_path !== '';

        return match (true) {
            $hasBody && $hasPdf => 'Teks + PDF',
            $hasPdf => 'PDF',
            default => 'Teks',
        };
    }
}

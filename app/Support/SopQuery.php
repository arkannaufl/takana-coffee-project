<?php

namespace App\Support;

use App\Enums\SopCategory;
use App\Models\SopDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class SopQuery
{
    /**
     * Daftar dokumen SOP & resep dengan filter layar.
     *
     * Default hanya dokumen aktif: daftar adalah bahan rujukan harian, sedangkan
     * dokumen nonaktif tetap bisa dibuka lewat filter (FR-13.3 "bukan hilang dari riwayat").
     *
     * @return Builder<SopDocument>
     */
    public static function build(Request $request): Builder
    {
        return SopDocument::query()
            ->with('uploadedBy')
            ->when(self::text($request, 'q') !== '', fn (Builder $query) => $query->where('title', 'like', '%'.self::text($request, 'q').'%'))
            ->when(in_array(self::text($request, 'category'), array_column(SopCategory::cases(), 'value'), true), fn (Builder $query) => $query->where('category', self::text($request, 'category')))
            ->when(self::status($request) !== null, fn (Builder $query) => $query->where('is_active', self::status($request)))
            ->orderBy('title')
            ->orderBy('id');
    }

    /**
     * Kolom tabel sekaligus kolom export: header => closure baris.
     *
     * Array biasa (bukan closure) karena tidak membaca settings; `config/exports.php`
     * boleh memuatnya sebelum aplikasi boot.
     *
     * @return array<string, callable(SopDocument): (string|int|float)>
     */
    public static function columns(): array
    {
        return [
            'Judul' => fn (SopDocument $document) => $document->title,
            'Kategori' => fn (SopDocument $document) => $document->category->label(),
            'Isi' => fn (SopDocument $document) => $document->contentLabel(),
            'Status' => fn (SopDocument $document) => $document->is_active ? 'Aktif' : 'Nonaktif',
            'Diunggah oleh' => fn (SopDocument $document) => $document->uploadedBy?->name ?? '-',
            'Diunggah' => fn (SopDocument $document) => $document->created_at?->format('Y-m-d H:i') ?? '-',
        ];
    }

    /**
     * Nilai filter status: `true` (aktif, default), `false` (nonaktif), `null` (semua).
     */
    private static function status(Request $request): ?bool
    {
        return match (self::text($request, 'status')) {
            'semua' => null,
            'nonaktif' => false,
            default => true,
        };
    }

    private static function text(Request $request, string $key): string
    {
        $value = $request->input($key);

        return is_string($value) ? trim($value) : '';
    }
}

<?php

namespace App\Http\Controllers\Exports;

use App\Http\Controllers\Controller;
use App\Support\ExcelExport;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function download(string $subject): StreamedResponse
    {
        $entry = config("exports.{$subject}");

        abort_if($entry === null, 404);

        Gate::authorize($entry['ability']);

        $columns = $entry['columns'];

        // Kolom boleh berupa closure bila isinya bergantung pada settings
        // (mis. kriteria penilaian) yang belum tersedia saat config dimuat.
        if (is_callable($columns)) {
            $columns = $columns();
        }

        // Subject yang menyajikan baris agregat menyediakan closure `rows`;
        // subject berbasis model tetap memakai `query` + cursor.
        if (isset($entry['rows'])) {
            $items = ($entry['rows'])();
        } else {
            $items = ($entry['query'])()->cursor();
        }

        $rows = (function () use ($columns, $items) {
            foreach ($items as $item) {
                $row = [];
                foreach ($columns as $column) {
                    $row[] = $column($item);
                }
                yield $row;
            }
        })();

        $filename = $subject.'-'.now()->format('Ymd-His').'.xlsx';

        return ExcelExport::download($filename, array_keys($columns), $rows);
    }
}

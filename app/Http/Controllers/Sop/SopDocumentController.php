<?php

namespace App\Http\Controllers\Sop;

use App\Http\Controllers\Controller;
use App\Models\SopDocument;
use App\Support\SopQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SopDocumentController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SopDocument::class);

        return view('sop.index', [
            'documents' => SopQuery::build($request)->paginate(15)->withQueryString(),
            'filters' => [
                'q' => (string) $request->input('q', ''),
                'category' => (string) $request->input('category', ''),
                'status' => (string) $request->input('status', ''),
            ],
        ]);
    }

    public function show(SopDocument $sopDocument): View
    {
        Gate::authorize('view', $sopDocument);

        return view('sop.show', [
            'document' => $sopDocument->load('uploadedBy'),
        ]);
    }

    public function pdf(SopDocument $sopDocument): StreamedResponse
    {
        Gate::authorize('view', $sopDocument);

        abort_unless(
            is_string($sopDocument->pdf_path) && Storage::disk('local')->exists($sopDocument->pdf_path),
            404,
        );

        return Storage::disk('local')->download(
            $sopDocument->pdf_path,
            Str::slug($sopDocument->title).'.pdf',
        );
    }
}

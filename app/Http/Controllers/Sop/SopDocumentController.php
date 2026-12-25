<?php

namespace App\Http\Controllers\Sop;

use App\Enums\SopCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sop\SopDocumentRequest;
use App\Models\SopDocument;
use App\Support\PerPage;
use App\Support\SopQuery;
use Illuminate\Http\RedirectResponse;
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
            'documents' => SopQuery::build($request)->paginate(PerPage::resolve())->withQueryString(),
            'filters' => [
                'q' => (string) $request->input('q', ''),
                'category' => (string) $request->input('category', ''),
                'status' => (string) $request->input('status', ''),
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', SopDocument::class);

        return view('sop.form', [
            'document' => new SopDocument(['is_active' => true]),
            'categories' => SopCategory::cases(),
        ]);
    }

    public function store(SopDocumentRequest $request): RedirectResponse
    {
        Gate::authorize('create', SopDocument::class);

        $document = SopDocument::create([
            'title' => $request->string('title')->toString(),
            'category' => $request->input('category'),
            'body' => $request->filled('body') ? $request->string('body')->toString() : null,
            'pdf_path' => $request->file('pdf')?->store('sop', 'local'),
            'uploaded_by' => (int) $request->user()->id,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('sop.show', $document)->with('status', 'Dokumen tersimpan.');
    }

    public function edit(SopDocument $sopDocument): View
    {
        Gate::authorize('update', $sopDocument);

        return view('sop.form', [
            'document' => $sopDocument,
            'categories' => SopCategory::cases(),
        ]);
    }

    public function update(SopDocumentRequest $request, SopDocument $sopDocument): RedirectResponse
    {
        Gate::authorize('update', $sopDocument);

        $pdfPath = $sopDocument->pdf_path;

        if ($request->hasFile('pdf')) {
            if (is_string($pdfPath)) {
                Storage::disk('local')->delete($pdfPath);
            }

            $pdfPath = $request->file('pdf')->store('sop', 'local');
        }

        // `uploaded_by` sengaja tidak ikut berubah: pengunggah asli tetap tercatat.
        $sopDocument->update([
            'title' => $request->string('title')->toString(),
            'category' => $request->input('category'),
            'body' => $request->filled('body') ? $request->string('body')->toString() : null,
            'pdf_path' => $pdfPath,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('sop.show', $sopDocument)->with('status', 'Dokumen diperbarui.');
    }

    public function destroy(SopDocument $sopDocument): RedirectResponse
    {
        Gate::authorize('delete', $sopDocument);

        // FR-13.3: dokumen tidak dihapus fisik, hanya dinonaktifkan; berkas PDF tetap disimpan.
        $sopDocument->update(['is_active' => false]);

        return redirect()
            ->route('sop.index')
            ->with('status', 'Dokumen dinonaktifkan. Dokumen tetap ada di riwayat.');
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

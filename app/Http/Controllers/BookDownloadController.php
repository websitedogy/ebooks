<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookMaterial;
use App\Models\PublisherSetting;
use App\Services\BookExportService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookDownloadController extends Controller
{
    public function __construct(private readonly BookExportService $exports)
    {
    }

    public function download(string $slug, string $format): Response|BinaryFileResponse
    {
        abort_unless(in_array($format, ['pdf', 'epub'], true), 404);
        $book = Book::query()
            ->where('slug', $slug)
            ->where('publication_status', 'published')
            ->firstOrFail();
        abort_unless($book->nodes()->exists(), 404);

        $filename = $book->slug.'.'.$format;
        if ($format === 'pdf') {
            $pdf = $this->exports->renderPdf($book);
            $response = response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'public, max-age=3600, stale-while-revalidate=86400',
            ]);
            $response->setEtag(hash('sha256', $pdf));
            $response->isNotModified(request());

            return $response;
        }

        $path = $this->exports->createEpub($book);

        return response()->download($path, $filename, [
            'Content-Type' => 'application/epub+zip',
            'X-Content-Type-Options' => 'nosniff',
        ])->deleteFileAfterSend(true);
    }

    public function citation(string $slug, string $format): Response
    {
        abort_unless(in_array($format, ['bibtex', 'ris'], true), 404);
        $book = Book::query()
            ->where('slug', $slug)
            ->where('publication_status', 'published')
            ->firstOrFail();
        $settings = PublisherSetting::current();
        abort_unless(in_array($format, $settings->export_formats, true), 404);

        return response($this->exports->citation($book, $format, $settings), 200, [
            'Content-Type' => $format === 'bibtex' ? 'application/x-bibtex; charset=UTF-8' : 'application/x-research-info-systems; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$book->slug.'.'.($format === 'bibtex' ? 'bib' : 'ris').'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function material(string $slug, int $material): BinaryFileResponse
    {
        $book = Book::query()->where('slug', $slug)->firstOrFail();
        abort_unless($book->publication_status === 'published' || auth()->user()?->is_admin, 404);
        $file = $book->materials()->whereNotNull('storage_path')->findOrFail($material);
        abort_unless($file instanceof BookMaterial, 404);

        $path = Storage::disk('publishing_private')->path($file->storage_path);
        abort_unless(is_file($path), 404);

        return response()->download($path, $file->original_name ?? basename($path), [
            'Content-Type' => $file->mime_type ?? 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $book->publication_status === 'published' ? 'public, max-age=3600' : 'private, max-age=300',
        ]);
    }

    public function preliminaryPage(string $slug, int $material): BinaryFileResponse
    {
        $book = Book::query()->where('slug', $slug)->firstOrFail();
        abort_unless($book->publication_status === 'published' || auth()->user()?->is_admin, 404);
        $page = $book->materials()
            ->where('category', 'preliminary_page')
            ->whereNotNull('storage_path')
            ->findOrFail($material);

        $path = Storage::disk('publishing_private')->path($page->storage_path);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => $page->mime_type ?: 'image/png',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $book->publication_status === 'published' ? 'public, max-age=3600' : 'private, max-age=300',
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookMedia;
use App\Models\BookNode;
use App\Models\BookReadingProgress;
use App\Services\FrontendPayloadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReaderController extends Controller
{
    public function __construct(private readonly FrontendPayloadService $payloads)
    {
    }

    public function show(string $slug): JsonResponse
    {
        $data = $this->payloads->readerPayload($slug, auth()->user());
        abort_if($data === null, 404);

        return response()->json(['data' => $data]);
    }

    public function cover(Request $request, Book $book)
    {
        abort_unless($book->publication_status === 'published' || auth()->user()?->is_admin, 404);
        abort_unless($book->cover_image && str_starts_with($book->cover_image, 'book-covers/'), 404);

        $path = Storage::disk('publishing_private')->path($book->cover_image);
        abort_unless(is_file($path), 404);
        $mimeType = mime_content_type($path);
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        $cacheControl = $book->publication_status === 'published'
            ? 'public, max-age=86400, stale-while-revalidate=604800'
            : 'private, max-age=300';

        $wantsWebp = $request->query('format') === 'webp'
            && $mimeType !== 'image/webp'
            && function_exists('imagewebp');

        if ($wantsWebp) {
            $image = match ($mimeType) {
                'image/jpeg' => @imagecreatefromjpeg($path),
                'image/png' => @imagecreatefrompng($path),
                default => false,
            };
            if ($image !== false) {
                if ($mimeType === 'image/png') {
                    imagepalettetotruecolor($image);
                    imagealphablending($image, true);
                    imagesavealpha($image, true);
                }
                ob_start();
                $encoded = imagewebp($image, null, 82);
                $webpBytes = ob_get_clean();
                imagedestroy($image);

                if ($encoded && is_string($webpBytes) && $webpBytes !== '') {
                    return response($webpBytes, 200, [
                        'Content-Type' => 'image/webp',
                        'X-Content-Type-Options' => 'nosniff',
                        'Cache-Control' => $cacheControl,
                        'Vary' => 'Accept',
                    ]);
                }
            }
        }

        return response()->file($path, [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $cacheControl,
            'Vary' => 'Accept',
        ]);
    }

    public function node(string $slug, int $node): JsonResponse
    {
        $data = $this->payloads->nodePayload($slug, $node);
        abort_if($data === null, 404);

        return response()->json(['data' => $data]);
    }

    public function search(Request $request, string $slug): JsonResponse
    {
        $validated = $request->validate(['q' => ['required', 'string', 'min:2', 'max:120']]);
        $book = Book::query()->where('slug', $slug)->where('publication_status', 'published')->firstOrFail();
        $term = $validated['q'];
        $indexMap = $book->nodeIndexMap();
        $nodes = $book->nodes()
            ->where(function ($query) use ($term) {
                $query->where('title', 'like', "%{$term}%")
                    ->orWhere('content_html', 'like', "%{$term}%");
            })
            ->orderBy('depth')
            ->orderBy('sort_order')
            ->limit(100)
            ->get(['id', 'parent_id', 'title', 'slug', 'node_type', 'depth'])
            ->map(function (BookNode $node) use ($indexMap): array {
                return [
                    'id' => $node->id,
                    'parent_id' => $node->parent_id,
                    'title' => $node->title,
                    'slug' => $node->slug,
                    'node_type' => $node->node_type,
                    'depth' => $node->depth,
                    'index_number' => $indexMap[$node->id] ?? '',
                ];
            });

        return response()->json(['data' => $nodes]);
    }

    public function saveProgress(Request $request, string $slug): JsonResponse
    {
        $book = Book::query()->where('slug', $slug)->where('publication_status', 'published')->firstOrFail();
        $validated = $request->validate([
            'node_id' => ['nullable', 'integer'],
            'progress_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'scroll_position' => ['required', 'integer', 'min:0', 'max:10000000'],
        ]);

        if (! empty($validated['node_id'])) {
            $book->nodes()->whereKey($validated['node_id'])->firstOrFail();
        }

        $progress = BookReadingProgress::updateOrCreate(
            ['user_id' => $request->user()->id, 'book_id' => $book->id],
            [
                'book_node_id' => $validated['node_id'] ?? null,
                'progress_percent' => $validated['progress_percent'],
                'scroll_position' => $validated['scroll_position'],
                'last_read_at' => now(),
            ],
        );

        return response()->json([
            'data' => [
                'node_id' => $progress->book_node_id,
                'progress_percent' => $progress->progress_percent,
                'scroll_position' => $progress->scroll_position,
            ],
        ]);
    }

    public function bookmarks(Request $request, string $slug): JsonResponse
    {
        $book = Book::query()->where('slug', $slug)->where('publication_status', 'published')->firstOrFail();
        $bookmarks = $request->user()->bookmarks()
            ->where('book_id', $book->id)
            ->with('node:id,title,node_type,depth')
            ->latest()
            ->get()
            ->map(fn ($bookmark) => $bookmark->node);

        return response()->json(['data' => $bookmarks]);
    }

    public function addBookmark(Request $request, string $slug): JsonResponse
    {
        $book = Book::query()->where('slug', $slug)->where('publication_status', 'published')->firstOrFail();
        $validated = $request->validate(['node_id' => ['required', 'integer']]);
        $node = $book->nodes()->whereKey($validated['node_id'])->firstOrFail();
        $request->user()->bookmarks()->firstOrCreate([
            'book_id' => $book->id,
            'book_node_id' => $node->id,
        ]);

        return response()->json(['message' => 'Section bookmarked.'], 201);
    }

    public function removeBookmark(Request $request, string $slug, int $node): JsonResponse
    {
        $book = Book::query()->where('slug', $slug)->where('publication_status', 'published')->firstOrFail();
        $book->nodes()->whereKey($node)->firstOrFail();
        $request->user()->bookmarks()->where('book_id', $book->id)->where('book_node_id', $node)->delete();

        return response()->json(['message' => 'Bookmark removed.']);
    }

    public function media(string $slug, int $media)
    {
        $book = Book::query()->where('slug', $slug)->firstOrFail();
        abort_unless($book->publication_status === 'published' || auth()->user()?->is_admin, 404);
        $file = BookMedia::where('book_id', $book->id)->findOrFail($media);
        abort_unless(in_array($file->mime_type, [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'application/pdf',
            ...BookMedia::WORD_DOCUMENT_MIME_TYPES,
        ], true), 404);

        $path = Storage::disk('publishing_private')->path($file->storage_path);
        abort_unless(is_file($path), 404);

        if (in_array($file->mime_type, BookMedia::WORD_DOCUMENT_MIME_TYPES, true)) {
            return response()->download($path, $file->original_name ?? 'chapter-document', [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=3600',
            ]);
        }

        return response()->file($path, [
            'Content-Type' => $file->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}

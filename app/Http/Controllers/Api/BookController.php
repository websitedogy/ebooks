<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FrontendPayloadService;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function __construct(private readonly FrontendPayloadService $payloads)
    {
    }

    public function latest()
    {
        return response()->json(['data' => $this->payloads->latestBooks()]);
    }

    public function popular()
    {
        return response()->json(['data' => $this->payloads->popularBooks()]);
    }

    public function categories()
    {
        return response()->json(['data' => $this->payloads->categoriesSummary()]);
    }

    public function category(Request $request, string $slug)
    {
        $page = max(1, (int) $request->query('page', 1));
        $detail = $this->payloads->categoryDetail($slug, $page, (int) config('seo.catalog_per_page', 12));
        abort_if($detail === null, 404);

        return response()->json(['data' => $detail]);
    }

    public function authors()
    {
        return response()->json(['data' => $this->payloads->authorsSummary()]);
    }

    public function author(string $slug)
    {
        $author = $this->payloads->authorDetail($slug);
        abort_if($author === null, 404);

        return response()->json(['data' => $author]);
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'string', 'max:120'],
            'category' => ['sometimes', 'string', 'max:80'],
            'type' => ['sometimes', 'string', 'in:Book,Journal'],
            'year' => ['sometimes', 'integer', 'min:1000', 'max:9999'],
        ]);

        return response()->json(['data' => $this->payloads->catalog($validated)]);
    }

    public function show(string $slug)
    {
        $book = $this->payloads->bookDetail($slug);
        abort_if($book === null, 404);

        return response()->json([
            'data' => $book,
            'related' => $this->payloads->relatedBooks($book, 4),
        ]);
    }
}

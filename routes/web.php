<?php

use App\Http\Controllers\Admin\PublisherSettingsController;
use App\Http\Controllers\Admin\PublishingController;
use App\Http\Controllers\AdsTxtController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookDownloadController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\ProposalSubmissionController;
use App\Http\Controllers\ReaderController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Models\Book;
use App\Services\FrontendPayloadService;
use App\Services\SeoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$findReaderNodeIdBySlug = static function (array $nodes, string $targetSlug) use (&$findReaderNodeIdBySlug): ?int {
    foreach ($nodes as $node) {
        if (($node['slug'] ?? null) === $targetSlug) {
            return (int) $node['id'];
        }
        if (! empty($node['children'])) {
            $found = $findReaderNodeIdBySlug($node['children'], $targetSlug);
            if ($found !== null) {
                return $found;
            }
        }
    }

    return null;
};

$renderPortalPage = static function (
    Request $request,
    string $page,
    array $initialData,
    FrontendPayloadService $payloads,
    SeoService $seo,
    array $seoContext = [],
) {
    $settings = $payloads->publisherSettings();
    $initialData['page'] = $page;

    $seoMeta = $seo->build($page, [
        'settings' => $settings,
        ...$seoContext,
    ], $request);

    return view('welcome', [
        'initialData' => $initialData,
        'seoMeta' => $seoMeta,
    ]);
};

Route::get('/robots.txt', RobotsController::class)->name('robots');
Route::get('/ads.txt', AdsTxtController::class)->name('ads.txt');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemap_index.xml', [SitemapController::class, 'index'])->name('sitemap.index.alt');
Route::get('/pages-sitemap.xml', [SitemapController::class, 'pages'])->name('sitemap.pages');
Route::get('/ebooks-sitemap.xml', [SitemapController::class, 'ebooks'])->name('sitemap.ebooks');
Route::get('/categories-sitemap.xml', [SitemapController::class, 'categories'])->name('sitemap.categories');
Route::get('/authors-sitemap.xml', [SitemapController::class, 'authors'])->name('sitemap.authors');

Route::get('/', function (Request $request, FrontendPayloadService $payloads, SeoService $seo) use ($renderPortalPage) {
    $latestBooks = $payloads->latestBooks();
    $categories = $payloads->categoriesSummary();

    return $renderPortalPage($request, 'home', [
        'latestBooks' => $latestBooks,
        'categories' => $categories,
    ], $payloads, $seo, [
        'latestBooks' => $latestBooks,
    ]);
})->name('home');

Route::get('/about', function (Request $request, FrontendPayloadService $payloads, SeoService $seo) use ($renderPortalPage) {
    return $renderPortalPage($request, 'about', [], $payloads, $seo);
})->name('about');

Route::get('/books', function (Request $request, FrontendPayloadService $payloads, SeoService $seo) use ($renderPortalPage) {
    $filters = [
        'q' => (string) $request->query('q', ''),
        'category' => (string) $request->query('category', ''),
        'type' => (string) $request->query('type', 'Book'),
        'year' => (string) $request->query('year', ''),
    ];
    $allBooks = $payloads->catalog($filters);
    $pageNumber = max(1, (int) $request->query('page', 1));
    $paginated = $payloads->paginateArray($allBooks, $pageNumber, (int) config('seo.catalog_per_page', 12), '/books');

    return $renderPortalPage($request, 'catalog', [
        'books' => $allBooks,
        'paginatedBooks' => $paginated['items'],
        'pagination' => $paginated['pagination'],
        'filters' => $filters,
        'categories' => $payloads->categoriesSummary(),
    ], $payloads, $seo, [
        'books' => $paginated['items'],
        'filters' => $filters,
        'pagination' => $paginated['pagination'],
    ]);
})->name('books.index');

Route::get('/categories', function (Request $request, FrontendPayloadService $payloads, SeoService $seo) use ($renderPortalPage) {
    $categories = $payloads->categoriesSummary();

    return $renderPortalPage($request, 'categories', [
        'categories' => $categories,
    ], $payloads, $seo, [
        'categories' => $categories,
    ]);
})->name('categories.index');

Route::get('/categories/{slug}', function (string $slug, Request $request, FrontendPayloadService $payloads, SeoService $seo) use ($renderPortalPage) {
    $pageNumber = max(1, (int) $request->query('page', 1));
    $detail = $payloads->categoryDetail($slug, $pageNumber, (int) config('seo.catalog_per_page', 12));
    abort_if($detail === null, 404);

    return $renderPortalPage($request, 'category', [
        'categoryDetail' => $detail['category'],
        'books' => $detail['books'],
        'pagination' => $detail['pagination'],
        'categories' => $payloads->categoriesSummary(),
    ], $payloads, $seo, [
        'category' => $detail['category'],
        'books' => $detail['books'],
        'pagination' => $detail['pagination'],
    ]);
})->name('categories.show');

Route::get('/authors', function (Request $request, FrontendPayloadService $payloads, SeoService $seo) use ($renderPortalPage) {
    $authors = $payloads->authorsSummary();

    return $renderPortalPage($request, 'authors', [
        'authors' => $authors,
    ], $payloads, $seo, [
        'authors' => $authors,
    ]);
})->name('authors.index');

Route::get('/authors/{slug}', function (string $slug, Request $request, FrontendPayloadService $payloads, SeoService $seo) use ($renderPortalPage) {
    $author = $payloads->authorDetail($slug);
    abort_if($author === null, 404);

    return $renderPortalPage($request, 'author', [
        'authorDetail' => $author,
    ], $payloads, $seo, [
        'author' => $author,
    ]);
})->name('authors.show');

$parseViewCode = static function (Request $request): string {
    $rawQuery = (string) $request->getQueryString();
    if ($rawQuery === '') {
        return '';
    }
    $firstSegment = strtok(urldecode($rawQuery), '&');
    $code = strtok((string) $firstSegment, '=');

    return trim((string) $code);
};

$renderBookDetail = static function (string $slug, Request $request, FrontendPayloadService $payloads, SeoService $seo) use ($renderPortalPage) {
    abort_if($slug === '', 404);
    $book = $payloads->bookDetail($slug);
    if ($book === null) {
        $isArchived = Book::query()->where('slug', $slug)->where('publication_status', 'archived')->exists();
        abort($isArchived ? 410 : 404);
    }

    $relatedBooks = $payloads->relatedBooks($book, 4);

    return $renderPortalPage($request, 'detail', [
        'book' => $book,
        'relatedBooks' => $relatedBooks,
    ], $payloads, $seo, [
        'book' => $book,
    ]);
};

$renderReaderPage = static function (
    string $slug,
    ?string $nodeSlug,
    Request $request,
    FrontendPayloadService $payloads,
    SeoService $seo,
) use ($findReaderNodeIdBySlug, $renderPortalPage) {
    abort_if($slug === '', 404);
    $book = $payloads->bookDetail($slug);
    if ($book === null) {
        $isArchived = Book::query()->where('slug', $slug)->where('publication_status', 'archived')->exists();
        abort($isArchived ? 410 : 404);
    }

    $reader = $payloads->readerPayload($slug, auth()->user());
    abort_if($reader === null, 404);

    if ($nodeSlug !== null && $nodeSlug !== '') {
        $nodeId = $findReaderNodeIdBySlug($reader['nodes'], $nodeSlug);
        abort_if($nodeId === null, 404);
        $node = $payloads->nodePayload($slug, $nodeId);
        abort_if($node === null, 404);
    } else {
        $initialNodeId = $reader['progress']['node_id'] ?? ($reader['nodes'][0]['id'] ?? null);
        $node = $initialNodeId ? $payloads->nodePayload($slug, (int) $initialNodeId) : null;
    }

    return $renderPortalPage($request, 'reader', [
        'book' => $book,
        'reader' => $reader,
        'node' => $node,
    ], $payloads, $seo, [
        'book' => $book,
        'node' => $node,
    ]);
};

Route::get('/book-view.php', function (Request $request, FrontendPayloadService $payloads, SeoService $seo) use ($parseViewCode, $renderBookDetail) {
    return $renderBookDetail($parseViewCode($request), $request, $payloads, $seo);
})->name('books.view');

Route::get('/chapter-view.php', function (Request $request, FrontendPayloadService $payloads, SeoService $seo) use ($parseViewCode, $renderReaderPage) {
    $code = $parseViewCode($request);
    abort_if($code === '', 404);

    if (str_contains($code, '.')) {
        $bookSlug = (string) strstr($code, '.', true);
        $nodeSlug = $code;

        return $renderReaderPage($bookSlug, $nodeSlug, $request, $payloads, $seo);
    }

    return $renderReaderPage($code, null, $request, $payloads, $seo);
})->name('books.chapters.view');

Route::get('/books/{slug}', function (string $slug, Request $request, FrontendPayloadService $payloads, SeoService $seo) use ($renderBookDetail) {
    return $renderBookDetail($slug, $request, $payloads, $seo);
})->name('books.show');

Route::get('/books/{slug}/read', function (string $slug, Request $request, FrontendPayloadService $payloads, SeoService $seo) use ($renderReaderPage) {
    return $renderReaderPage($slug, null, $request, $payloads, $seo);
})->name('books.read');

Route::get('/books/{slug}/chapters/{nodeSlug}', function (
    string $slug,
    string $nodeSlug,
    Request $request,
    FrontendPayloadService $payloads,
    SeoService $seo,
) use ($renderReaderPage) {
    return $renderReaderPage($slug, $nodeSlug, $request, $payloads, $seo);
})->name('books.chapters.show');

Route::get('/books/{slug}/download/{format}', [BookDownloadController::class, 'download'])
    ->whereIn('format', ['pdf', 'epub'])
    ->name('books.download');
Route::get('/books/{slug}/citation/{format}', [BookDownloadController::class, 'citation'])
    ->whereIn('format', ['bibtex', 'ris'])
    ->name('books.citation');
Route::get('/books/{slug}/materials/{material}', [BookDownloadController::class, 'material'])
    ->whereNumber('material')
    ->name('books.materials.download');
Route::get('/books/{slug}/preliminary-pages/{material}', [BookDownloadController::class, 'preliminaryPage'])
    ->whereNumber('material')
    ->name('books.preliminary-page');
Route::get('/books/{book}/cover', [ReaderController::class, 'cover'])->name('books.cover');

Route::get('/submit-proposal', fn (Request $request, FrontendPayloadService $payloads, SeoService $seo) => $renderPortalPage($request, 'proposal', [], $payloads, $seo))->name('proposal');
Route::get('/faqs', fn (Request $request, FrontendPayloadService $payloads, SeoService $seo) => $renderPortalPage($request, 'faqs', [], $payloads, $seo))->name('faqs');
Route::get('/policies', fn (Request $request, FrontendPayloadService $payloads, SeoService $seo) => $renderPortalPage($request, 'policies', [], $payloads, $seo))->name('policies');
Route::get('/contact', fn (Request $request, FrontendPayloadService $payloads, SeoService $seo) => $renderPortalPage($request, 'contact', [], $payloads, $seo))->name('contact');

Route::post('/submit-proposal', [ProposalSubmissionController::class, 'store'])
    ->middleware('throttle:proposal');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:contact');

Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
Route::post('/auth/google/one-tap', [GoogleAuthController::class, 'oneTap'])
    ->middleware('throttle:10,1')
    ->name('auth.google.one_tap');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/account', [AuthController::class, 'account'])->middleware('auth')->name('account');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [PublishingController::class, 'index'])->name('index');
    Route::get('/publisher-settings', [PublisherSettingsController::class, 'edit'])->name('publisher-settings.edit');
    Route::put('/publisher-settings', [PublisherSettingsController::class, 'update'])->name('publisher-settings.update');
    Route::put('/password', [AuthController::class, 'updateAdminPassword'])->name('password.update');
    Route::get('/readers', [PublishingController::class, 'readers'])->name('readers.index');
    Route::get('/seo/categories', [PublishingController::class, 'seoCategories'])->name('seo.categories.index');
    Route::put('/seo/categories', [PublishingController::class, 'updateSeoCategory'])->name('seo.categories.update');
    Route::get('/chapters', [PublishingController::class, 'chaptersIndex'])->name('chapters.index');
    Route::get('/books/create', [PublishingController::class, 'create'])->name('books.create');
    Route::post('/books', [PublishingController::class, 'store'])->name('books.store');
    Route::get('/books/{book}/workflow', [PublishingController::class, 'workflow'])->name('books.workflow');
    Route::get('/books/{book}/edit', [PublishingController::class, 'edit'])->name('books.edit');
    Route::get('/books/{book}/details', [PublishingController::class, 'editDetails'])->name('books.details.edit');
    Route::get('/books/{book}/history', [PublishingController::class, 'history'])->name('books.history');
    Route::put('/books/{book}', [PublishingController::class, 'update'])->name('books.update');
    Route::post('/books/{book}/publish', [PublishingController::class, 'publish'])->name('books.publish');
    Route::post('/books/{book}/submit-review', [PublishingController::class, 'submitForReview'])->name('books.submit-review');
    Route::post('/books/{book}/archive', [PublishingController::class, 'archive'])->name('books.archive');
    Route::post('/books/{book}/unpublish', [PublishingController::class, 'unpublish'])->name('books.unpublish');
    Route::get('/books/{book}/materials', [PublishingController::class, 'editMaterials'])->name('books.materials.edit');
    Route::put('/books/{book}/materials', [PublishingController::class, 'updateMaterials'])->name('books.materials.update');
    Route::post('/books/{book}/editor-images', [PublishingController::class, 'uploadEditorImage'])->name('books.editor-images.store');
    Route::get('/books/{book}/nodes/create', [PublishingController::class, 'createNode'])->name('nodes.create');
    Route::post('/books/{book}/nodes', [PublishingController::class, 'addNode'])->name('nodes.store');
    Route::get('/nodes/{node}/edit', [PublishingController::class, 'editNode'])->name('nodes.edit');
    Route::put('/nodes/{node}', [PublishingController::class, 'updateNode'])->name('nodes.update');
    Route::delete('/nodes/{node}', [PublishingController::class, 'deleteNode'])->name('nodes.delete');
    Route::get('/books/{book}/preview', [PublishingController::class, 'preview'])->name('books.preview');
});

Route::get('/api/books/{slug}/reader', [ReaderController::class, 'show']);
Route::get('/api/books/{slug}/reader/search', [ReaderController::class, 'search']);
Route::get('/api/books/{slug}/reader/nodes/{node}', [ReaderController::class, 'node']);
Route::get('/api/books/{slug}/media/{media}', [ReaderController::class, 'media'])->name('books.media');
Route::middleware('auth')->group(function () {
    Route::post('/api/books/{slug}/reader/progress', [ReaderController::class, 'saveProgress']);
    Route::get('/api/books/{slug}/reader/bookmarks', [ReaderController::class, 'bookmarks']);
    Route::post('/api/books/{slug}/reader/bookmarks', [ReaderController::class, 'addBookmark']);
    Route::delete('/api/books/{slug}/reader/bookmarks/{node}', [ReaderController::class, 'removeBookmark']);
});

Route::get('/api/books/latest', [BookController::class, 'latest']);
Route::get('/api/books/popular', [BookController::class, 'popular']);
Route::get('/api/categories', [BookController::class, 'categories']);
Route::get('/api/categories/{slug}', [BookController::class, 'category']);
Route::get('/api/authors', [BookController::class, 'authors']);
Route::get('/api/authors/{slug}', [BookController::class, 'author']);
Route::get('/api/books', [BookController::class, 'index']);
Route::get('/api/books/{slug}', [BookController::class, 'show']);

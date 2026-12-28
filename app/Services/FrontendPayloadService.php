<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookContributor;
use App\Models\BookMaterial;
use App\Models\BookMedia;
use App\Models\BookNode;
use App\Models\BookReadingProgress;
use App\Models\CategorySeo;
use App\Models\PublisherSetting;
use App\Models\User;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class FrontendPayloadService
{
    private const VERSION_KEY = 'frontend.catalog_version';
    private const CACHE_TTL_SECONDS = 600;

    private static ?int $requestVersion = null;
    private static ?PublisherSetting $requestSettings = null;

    public function store(): CacheRepository
    {
        return Cache::store(app()->environment('testing') ? 'array' : 'file');
    }

    public function version(): int
    {
        if (self::$requestVersion !== null) {
            return self::$requestVersion;
        }

        return self::$requestVersion = (int) $this->store()->get(self::VERSION_KEY, 1);
    }

    public function bumpVersion(): void
    {
        $next = ((int) $this->store()->get(self::VERSION_KEY, 1)) + 1;
        $this->store()->forever(self::VERSION_KEY, $next);
        self::$requestVersion = $next;
        self::$requestSettings = null;
    }

    public function publisherSettings(): PublisherSetting
    {
        if (self::$requestSettings !== null) {
            return self::$requestSettings;
        }

        $key = sprintf('frontend.v%d.publisher_settings', $this->version());

        return self::$requestSettings = $this->store()->remember(
            $key,
            self::CACHE_TTL_SECONDS,
            fn (): PublisherSetting => PublisherSetting::query()->findOrFail(1),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function latestBooks(): array
    {
        $key = sprintf('frontend.v%d.latest_books', $this->version());

        return $this->store()->remember($key, self::CACHE_TTL_SECONDS, function (): array {
            $settings = $this->publisherSettings();

            return Book::query()
                ->where('publication_status', 'published')
                ->where('content_type', 'Book')
                ->with(['contributors', 'materials'])
                ->select($this->catalogColumns())
                ->orderByDesc('published_year')
                ->orderBy('title')
                ->limit(4)
                ->get()
                ->map(fn (Book $book): array => $this->serializeBook($book, $settings))
                ->values()
                ->all();
        });
    }

    /**
     * @param array{q?: string|null, category?: string|null, type?: string|null, year?: int|string|null} $filters
     * @return list<array<string, mixed>>
     */
    public function catalog(array $filters = []): array
    {
        $normalized = [
            'q' => trim((string) ($filters['q'] ?? '')),
            'category' => trim((string) ($filters['category'] ?? '')),
            'type' => trim((string) ($filters['type'] ?? '')),
            'year' => isset($filters['year']) && $filters['year'] !== '' ? (int) $filters['year'] : null,
        ];
        $key = sprintf('frontend.v%d.catalog.%s', $this->version(), md5((string) json_encode($normalized)));

        return $this->store()->remember($key, self::CACHE_TTL_SECONDS, function () use ($normalized): array {
            $settings = $this->publisherSettings();

            return Book::query()
                ->where('publication_status', 'published')
                ->when($normalized['q'] !== '', function ($query) use ($normalized) {
                    $term = $normalized['q'];
                    $query->where(function ($subQuery) use ($term) {
                        $subQuery->where('title', 'like', "%{$term}%")
                            ->orWhere('author', 'like', "%{$term}%")
                            ->orWhere('description', 'like', "%{$term}%")
                            ->orWhere('category', 'like', "%{$term}%");
                    });
                })
                ->when($normalized['category'] !== '', fn ($query) => $query->where('category', $normalized['category']))
                ->when($normalized['type'] !== '', fn ($query) => $query->where('content_type', $normalized['type']))
                ->when($normalized['year'] !== null, fn ($query) => $query->where('published_year', $normalized['year']))
                ->with(['contributors', 'materials'])
                ->select($this->catalogColumns())
                ->orderByDesc('is_featured')
                ->orderBy('title')
                ->get()
                ->map(fn (Book $book): array => $this->serializeBook($book, $settings))
                ->values()
                ->all();
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function bookDetail(string $slug): ?array
    {
        $key = sprintf('frontend.v%d.book.%s', $this->version(), sha1($slug));

        return $this->store()->remember($key, self::CACHE_TTL_SECONDS, function () use ($slug): ?array {
            $book = Book::with(['contributors', 'materials'])
                ->where('slug', $slug)
                ->where('publication_status', 'published')
                ->first($this->catalogColumns());

            if (! $book) {
                return null;
            }

            $publicationNumbers = $this->publicationNumbers($book);
            $book->setAttribute('edition_number', $publicationNumbers['edition_number']);
            $book->setAttribute('volume_number', $publicationNumbers['volume_number']);
            $payload = $this->serializeBook($book, $this->publisherSettings());
            $readerPayload = $this->readerPublicData($slug);
            $payload['outline_nodes'] = $readerPayload['nodes'] ?? [];

            return $payload;
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function popularBooks(int $limit = 4): array
    {
        $key = sprintf('frontend.v%d.popular_books.%d', $this->version(), $limit);

        return $this->store()->remember($key, self::CACHE_TTL_SECONDS, function () use ($limit): array {
            $settings = $this->publisherSettings();

            return Book::query()
                ->where('publication_status', 'published')
                ->where('content_type', 'Book')
                ->with(['contributors', 'materials'])
                ->select($this->catalogColumns())
                ->orderByDesc('is_featured')
                ->orderByDesc('published_year')
                ->orderBy('title')
                ->limit($limit)
                ->get()
                ->map(fn (Book $book): array => $this->serializeBook($book, $settings))
                ->values()
                ->all();
        });
    }

    /**
     * @param array<string, mixed> $book
     * @return list<array<string, mixed>>
     */
    public function relatedBooks(array $book, int $limit = 4): array
    {
        $slug = (string) ($book['slug'] ?? '');
        $category = (string) ($book['category'] ?? '');
        $key = sprintf('frontend.v%d.related.%s.%d', $this->version(), sha1($slug.'|'.$category), $limit);

        return $this->store()->remember($key, self::CACHE_TTL_SECONDS, function () use ($slug, $category, $limit): array {
            $settings = $this->publisherSettings();

            $matches = Book::query()
                ->where('publication_status', 'published')
                ->where('slug', '!=', $slug)
                ->when($category !== '', fn ($q) => $q->where('category', $category))
                ->with(['contributors', 'materials'])
                ->select($this->catalogColumns())
                ->orderByDesc('is_featured')
                ->orderByDesc('published_year')
                ->orderBy('title')
                ->limit($limit)
                ->get();

            if ($matches->count() < $limit) {
                $existingIds = $matches->pluck('id')->all();
                $more = Book::query()
                    ->where('publication_status', 'published')
                    ->where('slug', '!=', $slug)
                    ->when($existingIds !== [], fn ($q) => $q->whereNotIn('id', $existingIds))
                    ->with(['contributors', 'materials'])
                    ->select($this->catalogColumns())
                    ->orderByDesc('is_featured')
                    ->orderByDesc('published_year')
                    ->orderBy('title')
                    ->limit($limit - $matches->count())
                    ->get();
                $matches = $matches->concat($more);
            }

            return $matches
                ->map(fn (Book $item): array => $this->serializeBook($item, $settings))
                ->values()
                ->all();
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function categoriesSummary(): array
    {
        $key = sprintf('frontend.v%d.categories_summary', $this->version());

        return $this->store()->remember($key, self::CACHE_TTL_SECONDS, function (): array {
            $defaults = config('seo.default_categories', []);
            $customCategories = CategorySeo::query()->get()->keyBy(fn (CategorySeo $item) => Str::lower($item->name));

            $counts = Book::query()
                ->where('publication_status', 'published')
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->selectRaw('category, COUNT(*) as total, MAX(updated_at) as latest_updated_at')
                ->groupBy('category')
                ->get()
                ->keyBy(fn ($row) => Str::lower((string) $row->category));

            $allNames = collect(array_keys($defaults))
                ->merge($counts->pluck('category'))
                ->merge($customCategories->pluck('name'))
                ->map(fn ($name) => trim((string) $name))
                ->filter()
                ->unique(fn ($name) => Str::lower($name))
                ->sort()
                ->values();

            return $allNames->map(function (string $name) use ($defaults, $customCategories, $counts): array {
                $lower = Str::lower($name);
                /** @var CategorySeo|null $seo */
                $seo = $customCategories->get($lower);
                $default = $defaults[$name] ?? null;
                $countRow = $counts->get($lower);

                $slug = $seo?->slug ?: ($default['slug'] ?? Str::slug($name));
                $description = $seo?->description ?: ($default['description'] ?? "Browse peer-reviewed open-access {$name} ebooks and scholarly monographs on RASA Ebooks.");

                return [
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $description,
                    'book_count' => (int) ($countRow->total ?? 0),
                    'updated_at' => $seo?->updated_at?->toIso8601String() ?? ($countRow?->latest_updated_at ? \Illuminate\Support\Carbon::parse($countRow->latest_updated_at)->toIso8601String() : null),
                    'seo_title' => $seo?->seo_title,
                    'meta_description' => $seo?->meta_description,
                    'focus_keyword' => $seo?->focus_keyword,
                    'canonical_url' => $seo?->canonical_url,
                    'og_image' => $seo?->og_image,
                    'meta_robots' => $seo?->meta_robots,
                ];
            })->all();
        });
    }

    /**
     * @return array{category: array<string, mixed>, books: list<array<string, mixed>>, pagination: array<string, mixed>}|null
     */
    public function categoryDetail(string $slug, int $page = 1, int $perPage = 12): ?array
    {
        $category = collect($this->categoriesSummary())->first(
            fn (array $item) => $item['slug'] === $slug || Str::slug((string) $item['name']) === $slug
        );

        if (! $category) {
            return null;
        }

        $perPage = max(1, $perPage);
        $total = (int) ($category['book_count'] ?? 0);
        $query = Book::query()
            ->where('publication_status', 'published')
            ->where('category', $category['name']);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $currentPage = max(1, min($page, $lastPage));
        $key = sprintf(
            'frontend.v%d.category_detail.%s.%d.%d',
            $this->version(),
            sha1($category['slug']),
            $currentPage,
            $perPage,
        );

        return $this->store()->remember($key, self::CACHE_TTL_SECONDS, function () use (
            $category,
            $query,
            $total,
            $perPage,
            $currentPage,
            $lastPage,
        ): array {
            $books = $query
                ->with(['contributors'])
                ->select($this->catalogColumns())
                ->orderByDesc('is_featured')
                ->orderBy('title')
                ->offset(($currentPage - 1) * $perPage)
                ->limit($perPage)
                ->get()
                ->map(fn (Book $book): array => $this->serializeBook($book, $this->publisherSettings(), false))
                ->values()
                ->all();

            return [
                'category' => $category,
                'books' => $books,
                'pagination' => [
                    'total' => $total,
                    'per_page' => $perPage,
                    'current_page' => $currentPage,
                    'last_page' => $lastPage,
                    'base_path' => '/categories/'.$category['slug'],
                ],
            ];
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function authorsSummary(): array
    {
        $key = sprintf('frontend.v%d.authors_summary', $this->version());

        return $this->store()->remember($key, self::CACHE_TTL_SECONDS, function (): array {
            $settings = $this->publisherSettings();
            $publishedBooks = Book::query()
                ->where('publication_status', 'published')
                ->with(['contributors', 'materials'])
                ->orderByDesc('published_year')
                ->orderBy('title')
                ->get();

            $profiles = [];

            foreach ($publishedBooks as $book) {
                $serializedBook = $this->serializeBook($book, $settings);
                $contributors = $book->contributors;

                if ($contributors->isEmpty()) {
                    $fallbackNames = preg_split('/[\r\n;]+/', (string) $book->author, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                    foreach ($fallbackNames as $fallbackName) {
                        $name = trim($fallbackName);
                        if ($name === '') {
                            continue;
                        }
                        $slug = Str::slug($name);
                        if ($slug === '') {
                            continue;
                        }
                        if (! isset($profiles[$slug])) {
                            $profiles[$slug] = [
                                'name' => $name,
                                'slug' => $slug,
                                'orcid_id' => null,
                                'institution' => null,
                                'department' => null,
                                'city' => null,
                                'state' => null,
                                'country' => null,
                                'biography' => null,
                                'updated_at' => $book->updated_at?->toIso8601String(),
                                'books' => [],
                            ];
                        }
                        $profiles[$slug]['books'][$book->slug] = $serializedBook;
                    }
                    continue;
                }

                foreach ($contributors as $contributor) {
                    $name = trim((string) $contributor->full_name);
                    if ($name === '') {
                        continue;
                    }
                    $slug = Str::slug($name);
                    if ($slug === '') {
                        continue;
                    }
                    if (! isset($profiles[$slug])) {
                        $profiles[$slug] = [
                            'name' => $name,
                            'slug' => $slug,
                            'orcid_id' => $contributor->orcid_id,
                            'institution' => $contributor->institution,
                            'department' => $contributor->department,
                            'city' => $contributor->city,
                            'state' => $contributor->state,
                            'country' => $contributor->country,
                            'biography' => $contributor->biography,
                            'updated_at' => $contributor->updated_at?->toIso8601String() ?? $book->updated_at?->toIso8601String(),
                            'books' => [],
                        ];
                    } else {
                        $profiles[$slug]['orcid_id'] = $profiles[$slug]['orcid_id'] ?: $contributor->orcid_id;
                        $profiles[$slug]['institution'] = $profiles[$slug]['institution'] ?: $contributor->institution;
                        $profiles[$slug]['department'] = $profiles[$slug]['department'] ?: $contributor->department;
                        $profiles[$slug]['city'] = $profiles[$slug]['city'] ?: $contributor->city;
                        $profiles[$slug]['state'] = $profiles[$slug]['state'] ?: $contributor->state;
                        $profiles[$slug]['country'] = $profiles[$slug]['country'] ?: $contributor->country;
                        $profiles[$slug]['biography'] = $profiles[$slug]['biography'] ?: $contributor->biography;
                    }
                    $profiles[$slug]['books'][$book->slug] = $serializedBook;
                }
            }

            return collect($profiles)
                ->map(function (array $profile): array {
                    $books = array_values($profile['books']);
                    $profile['book_count'] = count($books);
                    $profile['books'] = $books;

                    return $profile;
                })
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->all();
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function authorDetail(string $slug): ?array
    {
        return collect($this->authorsSummary())->first(fn (array $author) => $author['slug'] === $slug);
    }

    /**
     * @param list<array<string, mixed>> $items
     * @return array{items: list<array<string, mixed>>, pagination: array<string, mixed>}
     */
    public function paginateArray(array $items, int $page, int $perPage, string $basePath): array
    {
        $total = count($items);
        $perPage = max(1, $perPage);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $currentPage = max(1, min($page, $lastPage));
        $offset = ($currentPage - 1) * $perPage;

        return [
            'items' => array_slice($items, $offset, $perPage),
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $currentPage,
                'last_page' => $lastPage,
                'base_path' => $basePath,
            ],
        ];
    }

    /**
     * @return array{book: array<string, mixed>, nodes: list<array<string, mixed>>, first_node_id: int|null}|null
     */
    public function readerPublicData(string $slug): ?array
    {
        $key = sprintf('frontend.v%d.reader.%s', $this->version(), sha1($slug));

        return $this->store()->remember($key, self::CACHE_TTL_SECONDS, function () use ($slug): ?array {
            $book = Book::with(['contributors', 'materials'])
                ->where('slug', $slug)
                ->where('publication_status', 'published')
                ->first();

            if (! $book) {
                return null;
            }

            $settings = $this->publisherSettings();
            $publisherMetadata = $book->publishingMetadata($settings);
            $publicationNumbers = $this->publicationNumbers($book);

            $allNodes = $book->nodes()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get([
                    'id',
                    'book_id',
                    'parent_id',
                    'node_type',
                    'title',
                    'slug',
                    'sort_order',
                    'depth',
                    'chapter_number',
                    'subtitle',
                    'page_start',
                    'page_end',
                    'abstract',
                    'keywords',
                ]);

            $indexMap = $book->nodeIndexMap($allNodes);
            $byParent = $allNodes->groupBy(fn (BookNode $node): int => (int) ($node->parent_id ?? 0));
            $roots = $byParent->get(0, collect())->values();
            $chapterReferenceIds = $book->nodes()
                ->where('depth', 1)
                ->whereNotNull('references_html')
                ->where('references_html', '<>', '')
                ->pluck('id')
                ->flip();

            $preliminaryPages = $book->materials
                ->where('category', 'preliminary_page')
                ->whereNotNull('storage_path')
                ->sortBy('sort_order')
                ->map(fn (BookMaterial $material): array => [
                    'id' => $material->id,
                    'page_number' => $material->sort_order,
                    'title' => $material->title,
                    'image_url' => route('books.preliminary-page', [
                        'slug' => $book->slug,
                        'material' => $material->id,
                    ], false),
                ])
                ->values()
                ->all();

            $bookReferences = $book->materials
                ->where('category', 'book_references')
                ->whereNull('storage_path')
                ->value('content_text');

            $bookFiles = $book->materials
                ->where('category', '!=', 'preliminary_page')
                ->whereNotNull('storage_path')
                ->map(fn (BookMaterial $material): array => [
                    'id' => $material->id,
                    'category' => $material->category,
                    'title' => $material->title,
                    'original_name' => $material->original_name,
                    'download_url' => route('books.materials.download', [
                        'slug' => $book->slug,
                        'material' => $material->id,
                    ], false),
                ])
                ->values()
                ->all();

            $nodesTree = $roots->map(fn (BookNode $node): array => $this->nodeTree($node, $byParent, $indexMap, $chapterReferenceIds))->values()->all();

            return [
                'book' => [
                    'id' => $book->id,
                    'title' => $book->title,
                    'slug' => $book->slug,
                    'subtitle' => $book->subtitle,
                    'subtitle_color' => $book->subtitle_color,
                    'book_type' => $book->book_type,
                    'author' => $book->author,
                    'book_authors' => $book->contributors->where('role', 'author')
                        ->map(fn (BookContributor $contributor) => $contributor->publicMetadata())
                        ->values()
                        ->all(),
                    'volume_editors' => $book->contributors->where('role', 'editor')
                        ->map(fn (BookContributor $contributor) => $contributor->publicMetadata())
                        ->values()
                        ->all(),
                    'published_year' => $book->published_year,
                    'publication_date' => $book->publication_date?->toDateString(),
                    'description' => $book->description,
                    'about_book' => $book->about_book,
                    'doi' => $book->doi,
                    'isbn' => $book->isbn,
                    'ebook_isbn' => $book->ebook_isbn,
                    'print_isbn' => $book->print_isbn,
                    'edition_number' => $publicationNumbers['edition_number'],
                    'volume_number' => $publicationNumbers['volume_number'],
                    'issue_number' => $book->issue_number,
                    'series_name' => $book->series_name,
                    'series_issn' => $book->series_issn,
                    'publication_language' => $book->publication_language,
                    'cover_image' => $book->cover_image && str_starts_with($book->cover_image, 'book-covers/')
                        ? route('books.cover', $book)
                        : $book->cover_image,
                    'cover_alt_text' => $book->cover_alt_text,
                    'preliminary_pages' => $preliminaryPages,
                    'book_references' => $bookReferences,
                    'book_files' => $bookFiles,
                    ...$publisherMetadata,
                ],
                'nodes' => $nodesTree,
                'first_node_id' => $this->firstLeafOrRootId($nodesTree),
            ];
        });
    }

    /**
     * @return array{book: array<string, mixed>, nodes: list<array<string, mixed>>, progress: array<string, mixed>|null}|null
     */
    public function readerPayload(string $slug, ?User $user = null): ?array
    {
        $publicData = $this->readerPublicData($slug);
        if (! $publicData) {
            return null;
        }

        $progress = $user
            ? BookReadingProgress::query()
                ->where('user_id', $user->id)
                ->where('book_id', $publicData['book']['id'])
                ->first()
            : null;

        return [
            'book' => $publicData['book'],
            'nodes' => $publicData['nodes'],
            'progress' => $progress ? [
                'node_id' => $progress->book_node_id,
                'progress_percent' => $progress->progress_percent,
                'scroll_position' => $progress->scroll_position,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function nodePayload(string $slug, int $nodeId): ?array
    {
        $key = sprintf('frontend.v%d.node.%s.%d', $this->version(), sha1($slug), $nodeId);

        return $this->store()->remember($key, self::CACHE_TTL_SECONDS, function () use ($slug, $nodeId): ?array {
            $book = Book::with(['contributors' => fn ($query) => $query->where('role', 'author')])
                ->where('slug', $slug)
                ->where('publication_status', 'published')
                ->first();

            if (! $book) {
                return null;
            }

            $allNodes = $book->nodes()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $content = $allNodes->firstWhere('id', $nodeId);
            if (! $content) {
                return null;
            }

            $nodesById = $allNodes->keyBy('id');
            $chapter = $content;
            while ($chapter->parent_id !== null && $nodesById->has($chapter->parent_id)) {
                $chapter = $nodesById->get($chapter->parent_id);
            }

            $document = $content->media()
                ->whereIn('mime_type', BookMedia::WORD_DOCUMENT_MIME_TYPES)
                ->latest('id')
                ->first();

            $indexMap = $book->nodeIndexMap($allNodes);
            $authors = $book->book_type === 'edited'
                ? $chapter->authors()->get()
                : $book->contributors->where('role', 'author')->values();

            $authorNames = $authors->pluck('full_name')->all();
            if ($authorNames === []) {
                $fallbackAuthors = $book->book_type === 'edited'
                    ? ($chapter->citation_author ?: $book->author)
                    : $book->author;
                $authorNames = preg_split('/[\r\n;]+/', (string) $fallbackAuthors, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            }

            return [
                'id' => $content->id,
                'slug' => $content->slug,
                'title' => $content->title,
                'depth' => $content->depth,
                'index_number' => $indexMap[$content->id] ?? '',
                'node_type' => $content->node_type,
                'content_html' => app(BookHtmlSanitizer::class)->withHeadingIds((string) $content->content_html),
                'references_html' => $content->references_html,
                'chapter_number' => $chapter->chapter_number,
                'subtitle' => $chapter->subtitle,
                'chapter_slug' => $chapter->slug,
                'page_start' => $chapter->page_start,
                'page_end' => $chapter->page_end,
                'abstract' => $chapter->abstract,
                'keywords' => $chapter->keywords ?? [],
                'authors' => $authors->map(fn (BookContributor $contributor) => $contributor->publicMetadata())->values()->all(),
                'citation_author' => implode("\n", $authorNames),
                'citation_publication_date' => $chapter->citation_publication_date
                    ?: ($book->publication_date?->toDateString() ?: (string) $book->published_year),
                'citation_isbn' => $book->isbn,
                'citation_doi' => $book->book_type === 'edited' ? $chapter->citation_doi : $book->doi,
                'citation_pdf_url' => $chapter->citation_pdf_url
                    ?: ($book->pdf_url ?: route('books.download', ['slug' => $book->slug, 'format' => 'pdf'], false)),
                'chapter_document_url' => $document
                    ? route('books.media', ['slug' => $book->slug, 'media' => $document->id], false)
                    : null,
                'chapter_document_name' => $document?->original_name,
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeBook(Book $book, PublisherSetting $settings, bool $includeMaterials = true): array
    {
        foreach ($book->publishingMetadata($settings) as $key => $value) {
            $book->setAttribute($key, $value);
        }

        $book->setAttribute('book_authors', $book->contributors->where('role', 'author')
            ->map(fn (BookContributor $contributor) => $contributor->publicMetadata())
            ->values());
        $book->setAttribute('volume_editors', $book->contributors->where('role', 'editor')
            ->map(fn (BookContributor $contributor) => $contributor->publicMetadata())
            ->values());
        if ($includeMaterials) {
            $book->setAttribute('preliminary_pages', $book->materials
                ->where('category', 'preliminary_page')
                ->whereNotNull('storage_path')
                ->sortBy('sort_order')
                ->map(fn (BookMaterial $material) => [
                    'id' => $material->id,
                    'page_number' => $material->sort_order,
                    'title' => $material->title,
                    'image_url' => route('books.preliminary-page', [
                        'slug' => $book->slug,
                        'material' => $material->id,
                    ], false),
                ])
                ->values());
            $book->setAttribute('book_files', $book->materials
                ->where('category', '!=', 'preliminary_page')
                ->whereNotNull('storage_path')
                ->map(fn (BookMaterial $material) => [
                    'id' => $material->id,
                    'category' => $material->category,
                    'title' => $material->title,
                    'original_name' => $material->original_name,
                    'download_url' => route('books.materials.download', [
                        'slug' => $book->slug,
                        'material' => $material->id,
                    ], false),
                ])
                ->values());
        } else {
            $book->setAttribute('preliminary_pages', []);
            $book->setAttribute('book_files', []);
        }

        if ($book->cover_image && str_starts_with($book->cover_image, 'book-covers/')) {
            $book->setAttribute('cover_image', route('books.cover', $book));
            $book->setAttribute('cover_webp_url', route('books.cover', ['book' => $book, 'format' => 'webp'], false));
        }

        $book->setAttribute('category_slug', Str::slug((string) $book->category));
        $authorProfiles = $book->contributors
            ->map(fn (BookContributor $c) => [
                'name' => $c->full_name,
                'slug' => Str::slug((string) $c->full_name),
                'orcid_id' => $c->orcid_id,
                'email' => $c->email,
            ])
            ->filter(fn (array $item) => $item['slug'] !== '')
            ->values()
            ->all();
        if ($authorProfiles === []) {
            $authorProfiles = collect(preg_split('/[\r\n;]+/', (string) $book->author, -1, PREG_SPLIT_NO_EMPTY) ?: [])
                ->map(fn (string $name) => ['name' => trim($name), 'slug' => Str::slug(trim($name)), 'orcid_id' => null, 'email' => null])
                ->filter(fn (array $item) => $item['name'] !== '' && $item['slug'] !== '')
                ->values()
                ->all();
        }
        $book->setAttribute('author_profiles', $authorProfiles);
        $book->unsetRelation('contributors');

        return $book->toArray();
    }

    /**
     * @param Collection<int, Collection<int, BookNode>> $byParent
     * @param array<int, string> $indexMap
     * @param Collection<int, int> $chapterReferenceIds
     * @return array<string, mixed>
     */
    private function nodeTree(BookNode $node, Collection $byParent, array $indexMap, Collection $chapterReferenceIds): array
    {
        $children = $byParent->get($node->id, collect())->values();

        return [
            'id' => $node->id,
            'slug' => $node->slug,
            'title' => $node->title,
            'subtitle' => $node->subtitle,
            'chapter_number' => $node->chapter_number,
            'index_number' => $indexMap[$node->id] ?? '',
            'node_type' => $node->node_type,
            'depth' => $node->depth,
            'page_start' => $node->page_start,
            'page_end' => $node->page_end,
            'abstract' => $node->abstract,
            'keywords' => $node->keywords ?? [],
            'has_references' => $node->depth === 1 && $chapterReferenceIds->has($node->id),
            'children' => $children->map(fn (BookNode $child): array => $this->nodeTree($child, $byParent, $indexMap, $chapterReferenceIds))->values()->all(),
        ];
    }

    /**
     * @param list<array<string, mixed>> $nodesTree
     */
    private function firstLeafOrRootId(array $nodesTree): ?int
    {
        return isset($nodesTree[0]['id']) ? (int) $nodesTree[0]['id'] : null;
    }

    /**
     * @return array{edition_number: int|null, volume_number: int|null}
     */
    private function publicationNumbers(Book $book): array
    {
        $seriesName = trim((string) $book->series_name);
        $isMultiVolumeWork = $book->volume_number !== null
            && $seriesName !== ''
            && Book::query()
                ->where('series_name', $seriesName)
                ->whereNotNull('volume_number')
                ->where('volume_number', '<>', $book->volume_number)
                ->where('id', '<>', $book->id)
                ->exists();

        return [
            'edition_number' => $book->edition_number ?? ($isMultiVolumeWork ? null : 1),
            'volume_number' => $isMultiVolumeWork ? $book->volume_number : null,
        ];
    }

    /**
     * @return list<string>
     */
    private function catalogColumns(): array
    {
        return [
            'id',
            'title',
            'slug',
            'subtitle',
            'subtitle_color',
            'book_type',
            'author',
            'published_year',
            'publication_date',
            'edition_number',
            'volume_number',
            'issue_number',
            'series_name',
            'series_issn',
            'category',
            'content_type',
            'description',
            'about_book',
            'cover_color',
            'is_featured',
            'isbn',
            'ebook_isbn',
            'print_isbn',
            'doi',
            'cover_image',
            'cover_alt_text',
            'publication_language',
            'pdf_url',
            'publisher_name',
            'imprint_name',
            'publisher_website',
            'ebook_portal',
            'country',
            'doi_prefix',
            'license',
            'table_of_contents',
            'seo_title',
            'meta_description',
            'focus_keyword',
            'canonical_url',
            'og_image',
            'meta_robots',
            'updated_at',
            'published_at',
        ];
    }

}

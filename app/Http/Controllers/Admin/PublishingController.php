<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookContributor;
use App\Models\BookMedia;
use App\Models\BookMaterial;
use App\Models\BookNode;
use App\Models\BookNodeRevision;
use App\Models\CategorySeo;
use App\Models\PublisherSetting;
use App\Models\User;
use App\Services\BookHtmlSanitizer;
use App\Services\FrontendPayloadService;
use App\Services\PreliminaryPdfRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublishingController extends Controller
{
    public function index(Request $request): View
    {
        $books = Book::query()->withCount('nodes');
        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $books->where(function ($query) use ($search): void {
                $query->where('title', 'like', '%'.$search.'%')
                    ->orWhere('author', 'like', '%'.$search.'%')
                    ->orWhere('isbn', 'like', '%'.$search.'%');
            });
        }

        $totalBooks = Book::query()->count();
        $totalSections = BookNode::query()->count();
        $publishedCount = Book::query()->where('publication_status', 'published')->count();
        $reviewCount = Book::query()->where('publication_status', 'review')->count();
        $draftCount = Book::query()->where('publication_status', 'draft')->count();
        $archivedCount = Book::query()->where('publication_status', 'archived')->count();

        $activityMonths = [];
        $maxActivityTotal = 1;
        for ($offset = 5; $offset >= 0; $offset--) {
            $monthStart = now()->startOfMonth()->subMonths($offset);
            $monthEnd = $monthStart->copy()->endOfMonth();
            $chaptersAdded = BookNode::query()
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->count();
            $booksPublished = Book::query()
                ->where('publication_status', 'published')
                ->whereBetween(\Illuminate\Support\Facades\DB::raw('COALESCE(published_at, updated_at)'), [$monthStart, $monthEnd])
                ->count();
            $total = $chaptersAdded + $booksPublished;
            $maxActivityTotal = max($maxActivityTotal, $total);
            $activityMonths[] = [
                'label' => $monthStart->format('M'),
                'chapters' => $chaptersAdded,
                'published' => $booksPublished,
                'total' => $total,
            ];
        }

        return view('admin.index', [
            'books' => $books->latest()->orderByDesc('id')->paginate(5)->withQueryString(),
            'stats' => [
                'total_books' => $totalBooks,
                'total_sections' => $totalSections,
                'published' => $publishedCount,
                'review' => $reviewCount,
                'draft' => $draftCount,
                'archived' => $archivedCount,
                'max_activity' => $maxActivityTotal,
                'activity' => $activityMonths,
            ],
        ]);
    }

    public function seoCategories(FrontendPayloadService $payloads): View
    {
        return view('admin.seo.categories', [
            'categories' => $payloads->categoriesSummary(),
        ]);
    }

    public function readers(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $readersQuery = User::query()
            ->where('is_admin', false)
            ->withCount(['bookmarks', 'readingProgress']);

        if ($search !== '') {
            $readersQuery->where(function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        $totalReaders = User::query()->where('is_admin', false)->count();
        $googleReaders = User::query()->where('is_admin', false)->whereNotNull('google_id')->count();

        return view('admin.readers.index', [
            'readers' => $readersQuery->latest('updated_at')->orderByDesc('id')->paginate(15)->withQueryString(),
            'totalReaders' => $totalReaders,
            'googleReaders' => $googleReaders,
        ]);
    }

    public function updateSeoCategory(Request $request): RedirectResponse
    {
        $name = trim((string) $request->input('name', ''));
        $existing = $name !== '' ? CategorySeo::query()->where('name', $name)->first() : null;

        $rawSlug = trim((string) $request->input('slug', ''));
        if ($rawSlug === '' && $name !== '') {
            $request->merge(['slug' => Str::slug($name)]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'alpha_dash', 'max:140', Rule::unique('category_seos', 'slug')->ignore($existing?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'focus_keyword' => ['nullable', 'string', 'max:120'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
            'og_image' => ['nullable', 'string', 'max:500'],
            'meta_robots' => ['nullable', 'string', 'max:60'],
        ]);

        CategorySeo::updateOrCreate(
            ['name' => $validated['name']],
            collect($validated)->except('name')->all(),
        );

        return redirect()
            ->route('admin.seo.categories.index')
            ->with('status', 'Saved SEO settings for “'.$validated['name'].'”.');
    }

    public function chaptersIndex(Request $request): View
    {
        $selectedBook = $request->filled('book_id')
            ? Book::query()->withCount('nodes')->findOrFail($request->integer('book_id'))
            : null;

        return view('admin.chapters.index', [
            'books' => Book::query()->withCount('nodes')->latest()->orderByDesc('id')->paginate(5)->withQueryString(),
            'selectedBook' => $selectedBook,
        ]);
    }

    public function create(): View
    {
        return view('admin.create', [
            'books' => Book::query()
                ->withCount('nodes')
                ->latest('updated_at')
                ->paginate(20)
                ->withQueryString(),
            'subjects' => Book::query()
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->distinct()
                ->orderBy('category')
                ->pluck('category'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->prepareBookContributorInput($request);
        $validated = $request->validate($this->bookMetadataRules(), $this->bookValidationMessages());
        $this->assertSingleCorrespondingAuthor($validated['book_contributors']);

        $publisherSettings = PublisherSetting::current();
        $requestedCode = trim((string) ($validated['slug'] ?? ''));
        $slug = $requestedCode !== '' ? $requestedCode : Book::nextBookCode();
        $authors = collect($validated['book_contributors'])
            ->sortBy('contributor_order')
            ->pluck('full_name')
            ->map(fn (string $name): string => trim($name))
            ->all();
        $publicationDate = $validated['publication_date'] ?? null;
        $book = Book::create([
            ...collect($validated)->except(['cover_image', 'content_type', 'book_contributors', 'author'])->all(),
            'slug' => $slug,
            'author' => implode("\n", $authors),
            'content_type' => 'Book',
            'book_type' => $validated['book_type'],
            'published_year' => $publicationDate
                ? (int) \Illuminate\Support\Carbon::parse($publicationDate)->year
                : (int) ($validated['published_year'] ?? now()->year),
            'publication_status' => $validated['publication_status'] ?? 'review',
            'isbn' => ($validated['ebook_isbn'] ?? null) ?: (($validated['print_isbn'] ?? null) ?: ($validated['isbn'] ?? null)),
            'publisher_name' => $publisherSettings->publisher_name,
            'imprint_name' => $publisherSettings->imprint_name,
            'publisher_website' => $publisherSettings->publisher_website,
            'ebook_portal' => $publisherSettings->ebook_portal,
            'country' => $publisherSettings->country,
            'doi_prefix' => $publisherSettings->doi_prefix,
            'license' => $publisherSettings->default_license,
            'description' => '',
            'cover_color' => 'navy',
            'is_featured' => false,
        ]);

        $this->saveContributors($book, null, $validated['book_type'] === 'edited' ? 'editor' : 'author', $validated['book_contributors']);
        $coverPath = $request->file('cover_image')?->store('book-covers/'.$book->id, 'publishing_private');
        if ($coverPath) {
            $book->update([
                'cover_image' => $coverPath,
                'cover_alt_text' => $validated['cover_alt_text'],
            ]);
        }

        return redirect()
            ->route('admin.books.workflow', $book)
            ->with('status', 'Book details saved. Continue with the setup steps below.');
    }

    public function workflow(Book $book): View
    {
        $chapterCount = $book->nodes()->whereNull('parent_id')->count();
        $sectionCount = $book->nodes()->count();
        $preliminaryPageCount = $book->materials()
            ->where('category', 'preliminary_page')
            ->count();
        $bookFileCount = $book->materials()
            ->where('category', '!=', 'preliminary_page')
            ->whereNotNull('storage_path')
            ->count();

        return view('admin.workflow', compact('book', 'chapterCount', 'sectionCount', 'preliminaryPageCount', 'bookFileCount'));
    }

    public function editDetails(Book $book): View
    {
        $subjects = Book::query()
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('admin.details.edit', compact('book', 'subjects'));
    }

    public function editMaterials(Book $book): View
    {
        $book->load('materials');
        $preliminaryPages = $book->materials
            ->where('category', 'preliminary_page')
            ->whereNotNull('storage_path')
            ->sortBy('sort_order')
            ->values();
        $bookReferences = $book->materials
            ->first(fn ($material) => $material->category === 'book_references' && $material->storage_path === null)
            ?->content_text;
        $preliminaryHistory = $book->nodeRevisions()
            ->with('user')
            ->where('node_type', 'preliminary_pdf')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('admin.materials.edit', compact('book', 'preliminaryPages', 'bookReferences', 'preliminaryHistory'));
    }

    public function edit(Request $request, Book $book): View
    {
        $relations = ['media'];
        $childrenPath = 'children';
        for ($depth = 0; $depth < 9; $depth++) {
            $relations[$childrenPath] = static function ($query): void {
                $query->reorder()->orderByDesc('sort_order')->orderByDesc('id');
            };
            $relations[] = $childrenPath.'.media';
            $childrenPath .= '.children';
        }
        $chapterOptions = $book->nodes()
            ->whereNull('parent_id')
            ->reorder()
            ->orderByDesc('sort_order')
            ->orderByDesc('id')
            ->get(['id', 'title', 'sort_order']);
        $requestedChapterId = filter_var($request->query('chapter'), FILTER_VALIDATE_INT);
        $selectedChapter = $requestedChapterId === false
            ? null
            : $chapterOptions->firstWhere('id', $requestedChapterId);
        $selectedChapterId = $selectedChapter ? $selectedChapter->id : null;
        $nodesQuery = $book->nodes()
            ->with($relations)
            ->whereNull('parent_id')
            ->reorder()
            ->orderByDesc('sort_order')
            ->orderByDesc('id');
        if ($selectedChapter) {
            $nodesQuery->whereKey($selectedChapter->id);
        }
        $nodes = $nodesQuery->get();
        $nodeIndexMap = $book->nodeIndexMap();
        $doiPrefix = $book->doi_prefix ?: PublisherSetting::current()->doi_prefix;
        $historyCount = $book->nodeRevisions()->count();
        $sectionCount = $book->nodes()->count();

        return view('admin.edit', compact(
            'book',
            'nodes',
            'nodeIndexMap',
            'doiPrefix',
            'historyCount',
            'sectionCount',
            'chapterOptions',
            'selectedChapterId',
        ));
    }

    public function createNode(Request $request, Book $book): View
    {
        $parentId = $request->query('parent_id');
        $parentNode = is_numeric($parentId)
            ? $book->nodes()->find((int) $parentId)
            : null;
        $rootQuery = $book->nodes()->whereNull('parent_id')->orderBy('sort_order');
        $nodes = $parentNode
            ? $rootQuery->get(['id', 'book_id', 'sort_order'])
            : $rootQuery->with($this->nestedChildrenRelation())->get();
        $nodeIndexMap = $book->nodeIndexMap();
        $doiPrefix = $book->doi_prefix ?: PublisherSetting::current()->doi_prefix;
        $historyCount = $book->nodeRevisions()->count();
        $sectionCount = $book->nodes()->count();
        $parentTrail = [];
        $scopedParentChain = collect();
        if ($parentNode) {
            $cursor = $parentNode;
            $trailItems = [];
            while ($cursor) {
                $cursor->loadCount('children');
                $scopedParentChain->push($cursor);
                $idx = $nodeIndexMap[$cursor->id] ?? '';
                $prefix = $cursor->depth === 1 ? 'Chapter '.$idx.': ' : ($idx !== '' ? $idx.'. ' : '');
                $trailItems[] = $prefix.$cursor->title;
                $cursor = $cursor->parent_id ? $book->nodes()->find($cursor->parent_id) : null;
            }
            $parentTrail = array_reverse($trailItems);
        }

        return view('admin.nodes.create', compact('book', 'nodes', 'nodeIndexMap', 'doiPrefix', 'historyCount', 'sectionCount', 'parentNode', 'parentTrail', 'scopedParentChain'));
    }

    public function history(Request $request, Book $book): View
    {
        $roots = $book->nodes()
            ->with($this->nestedChildrenRelation())
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->get();

        $flatNodes = [];
        $flatten = function ($items) use (&$flatten, &$flatNodes): void {
            foreach ($items as $item) {
                $flatNodes[] = $item;
                if ($item->children->isNotEmpty()) {
                    $flatten($item->children);
                }
            }
        };
        $flatten($roots);

        $perPage = 10;
        $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage('pages_page');
        $pagesCollection = collect($flatNodes);
        $pages = new \Illuminate\Pagination\LengthAwarePaginator(
            $pagesCollection->forPage($currentPage, $perPage)->values(),
            $pagesCollection->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'pageName' => 'pages_page'],
        );
        $pages->appends($request->except('pages_page'));
        $nodeIndexMap = $book->nodeIndexMap();

        $revisions = $book->nodeRevisions()
            ->with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.history', compact('book', 'pages', 'nodeIndexMap', 'revisions'));
    }

    public function update(Request $request, Book $book, PreliminaryPdfRenderer $pdfRenderer): RedirectResponse
    {
        $this->prepareBookContributorInput($request, $book);
        $validated = $request->validate($this->bookMetadataRules($book), $this->bookValidationMessages($book));
        $this->assertSingleCorrespondingAuthor($validated['book_contributors']);

        $previousCover = $book->cover_image;
        $previousSlug = $book->slug;
        $changes = collect($validated)->except(['cover_image', 'preliminary_pdf', 'content_type', 'book_contributors', 'author'])->all();
        if (empty($validated['slug'])) {
            $changes['slug'] = $book->slug ?: Book::nextBookCode();
        }
        $changes['isbn'] = ($validated['ebook_isbn'] ?? null) ?: (($validated['print_isbn'] ?? null) ?: $book->isbn);
        $changes['author'] = implode("\n", collect($validated['book_contributors'])
            ->sortBy('contributor_order')
            ->pluck('full_name')
            ->map(fn (string $name): string => trim($name))
            ->all());
        if (! empty($validated['publication_date'])) {
            $changes['published_year'] = (int) \Illuminate\Support\Carbon::parse($validated['publication_date'])->year;
        }
        if ($request->hasFile('cover_image')) {
            $changes['cover_image'] = $request->file('cover_image')->store('book-covers/'.$book->id, 'publishing_private');
        }

        $this->moveToReview($book);
        $book->update($changes);
        if ($previousSlug !== $book->slug) {
            $oldPrefix = '/api/books/'.$previousSlug.'/media/';
            $newPrefix = '/api/books/'.$book->slug.'/media/';
            foreach ($book->nodes()->get() as $bookNode) {
                $dirty = [];
                foreach (['content_html', 'references_html', 'abstract', 'citation_pdf_url'] as $col) {
                    $val = $bookNode->{$col};
                    if (is_string($val) && str_contains($val, $oldPrefix)) {
                        $dirty[$col] = str_replace($oldPrefix, $newPrefix, $val);
                    }
                }
                if ($dirty !== []) {
                    $bookNode->updateQuietly($dirty);
                }
            }
            $book->syncOutlineSlugsAndChapterNumbers();
        }
        $this->saveContributors($book, null, $validated['book_type'] === 'edited' ? 'editor' : 'author', $validated['book_contributors']);

        if ($request->hasFile('preliminary_pdf')) {
            $this->storePreliminaryPdfWithHistory($book, $request->file('preliminary_pdf'), $pdfRenderer);
        }

        if ($request->hasFile('cover_image') && $previousCover && str_starts_with($previousCover, 'book-covers/')) {
            if (! Storage::disk('publishing_private')->delete($previousCover)) {
                Log::warning('A replaced book cover could not be removed.', ['path' => $previousCover, 'book_id' => $book->id]);
            }
        }

        return redirect()
            ->route('admin.books.details.edit', $book)
            ->with('status', 'Book details saved.');
    }

    /**
     * @return array<string, array<int, string|\Illuminate\Validation\Rules\Unique>>
     */
    private function bookMetadataRules(?Book $book = null): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'subtitle_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'slug' => ['nullable', 'string', 'regex:/^[a-z0-9][a-z0-9._-]*$/i', Rule::unique('books', 'slug')->ignore($book?->id)],
            'book_type' => ['required', Rule::in(array_keys(config('rasa_publishing.book_types')))],
            'publication_status' => ['nullable', Rule::in(['draft', 'review', 'archived'])],
            'publication_date' => ['nullable', 'date'],
            'published_year' => ['nullable', 'required_without:publication_date', 'integer', 'min:1000', 'max:9999'],
            'category' => ['required', 'string', 'max:120'],
            'about_book' => ['nullable', 'string', 'max:2000'],
            'edition_number' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'volume_number' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'issue_number' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'series_name' => ['nullable', 'string', 'max:255'],
            'series_issn' => ['nullable', 'string', 'max:16', 'regex:/^\d{4}-\d{3}[\dX]$/i'],
            'ebook_isbn' => ['nullable', 'string', 'max:32'],
            'print_isbn' => ['nullable', 'string', 'max:32'],
            'isbn' => ['nullable', 'string', 'max:32'],
            'doi' => ['nullable', 'regex:'.$this->doiPattern($book), 'max:255', Rule::unique('books', 'doi')->ignore($book?->id)],
            'publication_language' => ['nullable', 'string', 'max:12'],
            'author' => ['nullable', 'string', 'max:255'],
            'book_contributors' => ['required', 'array', 'min:1', 'max:20'],
            ...$this->contributorRules('book_contributors'),
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'cover_alt_text' => ['required_with:cover_image', 'nullable', 'string', 'max:255'],
            'preliminary_pdf' => ['nullable', 'file', 'mimes:pdf'],
            'content_type' => ['sometimes', Rule::in(['Book'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function bookValidationMessages(?Book $book = null): array
    {
        $prefix = $book?->doi_prefix ?: PublisherSetting::current()->doi_prefix;

        return [
            'doi.regex' => 'Book DOI must start with '.$prefix.'/ (example: '.$prefix.'/book-title).',
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function contributorRules(string $field): array
    {
        return [
            $field.'.*.full_name' => ['required', 'string', 'max:255'],
            $field.'.*.first_name' => ['nullable', 'string', 'max:255'],
            $field.'.*.last_name' => ['nullable', 'string', 'max:255'],
            $field.'.*.contributor_order' => ['required', 'integer', 'min:1', 'max:65535'],
            $field.'.*.orcid_id' => ['nullable', 'string', 'max:255', 'regex:/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/i'],
            $field.'.*.institution' => ['nullable', 'string', 'max:255'],
            $field.'.*.department' => ['nullable', 'string', 'max:255'],
            $field.'.*.city' => ['nullable', 'string', 'max:255'],
            $field.'.*.state' => ['nullable', 'string', 'max:255'],
            $field.'.*.country' => ['nullable', 'string', 'max:100'],
            $field.'.*.email' => ['nullable', 'email', 'max:255'],
            $field.'.*.biography' => ['nullable', 'string', 'max:5000'],
            $field.'.*.corresponding_author' => ['nullable', 'boolean'],
        ];
    }

    private function prepareChapterContributorInput(Request $request): void
    {
        $rows = $this->nonEmptyContributorRows($request->input('chapter_authors', []));
        if ($rows === [] && filled($request->input('citation_author'))) {
            foreach (preg_split('/[\r\n;]+/', (string) $request->input('citation_author'), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $index => $name) {
                $rows[] = ['full_name' => trim($name), 'contributor_order' => $index + 1];
            }
        }

        foreach ($rows as $index => &$row) {
            $row['full_name'] = trim((string) ($row['full_name'] ?? ''));
            $row['orcid_id'] = $this->normalizeOrcidId($row['orcid_id'] ?? null);
            if ($row['full_name'] === '') {
                $row['full_name'] = trim(implode(' ', array_filter([
                    $row['first_name'] ?? null,
                    $row['last_name'] ?? null,
                ])));
            }
            $row['contributor_order'] = $row['contributor_order'] ?? ($index + 1);
        }
        unset($row);

        $request->merge([
            'chapter_authors' => $rows,
            'keywords' => $this->normalizeKeywords($request->input('keywords')),
        ]);
    }

    private function normalizeKeywords(mixed $keywords): array
    {
        $values = is_array($keywords)
            ? $keywords
            : (is_string($keywords) ? preg_split('/[,;\r\n]+/', $keywords, -1, PREG_SPLIT_NO_EMPTY) : []);
        $normalized = [];

        foreach ($values as $keyword) {
            if (! is_string($keyword)) {
                $normalized[] = $keyword;
                continue;
            }

            $keyword = trim($keyword);
            if ($keyword !== '' && ! in_array($keyword, $normalized, true)) {
                $normalized[] = $keyword;
            }
        }

        return array_values($normalized);
    }

    private function prepareBookContributorInput(Request $request, ?Book $book = null): void
    {
        $bookType = (string) $request->input('book_type', $book?->book_type ?? 'authored');
        $sourceField = $bookType === 'edited' ? 'volume_editors' : 'book_contributors';
        $rawRows = $request->input($sourceField, []);
        $rows = $this->nonEmptyContributorRows($rawRows);

        if ($rows === [] && filled($request->input('author'))) {
            foreach (preg_split('/[\r\n;]+/', (string) $request->input('author'), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $index => $name) {
                $rows[] = ['full_name' => trim($name), 'contributor_order' => $index + 1];
            }
        }

        foreach ($rows as $index => &$row) {
            $row['full_name'] = trim((string) ($row['full_name'] ?? ''));
            $row['orcid_id'] = $this->normalizeOrcidId($row['orcid_id'] ?? null);
            if ($row['full_name'] === '') {
                $row['full_name'] = trim(implode(' ', array_filter([
                    $row['first_name'] ?? null,
                    $row['last_name'] ?? null,
                ])));
            }
            $row['contributor_order'] = $row['contributor_order'] ?? ($index + 1);
        }
        unset($row);

        $request->merge([
            'book_type' => $bookType,
            'book_contributors' => $rows,
        ]);
    }

    private function normalizeOrcidId(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = trim($value);
        if (preg_match('~^https://orcid\.org/(\d{4}-\d{4}-\d{4}-\d{3}[\dX])/?$~i', $value, $matches)) {
            return strtoupper($matches[1]);
        }

        return preg_match('/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/i', $value)
            ? strtoupper($value)
            : $value;
    }

    private function nonEmptyContributorRows(mixed $rawRows): array
    {
        if (! is_array($rawRows)) {
            return [];
        }

        return array_values(array_filter($rawRows, function ($row): bool {
            if (! is_array($row)) {
                return true;
            }

            foreach (['full_name', 'first_name', 'last_name', 'orcid_id', 'institution', 'department', 'city', 'state', 'country', 'email', 'biography'] as $field) {
                if (trim((string) ($row[$field] ?? '')) !== '') {
                    return true;
                }
            }

            return false;
        }));
    }

    private function assertSingleCorrespondingAuthor(array $contributors): void
    {
        $count = collect($contributors)->where('corresponding_author', true)->count();
        if ($count > 1) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'book_contributors' => 'Select no more than one corresponding author for this contributor group.',
            ]);
        }
    }

    private function saveContributors(Book $book, ?BookNode $node, string $role, array $contributors): void
    {
        $query = BookContributor::query()
            ->where('book_id', $book->id);
        $node ? $query->where('book_node_id', $node->id) : $query->whereNull('book_node_id');
        $query->delete();

        foreach ($contributors as $contributor) {
            BookContributor::create([
                ...$contributor,
                'book_id' => $book->id,
                'book_node_id' => $node?->id,
                'role' => $role,
                'corresponding_author' => (bool) ($contributor['corresponding_author'] ?? false),
            ]);
        }
    }

    private function assertValidPageRange(mixed $pageStart, mixed $pageEnd): void
    {
        if ($pageStart !== null && $pageEnd !== null && (int) $pageStart > (int) $pageEnd) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'page_end' => 'The ending page must be greater than or equal to the starting page.',
            ]);
        }
    }

    private function ensurePublishable(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['publish' => $message]);
        }
    }

    private function assertBookReadyToPublish(Book $book): void
    {
        if ($book->book_type === 'authored') {
            $this->ensurePublishable($book->authors()->exists(), 'An authored book needs at least one book author.');
            $this->ensurePublishable(filled($book->doi), 'An authored book needs its single Book DOI before publication.');
            $this->ensurePublishable(preg_match($this->doiPattern($book), (string) $book->doi) === 1, 'The Book DOI must use this publisher’s configured DOI prefix.');
            $this->ensurePublishable(
                ! Book::query()->where('doi', $book->doi)->whereKeyNot($book->id)->exists(),
                'This Book DOI is already assigned to another book.',
            );

            return;
        }

        $this->ensurePublishable($book->editors()->exists(), 'An edited book needs at least one volume editor.');
        foreach ($book->nodes()->whereNull('parent_id')->get() as $chapter) {
            $this->ensurePublishable($chapter->authors()->exists(), 'Every edited-book chapter needs at least one chapter author.');
            $this->ensurePublishable(filled($chapter->citation_doi), 'Every edited-book chapter needs its own DOI.');
            $this->ensurePublishable(preg_match($this->doiPattern($book), (string) $chapter->citation_doi) === 1, 'Every edited-book chapter DOI must use this publisher’s configured DOI prefix.');
            $this->ensurePublishable(
                ! BookNode::query()->where('citation_doi', $chapter->citation_doi)->whereKeyNot($chapter->id)->exists(),
                'A chapter DOI is already assigned to another chapter.',
            );
        }
    }

    public function publish(Book $book): RedirectResponse
    {
        if ($book->publication_status === 'published') {
            return back()->with('status', 'The book is already publicly available.');
        }

        $this->ensurePublishable($book->nodes()->exists(), 'A book needs at least one chapter before it can be published.');
        $this->ensurePublishable($book->publication_status === 'review', 'Submit the book for review before publishing.');
        $this->assertBookReadyToPublish($book);

        $book->update([
            'publication_status' => 'published',
            'published_at' => $book->published_at ?? now(),
        ]);

        return back()->with('status', 'The book is now publicly available.');
    }

    public function submitForReview(Book $book): RedirectResponse
    {
        abort_unless(in_array($book->publication_status, ['draft', 'archived'], true), 422, 'Only draft or archived books can be submitted for review.');
        $book->update(['publication_status' => 'review']);

        return back()->with('status', 'The book is now in review / proofing.');
    }

    public function archive(Book $book): RedirectResponse
    {
        abort_if($book->publication_status === 'archived', 422, 'This book is already archived.');
        $book->update(['publication_status' => 'archived', 'published_at' => null]);

        return back()->with('status', 'The book has been archived.');
    }

    public function unpublish(Book $book): RedirectResponse
    {
        abort_unless($book->publication_status === 'published', 422, 'This book is not currently published.');
        $book->update(['publication_status' => 'review', 'published_at' => null]);

        return back()->with('status', 'The book has been removed from the public reader.');
    }

    public function addNode(Request $request, Book $book): RedirectResponse
    {
        $this->prepareChapterContributorInput($request);
        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'chapter_number' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'content_html' => ['nullable', 'string', 'max:200000'],
            'references_html' => ['nullable', 'string', 'max:100000'],
            'abstract' => ['nullable', 'string', 'max:100000'],
            'keywords' => ['nullable', 'array', 'max:100'],
            'keywords.*' => ['required', 'string', 'max:100'],
            'page_start' => ['nullable', 'integer', 'min:1'],
            'page_end' => ['nullable', 'integer', 'min:1'],
            'citation_author' => ['nullable', 'string', 'max:5000'],
            'citation_publication_date' => ['nullable', 'regex:/^\d{4}(?:-\d{2}(?:-\d{2})?)?$/'],
            'citation_doi' => $book->book_type === 'edited'
                ? ['nullable', 'regex:'.$this->doiPattern($book), 'max:255', Rule::unique('book_nodes', 'citation_doi')]
                : ['prohibited'],
            'citation_pdf_url' => ['nullable', 'regex:#^(?:https?://|/downloads/|/api/books/[a-z0-9._-]+/media/)\S+$#i', 'max:2048'],
            'chapter_document' => ['nullable', 'file', 'mimes:doc,docx', 'max:25600'],
            'chapter_pdf' => ['nullable', 'file', 'mimes:pdf'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'chapter_authors' => ['nullable', 'array', 'max:20'],
            ...$this->contributorRules('chapter_authors'),
        ]);
        $chapterDocument = $request->file('chapter_document');
        $chapterPdf = $request->file('chapter_pdf');

        $parent = null;
        if (! empty($validated['parent_id'])) {
            $parent = $book->nodes()->findOrFail($validated['parent_id']);
        }
        $depth = ($parent?->depth ?? 0) + 1;
        $this->assertValidPageRange($validated['page_start'] ?? null, $validated['page_end'] ?? null);
        $title = $validated['title'];
        $contentHtml = app(BookHtmlSanitizer::class)->sanitize($validated['content_html'] ?? '');
        $referencesHtml = $depth === 1
            ? app(BookHtmlSanitizer::class)->sanitize($validated['references_html'] ?? '')
            : null;
        $sortOrder = $validated['sort_order'] ?? (($parent?->children()->max('sort_order') ?? $book->nodes()->whereNull('parent_id')->max('sort_order') ?? 0) + 1);
        $chapterAuthors = $book->book_type === 'edited' && $depth === 1 ? ($validated['chapter_authors'] ?? []) : [];
        if ($book->book_type === 'edited' && $depth === 1) {
            $this->assertSingleCorrespondingAuthor($chapterAuthors);
        }
        $this->moveToReview($book);
        $nodeAttributes = [
            'parent_id' => $parent?->id,
            'node_type' => $depth === 1 ? 'chapter' : ($depth === 2 ? 'section' : 'subsection'),
            'title' => $title,
            'slug' => 'tmp-node-'.Str::random(12),
            'sort_order' => $sortOrder,
            'depth' => $depth,
            'content_html' => $contentHtml,
            'references_html' => $referencesHtml,
            'chapter_number' => $depth === 1 ? ($validated['chapter_number'] ?? $sortOrder) : null,
            'subtitle' => $validated['subtitle'] ?? null,
            'page_start' => $validated['page_start'] ?? null,
            'page_end' => $validated['page_end'] ?? null,
            'abstract' => $depth === 1 ? $this->sanitizeOptionalRichHtml($validated['abstract'] ?? null) : null,
            'keywords' => $depth === 1 ? ($validated['keywords'] ?? []) : null,
            'citation_author' => $chapterAuthors !== []
                ? implode("\n", collect($chapterAuthors)->sortBy('contributor_order')->pluck('full_name')->all())
                : null,
            'citation_publication_date' => $validated['citation_publication_date'] ?? null,
            'citation_doi' => $book->book_type === 'edited' && $depth === 1 ? ($validated['citation_doi'] ?? null) : null,
            'citation_pdf_url' => $validated['citation_pdf_url'] ?? null,
        ];
        $node = DB::transaction(function () use ($book, $nodeAttributes): BookNode {
            $node = $book->nodes()->create($nodeAttributes);
            $book->syncOutlineSlugsAndChapterNumbers();
            $node->refresh();
            $this->recordNodeRevision($node, 'created', null, $this->nodeRevisionSnapshot($node));

            return $node;
        });
        $this->syncEditorImages($book, $node, [$contentHtml, $referencesHtml]);
        if ($book->book_type === 'edited' && $depth === 1) {
            $this->saveContributors($book, $node, 'author', $chapterAuthors);
        }
        if ($chapterDocument) {
            $this->storeNodeDocument($node, $chapterDocument);
        }
        if ($chapterPdf) {
            $node->update(['citation_pdf_url' => $this->storeNodePdf($node, $chapterPdf)]);
        }

        return redirect()
            ->route('admin.books.edit', $book)
            ->with('status', 'Added “'.$node->title.'”.');
    }

    public function editNode(BookNode $node): View
    {
        $node->load(['book', 'parent', 'media', 'contributors']);
        $book = $node->book;
        $doiPrefix = $book->doi_prefix ?: PublisherSetting::current()->doi_prefix;
        $pdfMedia = $node->media->firstWhere('mime_type', 'application/pdf');

        return view('admin.nodes.edit', compact('book', 'node', 'doiPrefix', 'pdfMedia'));
    }

    public function updateNode(Request $request, BookNode $node): RedirectResponse
    {
        $node->loadMissing('book');
        $this->prepareChapterContributorInput($request);
        $isEditedChapter = $node->book->book_type === 'edited' && $node->depth === 1;
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'chapter_number' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'content_html' => ['nullable', 'string', 'max:200000'],
            'references_html' => ['nullable', 'string', 'max:100000'],
            'abstract' => ['nullable', 'string', 'max:100000'],
            'keywords' => ['nullable', 'array', 'max:100'],
            'keywords.*' => ['required', 'string', 'max:100'],
            'page_start' => ['nullable', 'integer', 'min:1'],
            'page_end' => ['nullable', 'integer', 'min:1'],
            'citation_author' => ['nullable', 'string', 'max:5000'],
            'citation_publication_date' => ['nullable', 'regex:/^\d{4}(?:-\d{2}(?:-\d{2})?)?$/'],
            'citation_doi' => $isEditedChapter
                ? ['nullable', 'regex:'.$this->doiPattern($node->book), 'max:255', Rule::unique('book_nodes', 'citation_doi')->ignore($node->id)]
                : ['prohibited'],
            'citation_pdf_url' => ['nullable', 'regex:#^(?:https?://|/downloads/|/api/books/[a-z0-9._-]+/media/)\S+$#i', 'max:2048'],
            'chapter_document' => ['nullable', 'file', 'mimes:doc,docx', 'max:25600'],
            'chapter_pdf' => ['nullable', 'file', 'mimes:pdf'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'chapter_authors' => $isEditedChapter ? ['required', 'array', 'min:1', 'max:20'] : ['nullable', 'array', 'max:20'],
            ...$this->contributorRules('chapter_authors'),
        ]);
        $chapterDocument = $request->file('chapter_document');
        $chapterPdf = $request->file('chapter_pdf');

        $chapterAuthors = $isEditedChapter ? $validated['chapter_authors'] : [];
        if ($isEditedChapter) {
            $this->assertSingleCorrespondingAuthor($chapterAuthors);
        }
        $this->assertValidPageRange($validated['page_start'] ?? null, $validated['page_end'] ?? null);
        $contentHtml = app(BookHtmlSanitizer::class)->sanitize($validated['content_html'] ?? '');
        $referencesHtml = $node->depth === 1
            ? app(BookHtmlSanitizer::class)->sanitize($validated['references_html'] ?? '')
            : null;
        $this->moveToReview($node->book);
        $pdfUrl = $request->exists('citation_pdf_url')
            ? ($validated['citation_pdf_url'] ?? null)
            : $node->citation_pdf_url;
        $beforeSnapshot = $this->nodeRevisionSnapshot($node);
        $nodeAttributes = [
            'title' => $validated['title'],
            'slug' => $node->slug,
            'content_html' => $contentHtml,
            'references_html' => $referencesHtml,
            'sort_order' => $validated['sort_order'],
            'chapter_number' => $node->depth === 1 ? ($validated['chapter_number'] ?? $node->chapter_number) : null,
            'subtitle' => $validated['subtitle'] ?? null,
            'page_start' => $validated['page_start'] ?? null,
            'page_end' => $validated['page_end'] ?? null,
            'abstract' => $node->depth === 1 ? $this->sanitizeOptionalRichHtml($validated['abstract'] ?? null) : null,
            'keywords' => $node->depth === 1 ? ($validated['keywords'] ?? []) : null,
            'citation_author' => $isEditedChapter
                ? implode("\n", collect($chapterAuthors)->sortBy('contributor_order')->pluck('full_name')->all())
                : null,
            'citation_publication_date' => $validated['citation_publication_date'] ?? null,
            'citation_doi' => $isEditedChapter ? ($validated['citation_doi'] ?? null) : null,
            'citation_pdf_url' => $pdfUrl,
        ];
        DB::transaction(function () use ($node, $nodeAttributes, $beforeSnapshot): void {
            $node->update($nodeAttributes);
            $node->book->syncOutlineSlugsAndChapterNumbers();
            $node->refresh();
            $afterSnapshot = $this->nodeRevisionSnapshot($node);
            if ($beforeSnapshot !== $afterSnapshot) {
                $this->recordNodeRevision($node, 'updated', $beforeSnapshot, $afterSnapshot);
            }
        });
        $this->syncEditorImages($node->book, $node, [$contentHtml, $referencesHtml]);
        if ($isEditedChapter) {
            $this->saveContributors($node->book, $node, 'author', $chapterAuthors);
        }
        if ($chapterPdf) {
            $pdfUrl = $this->storeNodePdf($node, $chapterPdf);
            $node->update(['citation_pdf_url' => $pdfUrl]);
        }
        $this->removeReplacedNodePdfs($node, $pdfUrl);
        if ($chapterDocument) {
            $this->storeNodeDocument($node, $chapterDocument);
        }

        return redirect()
            ->route('admin.nodes.edit', $node)
            ->with('status', 'Saved “'.$node->title.'”.');
    }

    public function deleteNode(BookNode $node): RedirectResponse
    {
        $book = $node->book;
        $this->moveToReview($book);
        $ids = $this->descendantIds($node);
        $media = BookMedia::whereIn('book_node_id', $ids)->get();
        $nodes = BookNode::query()->whereIn('id', $ids)->orderBy('depth')->get();
        DB::transaction(function () use ($node, $nodes, $media): void {
            foreach ($nodes as $deletedNode) {
                $this->recordNodeRevision(
                    $deletedNode,
                    'deleted',
                    $this->nodeRevisionSnapshot($deletedNode),
                    null,
                );
            }
            foreach ($media as $item) {
                $item->delete();
            }
            $node->delete();
        });
        $book->syncOutlineSlugsAndChapterNumbers();
        foreach ($media as $item) {
            if (! Storage::disk('publishing_private')->delete($item->storage_path)) {
                Log::warning('A deleted chapter media file could not be removed.', [
                    'path' => $item->storage_path,
                    'node_id' => $item->book_node_id,
                ]);
            }
        }

        return redirect()->route('admin.books.edit', $book)->with('status', 'The section and its nested sections were removed.');
    }

    public function updateMaterials(Request $request, Book $book, PreliminaryPdfRenderer $pdfRenderer): RedirectResponse
    {
        $validated = $request->validate([
            'preliminary_pdf' => ['nullable', 'file', 'mimes:pdf'],
            'remove_preliminary_pdf' => ['nullable', 'boolean'],
            'book_references_html' => ['nullable', 'string', 'max:100000'],
            'book_files' => ['nullable', 'array'],
            'book_files.*' => ['nullable', 'array'],
            'book_files.*.*' => ['file'],
            'remove_materials' => ['nullable', 'array', 'max:100'],
            'remove_materials.*' => ['integer'],
        ]);
        $bookFiles = $request->file('book_files', []);
        $validFileCategories = config('rasa_publishing.book_file_categories');

        foreach (array_keys($bookFiles) as $category) {
            if (! array_key_exists($category, $validFileCategories)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'book_files' => 'An unsupported book-file category was submitted.',
                ]);
            }
        }

        if ($book->publication_status === 'published') {
            if ($request->boolean('remove_preliminary_pdf') && ! $request->hasFile('preliminary_pdf')) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'preliminary_pdf' => 'Unpublish this book before deleting its Preliminary PDF.',
                ]);
            }
            if (! empty($validated['remove_materials'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'book_files' => 'Unpublish this book before deleting uploaded book files.',
                ]);
            }
        }

        $this->moveToReview($book);
        $book->materials()
            ->whereNull('storage_path')
            ->where('category', '!=', 'book_references')
            ->delete();

        $beforePrelim = $this->preliminarySnapshot($book);
        if ($request->boolean('remove_preliminary_pdf') && ! $request->hasFile('preliminary_pdf')) {
            $pdfRenderer->deleteExistingPages($book);
            if ($beforePrelim !== null) {
                $this->recordPreliminaryPdfRevision(
                    $book,
                    'deleted',
                    (string) ($beforePrelim['source_name'] ?? $book->title.' Preliminary PDF'),
                    $beforePrelim,
                    null,
                );
            }
        }
        if ($request->hasFile('preliminary_pdf')) {
            $this->storePreliminaryPdfWithHistory($book, $request->file('preliminary_pdf'), $pdfRenderer);
        }

        $bookReferencesHtml = app(BookHtmlSanitizer::class)->sanitize($validated['book_references_html'] ?? '');
        $bookReferences = $book->materials()
            ->where('category', 'book_references')
            ->whereNull('storage_path')
            ->first();
        if (trim(strip_tags($bookReferencesHtml)) === '') {
            $bookReferences?->delete();
        } else {
            $bookReferences ??= new BookMaterial(['category' => 'book_references']);
            $bookReferences->title = 'Book-level References';
            $bookReferences->content_text = $bookReferencesHtml;
            $book->materials()->save($bookReferences);
        }

        foreach ($bookFiles as $category => $files) {
            if (! is_array($files)) {
                continue;
            }
            foreach ($files as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $extension = strtolower($file->getClientOriginalExtension());
                $mime = (string) $file->getMimeType();
                $allowedExtensions = $category === 'complete_epub'
                    ? ['epub']
                    : ($category === 'complete_pdf' ? ['pdf'] : ['pdf', 'doc', 'docx', 'txt', 'rtf']);
                $allowedMimeTypes = [
                    'pdf' => ['application/pdf'],
                    'doc' => ['application/msword'],
                    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
                    'txt' => ['text/plain'],
                    'rtf' => ['text/rtf', 'application/rtf'],
                    'epub' => ['application/epub+zip', 'application/zip'],
                ];
                if (! in_array($extension, $allowedExtensions, true) || ! in_array($mime, $allowedMimeTypes[$extension] ?? [], true)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'book_files.'.$category => 'Choose a supported file type for '.$validFileCategories[$category].'.',
                    ]);
                }

                $path = $file->store('books/'.$book->id.'/materials/'.$category, 'publishing_private');
                $book->materials()->create([
                    'category' => $category,
                    'title' => $validFileCategories[$category],
                    'storage_path' => $path,
                    'mime_type' => $mime,
                    'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
                    'size_bytes' => (int) $file->getSize(),
                    'sort_order' => 1,
                ]);
            }
        }

        foreach ($validated['remove_materials'] ?? [] as $materialId) {
            $material = $book->materials()->findOrFail($materialId);
            if ($material->storage_path && ! Storage::disk('publishing_private')->delete($material->storage_path)) {
                throw new \RuntimeException('A stored book file could not be removed.');
            }
            $material->delete();
        }

        return redirect()
            ->route('admin.books.materials.edit', $book)
            ->with('status', 'Preliminary pages and book files saved.');
    }

    public function uploadEditorImage(Request $request, Book $book): JsonResponse
    {
        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:10240'],
        ]);
        $image = $validated['image'];
        $path = $image->store('books/'.$book->id.'/figures', 'publishing_private');
        $media = $book->media()->create([
            'storage_path' => $path,
            'mime_type' => $image->getMimeType(),
            'original_name' => Str::limit($image->getClientOriginalName(), 255, ''),
            'size_bytes' => (int) $image->getSize(),
        ]);

        return response()->json([
            'location' => route('books.media', ['slug' => $book->slug, 'media' => $media->id]),
        ]);
    }

    public function preview(Book $book): View
    {
        abort_unless($book->nodes()->exists(), 404);
        $nodes = $book->nodes()->with($this->nestedChildrenRelation())->whereNull('parent_id')->orderBy('sort_order')->get();
        $nodeIndexMap = $book->nodeIndexMap();

        return view('admin.preview', compact('book', 'nodes', 'nodeIndexMap'));
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'book';
        $slug = $base;
        $suffix = 2;
        while (Book::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function doiPattern(?Book $book = null): string
    {
        $prefix = $book?->doi_prefix ?: PublisherSetting::current()->doi_prefix;

        return '/^'.preg_quote($prefix, '/').'\/\S+$/i';
    }

    private function uniqueNodeSlug(Book $book, string $title, ?string $requestedSlug = null, ?int $ignoreId = null): string
    {
        $base = Str::slug($requestedSlug ?: $title) ?: 'section';
        $slug = $base;
        $suffix = 2;
        while ($book->nodes()->where('slug', $slug)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function moveToReview(Book $book): void
    {
        if ($book->publication_status === 'published' || $book->publication_status === 'failed') {
            $book->update([
                'publication_status' => 'review',
                'published_at' => null,
            ]);
        }
    }

    private function storeNodeDocument(BookNode $node, UploadedFile $file): BookMedia
    {
        $media = $node->media()->whereIn('mime_type', BookMedia::WORD_DOCUMENT_MIME_TYPES)->first();
        $path = $file->store('books/'.$node->book_id.'/documents', 'publishing_private');
        $oldPath = $media?->storage_path;
        $attributes = [
            'storage_path' => $path,
            'mime_type' => $file->getMimeType(),
            'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
            'size_bytes' => (int) $file->getSize(),
        ];

        if ($media) {
            $media->update($attributes);
        } else {
            $media = BookMedia::create([
                'book_id' => $node->book_id,
                'book_node_id' => $node->id,
                ...$attributes,
            ]);
        }

        if ($oldPath && ! Storage::disk('publishing_private')->delete($oldPath)) {
            Log::warning('A replaced chapter document could not be removed.', ['path' => $oldPath, 'node_id' => $node->id]);
        }

        return $media;
    }

    /**
     * @param list<string|null> $htmlParts
     */
    private function syncEditorImages(Book $book, BookNode $node, array $htmlParts): void
    {
        foreach ($htmlParts as $html) {
            if (! $html || ! str_contains(strtolower($html), '<img')) {
                continue;
            }

            $document = new \DOMDocument('1.0', 'UTF-8');
            $previous = libxml_use_internal_errors(true);
            try {
                if (! $document->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT)) {
                    throw new \RuntimeException('Chapter images could not be linked to the media library.');
                }
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }

            foreach ((new \DOMXPath($document))->query('//img') ?: [] as $image) {
                if (! $image instanceof \DOMElement) {
                    continue;
                }

                $path = parse_url($image->getAttribute('src'), PHP_URL_PATH);
                if (! is_string($path) || ! preg_match('#^/api/books/([^/]+)/media/(\d+)$#', $path, $matches)) {
                    continue;
                }

                if ($matches[1] !== $book->slug) {
                    throw ValidationException::withMessages([
                        'content_html' => 'Figures must use images uploaded to this book’s media library.',
                    ]);
                }

                $media = $book->media()->whereKey((int) $matches[2])->first();
                if (! $media || ! str_starts_with($media->mime_type, 'image/')) {
                    throw ValidationException::withMessages([
                        'content_html' => 'A figure image is not available in this book’s media library.',
                    ]);
                }

                $media->update([
                    'book_node_id' => $node->id,
                    'alt_text' => trim($image->getAttribute('alt')),
                ]);
            }
        }
    }

    private function storeNodePdf(BookNode $node, UploadedFile $file): string
    {
        $media = $node->media()->where('mime_type', 'application/pdf')->first();
        $path = $file->store('books/'.$node->book_id.'/chapter-pdfs', 'publishing_private');
        $oldPath = $media?->storage_path;
        $attributes = [
            'storage_path' => $path,
            'mime_type' => 'application/pdf',
            'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
            'size_bytes' => (int) $file->getSize(),
        ];

        if ($media) {
            $media->update($attributes);
        } else {
            $media = BookMedia::create([
                'book_id' => $node->book_id,
                'book_node_id' => $node->id,
                ...$attributes,
            ]);
        }

        if ($oldPath && ! Storage::disk('publishing_private')->delete($oldPath)) {
            Log::warning('A replaced chapter PDF could not be removed.', ['path' => $oldPath, 'node_id' => $node->id]);
        }

        return route('books.media', ['slug' => $node->book->slug, 'media' => $media->id], false);
    }

    private function removeReplacedNodePdfs(BookNode $node, ?string $pdfUrl): void
    {
        foreach ($node->media()->where('mime_type', 'application/pdf')->get() as $media) {
            $mediaUrl = route('books.media', ['slug' => $node->book->slug, 'media' => $media->id], false);
            if ($pdfUrl === $mediaUrl) {
                continue;
            }

            if (! Storage::disk('publishing_private')->delete($media->storage_path)) {
                Log::warning('A removed chapter PDF could not be deleted.', ['path' => $media->storage_path, 'node_id' => $node->id]);
            }
            $media->delete();
        }
    }

    private function nestedChildrenRelation(): string
    {
        return implode('.', array_fill(0, 9, 'children'));
    }

    /**
     * @return array<string, mixed>
     */
    private function nodeRevisionSnapshot(BookNode $node): array
    {
        return $node->only([
            'parent_id',
            'node_type',
            'title',
            'slug',
            'sort_order',
            'depth',
            'content_html',
            'references_html',
            'chapter_number',
            'subtitle',
            'page_start',
            'page_end',
            'abstract',
            'keywords',
            'citation_author',
            'citation_publication_date',
            'citation_doi',
            'citation_pdf_url',
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function storePreliminaryPdfWithHistory(Book $book, UploadedFile $sourceFile, PreliminaryPdfRenderer $pdfRenderer): void
    {
        $beforePrelim = $this->preliminarySnapshot($book);
        $sourceName = Str::limit((string) $sourceFile->getClientOriginalName(), 255, '');
        $pdfRenderer->renderAndStore($book, $sourceFile);
        $afterPrelim = $this->preliminarySnapshot($book, $sourceName);
        $this->recordPreliminaryPdfRevision(
            $book,
            $beforePrelim !== null ? 'updated' : 'created',
            $sourceName,
            $beforePrelim,
            $afterPrelim,
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private function preliminarySnapshot(Book $book, ?string $sourceName = null): ?array
    {
        $pages = $book->materials()
            ->where('category', 'preliminary_page')
            ->whereNotNull('storage_path')
            ->orderBy('sort_order')
            ->get();

        if ($pages->isEmpty()) {
            return null;
        }

        $resolvedSource = $sourceName;
        if ($resolvedSource === null || trim($resolvedSource) === '') {
            $firstOriginal = (string) ($pages->first()->original_name ?? '');
            $stripped = preg_replace('/-page-\d+\.png$/i', '.pdf', $firstOriginal);
            $resolvedSource = $stripped !== '' ? $stripped : $book->title.' Preliminary PDF';
        }

        return [
            'book_id' => $book->id,
            'book_title' => $book->title,
            'source_name' => $resolvedSource,
            'page_count' => $pages->count(),
            'total_size_bytes' => (int) $pages->sum('size_bytes'),
            'pages' => $pages->map(fn (BookMaterial $page): array => [
                'page_number' => $page->sort_order,
                'title' => $page->title,
                'original_name' => $page->original_name,
                'size_bytes' => (int) $page->size_bytes,
            ])->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function recordPreliminaryPdfRevision(
        Book $book,
        string $action,
        string $title,
        ?array $before,
        ?array $after,
    ): void {
        BookNodeRevision::create([
            'book_id' => $book->id,
            'node_id' => null,
            'node_title' => Str::limit($title, 255, ''),
            'node_type' => 'preliminary_pdf',
            'action' => $action,
            'before_snapshot' => $before,
            'after_snapshot' => $after,
            'changed_by' => auth()->id(),
        ]);
    }

    private function recordNodeRevision(BookNode $node, string $action, ?array $before, ?array $after): void
    {
        $snapshot = $after ?? $before ?? [];
        BookNodeRevision::create([
            'book_id' => $node->book_id,
            'node_id' => $node->id,
            'node_title' => (string) ($snapshot['title'] ?? $node->title),
            'node_type' => (string) ($snapshot['node_type'] ?? $node->node_type),
            'action' => $action,
            'before_snapshot' => $before,
            'after_snapshot' => $after,
            'changed_by' => auth()->id(),
        ]);
    }

    /**
     * @return list<int>
     */
    private function descendantIds(BookNode $node): array
    {
        $ids = [$node->id];
        foreach ($node->children as $child) {
            $ids = [...$ids, ...$this->descendantIds($child)];
        }

        return $ids;
    }

    private function sanitizeOptionalRichHtml(?string $html): ?string
    {
        $trimmed = trim((string) $html);
        if ($trimmed === '') {
            return null;
        }

        $sanitized = trim(app(BookHtmlSanitizer::class)->sanitize($trimmed));
        $plainText = trim(str_replace("\xc2\xa0", ' ', html_entity_decode(strip_tags($sanitized), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if ($plainText === '' && ! preg_match('/<(?:img|math|table|hr)\b/i', $sanitized)) {
            return null;
        }

        return $sanitized;
    }
}

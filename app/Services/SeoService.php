<?php

namespace App\Services;

use App\Models\Book;
use App\Models\PublisherSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SeoService
{
    public function baseUrl(?Request $request = null): string
    {
        if (app()->environment('production') || config('seo.enforce_https_www')) {
            return rtrim((string) config('seo.canonical_url', 'https://www.ebooks.rasaedu.org'), '/');
        }

        $request ??= request();
        if ($request && $request->getHost() !== '') {
            return rtrim($request->getSchemeAndHttpHost(), '/');
        }

        return rtrim((string) config('app.url', 'http://127.0.0.1:8000'), '/');
    }

    public function absoluteUrl(string $path, array $query = [], ?Request $request = null): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $cleanPath = '/'.ltrim($path, '/');
        if ($cleanPath !== '/') {
            $cleanPath = rtrim($cleanPath, '/');
        }

        $url = $this->baseUrl($request).$cleanPath;
        $filteredQuery = array_filter($query, static fn ($value) => $value !== null && $value !== '' && $value !== 1);
        if ($filteredQuery !== []) {
            $url .= '?'.http_build_query($filteredQuery);
        }

        return $url;
    }

    public function isNoindexEnvironment(?Request $request = null): bool
    {
        if (app()->environment(['staging', 'development'])) {
            return true;
        }

        $request ??= request();
        $host = $request?->getHost() ?? '';

        return $host !== '' && preg_match('/^(?:staging|dev|test)\./i', $host) === 1;
    }

    public function build(string $page, array $context = [], ?Request $request = null): array
    {
        $request ??= request();
        /** @var PublisherSetting|null $settings */
        $settings = $context['settings'] ?? null;
        $siteName = trim((string) ($settings?->seo_site_name ?: config('seo.site_name', 'RASA Ebooks')));
        $defaultDesc = trim((string) ($settings?->seo_default_description ?: config('seo.default_description')));
        $defaultImage = $this->resolveImageUrl((string) ($settings?->seo_default_og_image ?: config('seo.default_og_image', '/downloads/og-default.jpg')), $request);

        $indexable = ! $this->isNoindexEnvironment($request);
        $defaultRobots = $indexable
            ? 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1'
            : 'noindex, nofollow';

        $meta = [
            'page' => $page,
            'site_name' => $siteName,
            'title' => "{$siteName} — Open-Access Academic Publishing & Scholarly Library",
            'description' => $defaultDesc,
            'canonical' => $this->absoluteUrl('/', [], $request),
            'robots' => $defaultRobots,
            'og_type' => 'website',
            'og_title' => "{$siteName} — Open-Access Academic Publishing",
            'og_description' => $defaultDesc,
            'og_image' => $defaultImage,
            'og_image_alt' => "{$siteName} Open-Access Academic Publishing",
            'twitter_card' => 'summary_large_image',
            'prev_url' => null,
            'next_url' => null,
            'book_meta' => [],
            'schema_graph' => [],
            'google_verification' => trim((string) ($settings?->google_site_verification ?: config('seo.google_site_verification', ''))),
            'bing_verification' => trim((string) ($settings?->bing_site_verification ?: config('seo.bing_site_verification', ''))),
            'ga4_measurement_id' => trim((string) ($settings?->ga4_measurement_id ?: config('seo.ga4_measurement_id', ''))),
        ];

        $orgId = $this->baseUrl($request).'/#organization';
        $websiteId = $this->baseUrl($request).'/#website';

        $organizationNode = [
            '@type' => 'Organization',
            '@id' => $orgId,
            'name' => $settings?->publisher_name ?: 'Refined-Research & Analytical Support Associates Private Limited',
            'alternateName' => $settings?->imprint_name ?: $siteName,
            'url' => $this->baseUrl($request).'/',
            'logo' => [
                '@type' => 'ImageObject',
                'url' => $this->absoluteUrl('/downloads/logo.png', [], $request),
            ],
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'contactType' => 'editorial and reader support',
                'email' => config('services.rasa_proposals.support_email', 'support@rasaedu.org'),
            ],
        ];

        $websiteNode = [
            '@type' => 'WebSite',
            '@id' => $websiteId,
            'url' => $this->baseUrl($request).'/',
            'name' => $siteName,
            'publisher' => ['@id' => $orgId],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $this->baseUrl($request).'/books?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];

        switch ($page) {
            case 'home':
                $latest = $context['latestBooks'] ?? [];
                $meta['title'] = "{$siteName} | Open-Access Academic Books";
                $meta['description'] = "{$siteName} publishes peer-reviewed open-access academic ebooks, books, monographs, and edited volumes. Read, download, and cite scholarly books free online.";
                $meta['og_title'] = $meta['title'];
                $meta['og_description'] = $meta['description'];
                $meta['schema_graph'] = [
                    $organizationNode,
                    $websiteNode,
                    [
                        '@type' => 'WebPage',
                        '@id' => $meta['canonical'].'#webpage',
                        'url' => $meta['canonical'],
                        'name' => $meta['title'],
                        'description' => $meta['description'],
                        'isPartOf' => ['@id' => $websiteId],
                    ],
                ];
                if ($latest !== []) {
                    $meta['schema_graph'][] = $this->itemListSchema('Latest Open-Access Releases', $latest, $request);
                }
                break;

            case 'about':
                $meta['title'] = "About {$siteName} | Open-Access Academic Publishing";
                $meta['description'] = 'Learn about RASA Ebooks, our 100% open-access academic publishing mission, peer-review standards, and Crossref DOI assignment.';
                $meta['canonical'] = $this->absoluteUrl('/about', [], $request);
                $meta['og_title'] = $meta['title'];
                $meta['og_description'] = $meta['description'];
                $meta['schema_graph'] = [
                    $organizationNode,
                    $this->webPageSchema($meta['canonical'], $meta['title'], $meta['description'], $websiteId),
                    $this->breadcrumbSchema([
                        ['name' => 'Home', 'url' => $this->absoluteUrl('/', [], $request)],
                        ['name' => 'About Us', 'url' => $meta['canonical']],
                    ]),
                ];
                break;

            case 'catalog':
                $filters = $context['filters'] ?? [];
                $pagination = $context['pagination'] ?? ['current_page' => 1, 'last_page' => 1];
                $currentPage = (int) ($pagination['current_page'] ?? 1);
                $lastPage = (int) ($pagination['last_page'] ?? 1);
                $hasQuery = trim((string) ($filters['q'] ?? '')) !== '';
                $hasCategory = trim((string) ($filters['category'] ?? '')) !== '';
                $hasYear = trim((string) ($filters['year'] ?? '')) !== '';
                $type = trim((string) ($filters['type'] ?? 'Book'));
                $hasCustomType = $type !== '' && $type !== 'Book';
                $isFilteredOrSearch = $hasQuery || $hasCategory || $hasYear || $hasCustomType;

                if ($hasCategory && ! $hasQuery && ! $hasYear && ! $hasCustomType) {
                    $meta['canonical'] = $this->absoluteUrl('/categories/'.Str::slug((string) $filters['category']), [], $request);
                } else {
                    $meta['canonical'] = $this->absoluteUrl('/books', $isFilteredOrSearch ? [] : ['page' => $currentPage], $request);
                }

                if ($isFilteredOrSearch) {
                    $meta['robots'] = 'noindex, follow';
                    $meta['title'] = $hasQuery
                        ? "Search Results for \"".trim((string) $filters['q'])."\" | {$siteName}"
                        : "Filtered Books Catalog | {$siteName}";
                    $meta['description'] = 'Browse filtered open-access academic ebooks and publications in the RASA Ebooks collection.';
                } else {
                    $pageSuffix = $currentPage > 1 ? " — Page {$currentPage}" : '';
                    $meta['title'] = "Browse Open-Access Academic Books{$pageSuffix} | {$siteName}";
                    $meta['description'] = 'Explore peer-reviewed open-access ebooks, monographs, and edited volumes across disciplines in the RASA Ebooks library.';
                    if ($currentPage > 1) {
                        $meta['prev_url'] = $this->absoluteUrl('/books', ['page' => $currentPage - 1], $request);
                    }
                    if ($currentPage < $lastPage) {
                        $meta['next_url'] = $this->absoluteUrl('/books', ['page' => $currentPage + 1], $request);
                    }
                }
                $meta['og_title'] = $meta['title'];
                $meta['og_description'] = $meta['description'];
                $books = $context['books'] ?? [];
                $meta['schema_graph'] = [
                    [
                        '@type' => 'CollectionPage',
                        '@id' => $meta['canonical'].'#webpage',
                        'url' => $meta['canonical'],
                        'name' => $meta['title'],
                        'description' => $meta['description'],
                        'isPartOf' => ['@id' => $websiteId],
                    ],
                    $this->breadcrumbSchema([
                        ['name' => 'Home', 'url' => $this->absoluteUrl('/', [], $request)],
                        ['name' => 'Browse Ebooks', 'url' => $this->absoluteUrl('/books', [], $request)],
                    ]),
                ];
                if (! $isFilteredOrSearch && $books !== []) {
                    $meta['schema_graph'][] = $this->itemListSchema('RASA Open-Access Ebooks', $books, $request);
                }
                break;

            case 'categories':
                $meta['title'] = "Book Subjects & Academic Categories | {$siteName}";
                $meta['description'] = 'Browse peer-reviewed open-access academic Ebooks by subject category including Art & Architecture, History, Literature, Science, and Social Sciences.';
                $meta['canonical'] = $this->absoluteUrl('/categories', [], $request);
                $meta['og_title'] = $meta['title'];
                $meta['og_description'] = $meta['description'];
                $categories = $context['categories'] ?? [];
                $meta['schema_graph'] = [
                    [
                        '@type' => 'CollectionPage',
                        '@id' => $meta['canonical'].'#webpage',
                        'url' => $meta['canonical'],
                        'name' => $meta['title'],
                        'description' => $meta['description'],
                        'isPartOf' => ['@id' => $websiteId],
                    ],
                    $this->breadcrumbSchema([
                        ['name' => 'Home', 'url' => $this->absoluteUrl('/', [], $request)],
                        ['name' => 'Categories', 'url' => $meta['canonical']],
                    ]),
                ];
                if ($categories !== []) {
                    $meta['schema_graph'][] = [
                        '@type' => 'ItemList',
                        'name' => 'Academic Book Categories',
                        'itemListElement' => collect($categories)->values()->map(fn (array $cat, int $i) => [
                            '@type' => 'ListItem',
                            'position' => $i + 1,
                            'name' => $cat['name'],
                            'url' => $this->absoluteUrl('/categories/'.$cat['slug'], [], $request),
                        ])->all(),
                    ];
                }
                break;

            case 'category':
                $category = $context['category'] ?? [];
                $books = $context['books'] ?? [];
                $pagination = $context['pagination'] ?? ['current_page' => 1, 'last_page' => 1];
                $currentPage = (int) ($pagination['current_page'] ?? 1);
                $lastPage = (int) ($pagination['last_page'] ?? 1);
                $catName = (string) ($category['name'] ?? 'Subject');
                $catSlug = (string) ($category['slug'] ?? Str::slug($catName));
                $pageSuffix = $currentPage > 1 ? " — Page {$currentPage}" : '';

                $customTitle = trim((string) ($category['seo_title'] ?? ''));
                $meta['title'] = $customTitle !== ''
                    ? ($currentPage > 1 ? "{$customTitle} — Page {$currentPage}" : $customTitle)
                    : "{$catName} Open-Access Ebooks{$pageSuffix} | {$siteName}";
                $meta['description'] = $this->truncateText(
                    (string) ($category['meta_description'] ?? '') ?: (string) ($category['description'] ?? ''),
                    160,
                    "Browse peer-reviewed open-access {$catName} books and scholarly monographs on {$siteName}."
                );
                $customCanonical = trim((string) ($category['canonical_url'] ?? ''));
                $meta['canonical'] = $customCanonical !== '' && $currentPage === 1
                    ? $customCanonical
                    : $this->absoluteUrl('/categories/'.$catSlug, ['page' => $currentPage], $request);

                if ($indexable && ! empty($category['meta_robots'])) {
                    $meta['robots'] = (string) $category['meta_robots'];
                }
                if (! empty($category['og_image'])) {
                    $meta['og_image'] = $this->resolveImageUrl((string) $category['og_image'], $request);
                }
                if ($currentPage > 1) {
                    $meta['prev_url'] = $this->absoluteUrl('/categories/'.$catSlug, ['page' => $currentPage - 1], $request);
                }
                if ($currentPage < $lastPage) {
                    $meta['next_url'] = $this->absoluteUrl('/categories/'.$catSlug, ['page' => $currentPage + 1], $request);
                }
                $meta['og_title'] = $meta['title'];
                $meta['og_description'] = $meta['description'];
                $meta['schema_graph'] = [
                    [
                        '@type' => 'CollectionPage',
                        '@id' => $meta['canonical'].'#webpage',
                        'url' => $meta['canonical'],
                        'name' => $meta['title'],
                        'description' => $meta['description'],
                        'isPartOf' => ['@id' => $websiteId],
                    ],
                    $this->breadcrumbSchema([
                        ['name' => 'Home', 'url' => $this->absoluteUrl('/', [], $request)],
                        ['name' => 'Categories', 'url' => $this->absoluteUrl('/categories', [], $request)],
                        ['name' => $catName, 'url' => $this->absoluteUrl('/categories/'.$catSlug, [], $request)],
                    ]),
                ];
                if ($books !== []) {
                    $meta['schema_graph'][] = $this->itemListSchema("{$catName} Ebooks", $books, $request);
                }
                break;

            case 'authors':
                $meta['title'] = "Authors & Volume Editors | {$siteName}";
                $meta['description'] = "Explore researchers, authors, and volume editors publishing open-access scholarly books with {$siteName}.";
                $meta['canonical'] = $this->absoluteUrl('/authors', [], $request);
                $meta['og_title'] = $meta['title'];
                $meta['og_description'] = $meta['description'];
                $authors = $context['authors'] ?? [];
                $meta['schema_graph'] = [
                    [
                        '@type' => 'CollectionPage',
                        '@id' => $meta['canonical'].'#webpage',
                        'url' => $meta['canonical'],
                        'name' => $meta['title'],
                        'description' => $meta['description'],
                        'isPartOf' => ['@id' => $websiteId],
                    ],
                    $this->breadcrumbSchema([
                        ['name' => 'Home', 'url' => $this->absoluteUrl('/', [], $request)],
                        ['name' => 'Authors', 'url' => $meta['canonical']],
                    ]),
                ];
                if ($authors !== []) {
                    $meta['schema_graph'][] = [
                        '@type' => 'ItemList',
                        'name' => 'Published Authors and Editors',
                        'itemListElement' => collect($authors)->take(50)->values()->map(fn (array $a, int $i) => [
                            '@type' => 'ListItem',
                            'position' => $i + 1,
                            'name' => $a['name'],
                            'url' => $this->absoluteUrl('/authors/'.$a['slug'], [], $request),
                        ])->all(),
                    ];
                }
                break;

            case 'author':
                $author = $context['author'] ?? [];
                $authorName = (string) ($author['name'] ?? 'Author');
                $authorSlug = (string) ($author['slug'] ?? Str::slug($authorName));
                $affiliation = trim(implode(', ', array_filter([$author['department'] ?? null, $author['institution'] ?? null])));
                $fallbackDesc = $affiliation !== ''
                    ? "Explore open-access scholarly books and chapters by {$authorName} ({$affiliation}) published on {$siteName}."
                    : "Explore open-access scholarly books and chapters by {$authorName} published on {$siteName}.";

                $meta['title'] = "{$authorName} — Author Profile & Ebooks | {$siteName}";
                $meta['description'] = $this->truncateText((string) ($author['biography'] ?? ''), 160, $fallbackDesc);
                $meta['canonical'] = $this->absoluteUrl('/authors/'.$authorSlug, [], $request);
                $meta['og_type'] = 'profile';
                $meta['og_title'] = $meta['title'];
                $meta['og_description'] = $meta['description'];

                $personSchema = [
                    '@type' => 'Person',
                    '@id' => $meta['canonical'].'#person',
                    'name' => $authorName,
                    'url' => $meta['canonical'],
                ];
                if ($affiliation !== '') {
                    $personSchema['affiliation'] = [
                        '@type' => 'Organization',
                        'name' => $affiliation,
                    ];
                }
                if (! empty($author['biography'])) {
                    $personSchema['description'] = trim((string) $author['biography']);
                }
                if ($orcid = $this->orcidUrl($author['orcid_id'] ?? null)) {
                    $personSchema['sameAs'] = [$orcid];
                }

                $meta['schema_graph'] = [
                    [
                        '@type' => 'ProfilePage',
                        '@id' => $meta['canonical'].'#webpage',
                        'url' => $meta['canonical'],
                        'name' => $meta['title'],
                        'description' => $meta['description'],
                        'mainEntity' => ['@id' => $meta['canonical'].'#person'],
                        'isPartOf' => ['@id' => $websiteId],
                    ],
                    $personSchema,
                    $this->breadcrumbSchema([
                        ['name' => 'Home', 'url' => $this->absoluteUrl('/', [], $request)],
                        ['name' => 'Authors', 'url' => $this->absoluteUrl('/authors', [], $request)],
                        ['name' => $authorName, 'url' => $meta['canonical']],
                    ]),
                ];
                if (! empty($author['books'])) {
                    $meta['schema_graph'][] = $this->itemListSchema("Books by {$authorName}", $author['books'], $request);
                }
                break;

            case 'detail':
                $book = $context['book'] ?? [];
                $bookTitle = (string) ($book['title'] ?? 'Book');
                $bookDisplayTitle = $this->titleWithSubtitle($bookTitle, (string) ($book['subtitle'] ?? ''));
                $bookSlug = (string) ($book['slug'] ?? '');
                $categoryName = (string) ($book['category'] ?? 'Books');
                $categorySlug = (string) ($book['category_slug'] ?? Str::slug($categoryName));
                $customTitle = trim((string) ($book['seo_title'] ?? ''));
                $meta['title'] = $customTitle !== ''
                    ? $this->titleWithSubtitle($customTitle, (string) ($book['subtitle'] ?? ''))
                    : "{$bookDisplayTitle} | {$siteName}";
                $authorsText = $this->authorListText($book);
                $fallbackDesc = trim(
                    "{$bookDisplayTitle}".($authorsText !== '' ? " by {$authorsText}" : '')
                    ." — Open-access {$categoryName} ".strtolower((string) ($book['content_type'] ?? 'book'))
                    .(! empty($book['published_year']) ? " ({$book['published_year']})" : '')
                    ." published by {$siteName}."
                );
                $meta['description'] = $this->truncateText(
                    (string) ($book['meta_description'] ?? '') ?: (string) ($book['description'] ?? ''),
                    160,
                    $fallbackDesc
                );
                $customCanonical = trim((string) ($book['canonical_url'] ?? ''));
                $meta['canonical'] = $customCanonical !== ''
                    ? $customCanonical
                    : $this->absoluteUrl(Book::bookLandingPath($bookSlug), [], $request);
                if ($indexable && ! empty($book['meta_robots'])) {
                    $meta['robots'] = (string) $book['meta_robots'];
                }
                $coverOrOg = trim((string) ($book['og_image'] ?? '')) ?: trim((string) ($book['cover_image'] ?? ''));
                if ($coverOrOg !== '') {
                    $meta['og_image'] = $this->resolveImageUrl($coverOrOg, $request);
                    $meta['og_image_alt'] = trim((string) ($book['cover_alt_text'] ?? '')) ?: "Cover of {$bookTitle}";
                }
                $meta['og_type'] = 'book';
                $meta['og_title'] = $meta['title'];
                $meta['og_description'] = $meta['description'];
                $meta['book_meta'] = array_filter([
                    'isbn' => $book['ebook_isbn'] ?: ($book['isbn'] ?: ($book['print_isbn'] ?? null)),
                    'release_date' => $book['publication_date'] ?: (! empty($book['published_year']) ? (string) $book['published_year'] : null),
                    'author' => $authorsText !== '' ? $authorsText : null,
                ]);
                $meta['schema_graph'] = [
                    $organizationNode,
                    [
                        '@type' => 'WebPage',
                        '@id' => $meta['canonical'].'#webpage',
                        'url' => $meta['canonical'],
                        'name' => $meta['title'],
                        'description' => $meta['description'],
                        'isPartOf' => ['@id' => $websiteId],
                        'mainEntity' => ['@id' => $meta['canonical'].'#book'],
                    ],
                    $this->bookSchema($book, $meta['canonical'], $orgId, $request),
                    $this->breadcrumbSchema([
                        ['name' => 'Home', 'url' => $this->absoluteUrl('/', [], $request)],
                        ['name' => 'Browse Ebooks', 'url' => $this->absoluteUrl('/books', [], $request)],
                        ['name' => $categoryName, 'url' => $this->absoluteUrl('/categories/'.$categorySlug, [], $request)],
                        ['name' => $bookDisplayTitle, 'url' => $meta['canonical']],
                    ]),
                ];
                break;

            case 'reader':
                $book = $context['book'] ?? [];
                $node = $context['node'] ?? null;
                $bookTitle = (string) ($book['title'] ?? 'Book');
                $bookDisplayTitle = $this->titleWithSubtitle($bookTitle, (string) ($book['subtitle'] ?? ''));
                $bookSlug = (string) ($book['slug'] ?? '');
                $bookUrl = $this->absoluteUrl(Book::bookLandingPath($bookSlug), [], $request);
                $coverOrOg = trim((string) ($book['og_image'] ?? '')) ?: trim((string) ($book['cover_image'] ?? ''));
                if ($coverOrOg !== '') {
                    $meta['og_image'] = $this->resolveImageUrl($coverOrOg, $request);
                    $meta['og_image_alt'] = trim((string) ($book['cover_alt_text'] ?? '')) ?: "Cover of {$bookTitle}";
                }

                $isChapterRoute = $request && (
                    $request->is('books/*/chapters/*')
                    || ($request->is('chapter-view.php') && str_contains(urldecode((string) $request->getQueryString()), '.'))
                );
                if (is_array($node) && $isChapterRoute) {
                    $nodeTitle = $this->titleWithSubtitle(
                        (string) ($node['title'] ?? 'Chapter'),
                        (string) ($node['subtitle'] ?? ''),
                    );
                    $nodeSlug = (string) ($node['slug'] ?? '');
                    $meta['title'] = "{$nodeTitle} — {$bookDisplayTitle} | {$siteName}";
                    $meta['description'] = $this->truncateText(
                        (string) ($node['abstract'] ?? '') ?: (string) ($book['description'] ?? ''),
                        160,
                        "Read \"{$nodeTitle}\" from {$bookDisplayTitle} online for free in the {$siteName} open-access reader."
                    );
                    $meta['canonical'] = $this->absoluteUrl(Book::chapterLandingPath($bookSlug, $nodeSlug), [], $request);
                    $meta['og_type'] = 'article';
                    $meta['og_title'] = $meta['title'];
                    $meta['og_description'] = $meta['description'];

                    $chapterSchema = [
                        '@type' => 'Chapter',
                        '@id' => $meta['canonical'].'#chapter',
                        'name' => $nodeTitle,
                        'url' => $meta['canonical'],
                        'isAccessibleForFree' => true,
                        'isPartOf' => [
                            '@type' => 'Book',
                            '@id' => $bookUrl.'#book',
                            'name' => $bookDisplayTitle,
                            'url' => $bookUrl,
                        ],
                    ];
                    if (! empty($node['abstract'])) {
                        $cleanAbstract = trim((string) preg_replace(
                            '/\s+/',
                            ' ',
                            html_entity_decode(strip_tags((string) $node['abstract']), ENT_QUOTES | ENT_HTML5, 'UTF-8')
                        ));
                        if ($cleanAbstract !== '') {
                            $chapterSchema['abstract'] = $cleanAbstract;
                        }
                    }
                    if (! empty($node['page_start'])) {
                        $chapterSchema['pageStart'] = (int) $node['page_start'];
                    }
                    if (! empty($node['page_end'])) {
                        $chapterSchema['pageEnd'] = (int) $node['page_end'];
                    }
                    if (! empty($node['authors'])) {
                        $chapterSchema['author'] = $this->schemaPersons($node['authors'], $request);
                    }

                    $meta['schema_graph'] = [
                        $this->webPageSchema($meta['canonical'], $meta['title'], $meta['description'], $websiteId),
                        $chapterSchema,
                        $this->breadcrumbSchema([
                            ['name' => 'Home', 'url' => $this->absoluteUrl('/', [], $request)],
                            ['name' => 'Browse Ebooks', 'url' => $this->absoluteUrl('/books', [], $request)],
                            ['name' => $bookDisplayTitle, 'url' => $bookUrl],
                            ['name' => $nodeTitle, 'url' => $meta['canonical']],
                        ]),
                    ];
                } else {
                    $meta['title'] = "Read {$bookDisplayTitle} Online | {$siteName}";
                    $meta['description'] = $this->truncateText(
                        (string) ($book['meta_description'] ?? '') ?: (string) ($book['description'] ?? ''),
                        160,
                        "Read {$bookDisplayTitle} online for free in the {$siteName} open-access reader."
                    );
                    $meta['canonical'] = $this->absoluteUrl(Book::readerLandingPath($bookSlug), [], $request);
                    $meta['og_type'] = 'book';
                    $meta['og_title'] = $meta['title'];
                    $meta['og_description'] = $meta['description'];
                    $meta['schema_graph'] = [
                        $this->webPageSchema($meta['canonical'], $meta['title'], $meta['description'], $websiteId),
                        $this->bookSchema($book, $bookUrl, $orgId, $request),
                        $this->breadcrumbSchema([
                            ['name' => 'Home', 'url' => $this->absoluteUrl('/', [], $request)],
                            ['name' => 'Browse Ebooks', 'url' => $this->absoluteUrl('/books', [], $request)],
                            ['name' => $bookDisplayTitle, 'url' => $bookUrl],
                            ['name' => 'Read Online', 'url' => $meta['canonical']],
                        ]),
                    ];
                }
                break;

            case 'proposal':
                $meta['title'] = "Submit a Book Proposal | {$siteName}";
                $meta['description'] = "Submit your monograph, textbook, or edited volume proposal to {$siteName} for peer review, open-access publishing, and Crossref DOI assignment.";
                $meta['canonical'] = $this->absoluteUrl('/submit-proposal', [], $request);
                $meta['og_title'] = $meta['title'];
                $meta['og_description'] = $meta['description'];
                $meta['schema_graph'] = [
                    $this->webPageSchema($meta['canonical'], $meta['title'], $meta['description'], $websiteId),
                    $this->breadcrumbSchema([
                        ['name' => 'Home', 'url' => $this->absoluteUrl('/', [], $request)],
                        ['name' => 'Submit Proposal', 'url' => $meta['canonical']],
                    ]),
                ];
                break;

            case 'faqs':
                $meta['title'] = "Frequently Asked Questions (FAQs) | {$siteName}";
                $meta['description'] = "Answers for readers, libraries, authors, and editors about free open-access Ebooks, Creative Commons reuse, citations, DOIs, and peer review.";
                $meta['canonical'] = $this->absoluteUrl('/faqs', [], $request);
                $meta['og_title'] = $meta['title'];
                $meta['og_description'] = $meta['description'];
                $meta['schema_graph'] = [
                    $this->webPageSchema($meta['canonical'], $meta['title'], $meta['description'], $websiteId),
                    $this->faqSchema(),
                    $this->breadcrumbSchema([
                        ['name' => 'Home', 'url' => $this->absoluteUrl('/', [], $request)],
                        ['name' => 'FAQs', 'url' => $meta['canonical']],
                    ]),
                ];
                break;

            case 'policies':
                $meta['title'] = "Publishing Policies, Terms & Privacy | {$siteName}";
                $meta['description'] = "Read the RASA Ebooks Terms & Conditions, open-access intellectual property guidelines, and Privacy Policy.";
                $meta['canonical'] = $this->absoluteUrl('/policies', [], $request);
                $meta['og_title'] = $meta['title'];
                $meta['og_description'] = $meta['description'];
                $meta['schema_graph'] = [
                    $this->webPageSchema($meta['canonical'], $meta['title'], $meta['description'], $websiteId),
                    $this->breadcrumbSchema([
                        ['name' => 'Home', 'url' => $this->absoluteUrl('/', [], $request)],
                        ['name' => 'Policies', 'url' => $meta['canonical']],
                    ]),
                ];
                break;

            case 'contact':
                $meta['title'] = "Contact {$siteName} | Editorial & Support Office";
                $meta['description'] = "Reach the RASA Ebooks editorial office or general support team for questions about open-access ebooks, proposals, DOIs, and library access.";
                $meta['canonical'] = $this->absoluteUrl('/contact', [], $request);
                $meta['og_title'] = $meta['title'];
                $meta['og_description'] = $meta['description'];
                $meta['schema_graph'] = [
                    $organizationNode,
                    $this->webPageSchema($meta['canonical'], $meta['title'], $meta['description'], $websiteId),
                    $this->breadcrumbSchema([
                        ['name' => 'Home', 'url' => $this->absoluteUrl('/', [], $request)],
                        ['name' => 'Contact Us', 'url' => $meta['canonical']],
                    ]),
                ];
                break;
        }

        return $meta;
    }

    public function resolveImageUrl(string $path, ?Request $request = null): string
    {
        $trimmed = trim($path);
        if ($trimmed === '') {
            return $this->absoluteUrl('/downloads/og-default.jpg', [], $request);
        }

        if (preg_match('#^https?://#i', $trimmed)) {
            $parsed = parse_url($trimmed);
            $currentPath = ($parsed['path'] ?? '/').(isset($parsed['query']) ? '?'.$parsed['query'] : '');
            $configuredHosts = array_filter([
                '127.0.0.1',
                'localhost',
                'ebooks.rasaedu.org',
                'www.ebooks.rasaedu.org',
                parse_url((string) config('seo.canonical_url'), PHP_URL_HOST) ?: null,
                parse_url((string) config('app.url'), PHP_URL_HOST) ?: null,
            ]);
            if (isset($parsed['host']) && in_array(strtolower((string) $parsed['host']), array_map('strtolower', $configuredHosts), true)) {
                return $this->baseUrl($request).'/'.ltrim($currentPath, '/');
            }

            return $trimmed;
        }

        return $this->baseUrl($request).'/'.ltrim($trimmed, '/');
    }

    private function truncateText(string $text, int $limit, string $fallback): string
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', strip_tags($text)));
        if ($clean === '') {
            $clean = trim((string) preg_replace('/\s+/', ' ', strip_tags($fallback)));
        }

        return Str::limit($clean, $limit, '...');
    }

    private function titleWithSubtitle(string $title, string $subtitle): string
    {
        $title = trim($title);
        $subtitle = trim($subtitle);

        return $subtitle !== '' && ! Str::contains($title, $subtitle, true)
            ? $title.': '.$subtitle
            : $title;
    }

    private function authorListText(array $book): string
    {
        $people = ($book['book_type'] ?? 'authored') === 'edited'
            ? ($book['volume_editors'] ?? [])
            : ($book['book_authors'] ?? []);
        $names = collect($people)->pluck('full_name')->filter()->all();
        if ($names === [] && ! empty($book['author'])) {
            $names = array_values(array_filter(array_map(
                'trim',
                preg_split('/[\r\n;]+/', (string) $book['author'], -1, PREG_SPLIT_NO_EMPTY) ?: [],
            )));
        }

        return implode(', ', $names);
    }

    private function orcidUrl(?string $orcid): ?string
    {
        $raw = trim((string) $orcid);
        if ($raw === '') {
            return null;
        }
        $normalized = preg_replace('/^(?:https?:\/\/orcid\.org\/|orcid:\s*)/i', '', $raw);

        return preg_match('/^[0-9X-]+$/i', (string) $normalized) ? 'https://orcid.org/'.$normalized : null;
    }

    private function webPageSchema(string $url, string $name, string $description, string $websiteId): array
    {
        return [
            '@type' => 'WebPage',
            '@id' => $url.'#webpage',
            'url' => $url,
            'name' => $name,
            'description' => $description,
            'isPartOf' => ['@id' => $websiteId],
        ];
    }

    private function breadcrumbSchema(array $items): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)->values()->map(fn (array $item, int $idx) => [
                '@type' => 'ListItem',
                'position' => $idx + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ])->all(),
        ];
    }

    private function itemListSchema(string $name, array $books, ?Request $request = null): array
    {
        return [
            '@type' => 'ItemList',
            'name' => $name,
            'itemListElement' => collect($books)->values()->map(fn (array $book, int $idx) => [
                '@type' => 'ListItem',
                'position' => $idx + 1,
                'name' => $book['title'],
                'url' => $this->absoluteUrl(Book::bookLandingPath((string) ($book['slug'] ?? '')), [], $request),
            ])->all(),
        ];
    }

    private function bookSchema(array $book, string $bookUrl, string $orgId, ?Request $request = null): array
    {
        $schema = [
            '@type' => 'Book',
            '@id' => $bookUrl.'#book',
            'name' => $this->titleWithSubtitle(
                (string) $book['title'],
                (string) ($book['subtitle'] ?? ''),
            ),
            'url' => $bookUrl,
            'bookFormat' => 'https://schema.org/EBook',
            'isAccessibleForFree' => true,
            'publisher' => [
                '@type' => 'Organization',
                '@id' => $orgId,
                'name' => $book['publisher_name'] ?? 'Refined-Research & Analytical Support Associates Private Limited',
            ],
        ];

        if (! empty($book['subtitle'])) {
            $schema['alternativeHeadline'] = $book['subtitle'];
        }
        if (! empty($book['description'])) {
            $schema['description'] = trim(strip_tags((string) $book['description']));
        }
        if (! empty($book['cover_image'])) {
            $schema['image'] = $this->resolveImageUrl((string) $book['cover_image'], $request);
        }
        $isbn = $book['ebook_isbn'] ?? $book['isbn'] ?? $book['print_isbn'] ?? null;
        if (! empty($isbn)) {
            $schema['isbn'] = trim((string) $isbn);
        }
        if (! empty($book['publication_date'])) {
            $schema['datePublished'] = substr((string) $book['publication_date'], 0, 10);
        } elseif (! empty($book['published_year'])) {
            $schema['datePublished'] = (string) $book['published_year'];
        }
        if (! empty($book['publication_language'])) {
            $schema['inLanguage'] = $book['publication_language'];
        }
        if (! empty($book['category'])) {
            $schema['genre'] = $book['category'];
        }
        $editionNumber = $book['edition_number'] ?? $book['volume_number'] ?? null;
        if (! empty($editionNumber)) {
            $schema['bookEdition'] = (string) $editionNumber;
        }
        if (! empty($book['doi'])) {
            $cleanDoi = preg_replace('/^(?:https?:\/\/(?:dx\.)?doi\.org\/|doi:\s*)/i', '', trim((string) $book['doi']));
            if ($cleanDoi !== '') {
                $schema['identifier'] = 'https://doi.org/'.$cleanDoi;
            }
        }
        if (! empty($book['license'])) {
            $schema['license'] = $book['license'];
        }
        $isEdited = ($book['book_type'] ?? 'authored') === 'edited';
        $authors = collect($book['book_authors'] ?? []);
        $editors = collect($book['volume_editors'] ?? []);
        if ($isEdited && $editors->isNotEmpty()) {
            $schema['editor'] = $this->schemaPersons($editors, $request);
        } elseif ($authors->isNotEmpty()) {
            $schema['author'] = $this->schemaPersons($authors, $request);
        } elseif (! empty($book['author'])) {
            $fallbackNames = preg_split('/[\r\n;]+/', (string) $book['author'], -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $schema[$isEdited ? 'editor' : 'author'] = collect($fallbackNames)
                ->map(fn (string $name) => trim($name))
                ->filter()
                ->map(fn (string $name) => [
                    '@type' => 'Person',
                    'name' => $name,
                    'url' => $this->absoluteUrl('/authors/'.Str::slug($name), [], $request),
                ])->values()->all();
        }

        return $schema;
    }

    private function schemaPersons(iterable $people, ?Request $request = null): array
    {
        return collect($people)->map(function (array $person) use ($request): array {
            $name = trim((string) ($person['full_name'] ?? ''));
            $entry = [
                '@type' => 'Person',
                'name' => $name,
            ];
            if ($name !== '') {
                $entry['url'] = $this->absoluteUrl('/authors/'.Str::slug($name), [], $request);
            }
            if (! empty($person['institution'])) {
                $entry['affiliation'] = [
                    '@type' => 'Organization',
                    'name' => $person['institution'],
                ];
            }
            if ($orcid = $this->orcidUrl($person['orcid_id'] ?? null)) {
                $entry['sameAs'] = $orcid;
            }

            return $entry;
        })->values()->all();
    }

    private function faqSchema(): array
    {
        $items = [
            [
                'q' => 'Are all Ebooks on RASA Ebooks completely free to read and download?',
                'a' => 'Yes. RASA Ebooks titles are 100% Open Access and free to read online and download. There are no paywalls or registration barriers.',
            ],
            [
                'q' => 'Can I share, cite, or use RASA Ebooks content for teaching and research?',
                'a' => 'Yes. You may cite and use content for teaching and research, and share it according to the Creative Commons license listed on that specific book or chapter. Include proper attribution and follow any conditions in the license.',
            ],
            [
                'q' => 'How do I cite a book or a single chapter from an edited volume?',
                'a' => 'Use the publication details shown on the book or chapter record and follow your required citation style. For a chapter, include its author, year, chapter title, editor(s), book title, page range if available, publisher, and the chapter DOI if one is assigned.',
            ],
            [
                'q' => 'What types of Ebooks does RASA Ebooks publish?',
                'a' => 'RASA Ebooks considers authored ebooks, scholarly monographs, textbooks, edited volumes, and reference ebooks across academic disciplines. All proposals undergo editorial screening and peer review.',
            ],
            [
                'q' => 'Do you assign DOIs to individual chapters in an edited book?',
                'a' => 'Chapter DOIs are assigned where applicable; not every chapter is guaranteed its own DOI. Check the published book or chapter record for its DOI.',
            ],
            [
                'q' => 'How long does the peer-review and publication process take?',
                'a' => 'Authors receive an initial editorial response within 2–3 weeks. Peer review, revisions, and publication take longer and vary by proposal.',
            ],
            [
                'q' => 'Who retains the copyright of the published book?',
                'a' => 'Copyright and reuse rights are defined by the signed publishing agreement and the license shown on each title. Please refer to those terms for the specific book.',
            ],
        ];

        return [
            '@type' => 'FAQPage',
            'mainEntity' => collect($items)->map(fn (array $item) => [
                '@type' => 'Question',
                'name' => $item['q'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $item['a'],
                ],
            ])->all(),
        ];
    }
}

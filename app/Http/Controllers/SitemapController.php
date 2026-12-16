<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\SeoRedirect;
use App\Services\FrontendPayloadService;
use App\Services\SeoService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class SitemapController extends Controller
{
    public function __construct(
        private readonly FrontendPayloadService $payloads,
        private readonly SeoService $seo,
    ) {
    }

    public function index(Request $request): Response
    {
        $version = $this->payloads->version();
        $base = $this->seo->baseUrl($request);
        $cacheKey = sprintf('seo.v%d.sitemap_index.%s', $version, md5($base));

        $xml = $this->payloads->store()->remember($cacheKey, (int) config('seo.sitemap_cache_ttl', 600), function () use ($request): string {
            $latestBookAt = Book::query()
                ->where('publication_status', 'published')
                ->max('updated_at');
            $lastmod = $latestBookAt
                ? \Illuminate\Support\Carbon::parse($latestBookAt)->toAtomString()
                : now()->toAtomString();

            $sitemaps = [
                ['loc' => $this->seo->absoluteUrl('/pages-sitemap.xml', [], $request), 'lastmod' => $lastmod],
                ['loc' => $this->seo->absoluteUrl('/ebooks-sitemap.xml', [], $request), 'lastmod' => $lastmod],
                ['loc' => $this->seo->absoluteUrl('/categories-sitemap.xml', [], $request), 'lastmod' => $lastmod],
                ['loc' => $this->seo->absoluteUrl('/authors-sitemap.xml', [], $request), 'lastmod' => $lastmod],
            ];

            $lines = [
                '<?xml version="1.0" encoding="UTF-8"?>',
                '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
            ];

            foreach ($sitemaps as $sitemap) {
                $lines[] = '  <sitemap>';
                $lines[] = '    <loc>'.$this->esc($sitemap['loc']).'</loc>';
                $lines[] = '    <lastmod>'.$this->esc($sitemap['lastmod']).'</lastmod>';
                $lines[] = '  </sitemap>';
            }

            $lines[] = '</sitemapindex>';

            return implode("\n", $lines)."\n";
        });

        return $this->xmlResponse($xml);
    }

    public function pages(Request $request): Response
    {
        $version = $this->payloads->version();
        $base = $this->seo->baseUrl($request);
        $cacheKey = sprintf('seo.v%d.pages_sitemap.%s', $version, md5($base));

        $xml = $this->payloads->store()->remember($cacheKey, (int) config('seo.sitemap_cache_ttl', 600), function () use ($request): string {
            $excluded = $this->excludedPaths();
            $today = now()->startOfDay()->toAtomString();
            $pages = [
                ['path' => '/', 'priority' => '1.0', 'changefreq' => 'daily'],
                ['path' => '/books', 'priority' => '0.9', 'changefreq' => 'daily'],
                ['path' => '/categories', 'priority' => '0.8', 'changefreq' => 'weekly'],
                ['path' => '/authors', 'priority' => '0.8', 'changefreq' => 'weekly'],
                ['path' => '/about', 'priority' => '0.7', 'changefreq' => 'monthly'],
                ['path' => '/submit-proposal', 'priority' => '0.7', 'changefreq' => 'monthly'],
                ['path' => '/faqs', 'priority' => '0.6', 'changefreq' => 'monthly'],
                ['path' => '/policies', 'priority' => '0.4', 'changefreq' => 'yearly'],
                ['path' => '/contact', 'priority' => '0.6', 'changefreq' => 'monthly'],
            ];

            $urls = [];
            foreach ($pages as $page) {
                $norm = SeoRedirect::normalizePath($page['path']);
                if (isset($excluded[$norm])) {
                    continue;
                }
                $urls[] = [
                    'loc' => $this->seo->absoluteUrl($page['path'], [], $request),
                    'lastmod' => $today,
                    'changefreq' => $page['changefreq'],
                    'priority' => $page['priority'],
                ];
            }

            return $this->buildUrlset($urls, false);
        });

        return $this->xmlResponse($xml);
    }

    public function ebooks(Request $request): Response
    {
        $version = $this->payloads->version();
        $base = $this->seo->baseUrl($request);
        $cacheKey = sprintf('seo.v%d.ebooks_sitemap.%s', $version, md5($base));

        $xml = $this->payloads->store()->remember($cacheKey, (int) config('seo.sitemap_cache_ttl', 600), function () use ($request): string {
            $excluded = $this->excludedPaths();
            $books = Book::query()
                ->where('publication_status', 'published')
                ->with([
                    'nodes' => fn ($q) => $q->select(['id', 'book_id', 'slug', 'updated_at'])->orderBy('sort_order')->orderBy('id'),
                ])
                ->orderByDesc('updated_at')
                ->get([
                    'id',
                    'title',
                    'slug',
                    'cover_image',
                    'cover_alt_text',
                    'meta_robots',
                    'canonical_url',
                    'updated_at',
                ]);

            $urls = [];
            foreach ($books as $book) {
                if ($this->isNoindex($book->meta_robots)) {
                    continue;
                }
                $detailPath = Book::bookLandingPath($book->slug);
                if (isset($excluded[$detailPath])) {
                    continue;
                }

                $coverUrl = null;
                if ($book->cover_image) {
                    $rawCover = str_starts_with($book->cover_image, 'book-covers/')
                        ? route('books.cover', $book, false)
                        : $book->cover_image;
                    $coverUrl = $this->seo->resolveImageUrl($rawCover, $request);
                }

                $urls[] = [
                    'loc' => filled($book->canonical_url) ? $book->canonical_url : $this->seo->absoluteUrl($detailPath, [], $request),
                    'lastmod' => ($book->updated_at ?? now())->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.9',
                    'image' => $coverUrl ? [
                        'loc' => $coverUrl,
                        'title' => $book->title,
                        'caption' => $book->cover_alt_text ?: "Cover of {$book->title}",
                    ] : null,
                ];

                if ($book->nodes->isNotEmpty()) {
                    $readPath = Book::readerLandingPath($book->slug);
                    if (! isset($excluded[$readPath])) {
                        $urls[] = [
                            'loc' => $this->seo->absoluteUrl($readPath, [], $request),
                            'lastmod' => ($book->updated_at ?? now())->toAtomString(),
                            'changefreq' => 'monthly',
                            'priority' => '0.7',
                        ];
                    }

                    foreach ($book->nodes as $node) {
                        $chapterPath = Book::chapterLandingPath($book->slug, $node->slug);
                        if (isset($excluded[$chapterPath])) {
                            continue;
                        }
                        $urls[] = [
                            'loc' => $this->seo->absoluteUrl($chapterPath, [], $request),
                            'lastmod' => ($node->updated_at ?? $book->updated_at ?? now())->toAtomString(),
                            'changefreq' => 'monthly',
                            'priority' => '0.7',
                        ];
                    }
                }
            }

            return $this->buildUrlset($urls, true);
        });

        return $this->xmlResponse($xml);
    }

    public function categories(Request $request): Response
    {
        $version = $this->payloads->version();
        $base = $this->seo->baseUrl($request);
        $cacheKey = sprintf('seo.v%d.categories_sitemap.%s', $version, md5($base));

        $xml = $this->payloads->store()->remember($cacheKey, (int) config('seo.sitemap_cache_ttl', 600), function () use ($request): string {
            $excluded = $this->excludedPaths();
            $urls = [];

            foreach ($this->payloads->categoriesSummary() as $category) {
                if ($this->isNoindex($category['meta_robots'] ?? null)) {
                    continue;
                }
                $path = '/categories/'.$category['slug'];
                if (isset($excluded[$path])) {
                    continue;
                }

                $urls[] = [
                    'loc' => ! empty($category['canonical_url'])
                        ? (string) $category['canonical_url']
                        : $this->seo->absoluteUrl($path, [], $request),
                    'lastmod' => ! empty($category['updated_at'])
                        ? (string) $category['updated_at']
                        : now()->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => ($category['book_count'] ?? 0) > 0 ? '0.8' : '0.5',
                ];
            }

            return $this->buildUrlset($urls, false);
        });

        return $this->xmlResponse($xml);
    }

    public function authors(Request $request): Response
    {
        $version = $this->payloads->version();
        $base = $this->seo->baseUrl($request);
        $cacheKey = sprintf('seo.v%d.authors_sitemap.%s', $version, md5($base));

        $xml = $this->payloads->store()->remember($cacheKey, (int) config('seo.sitemap_cache_ttl', 600), function () use ($request): string {
            $excluded = $this->excludedPaths();
            $urls = [];

            foreach ($this->payloads->authorsSummary() as $author) {
                $path = '/authors/'.$author['slug'];
                if (isset($excluded[$path])) {
                    continue;
                }

                $urls[] = [
                    'loc' => $this->seo->absoluteUrl($path, [], $request),
                    'lastmod' => ! empty($author['updated_at'])
                        ? (string) $author['updated_at']
                        : now()->toAtomString(),
                    'changefreq' => 'monthly',
                    'priority' => '0.7',
                ];
            }

            return $this->buildUrlset($urls, false);
        });

        return $this->xmlResponse($xml);
    }

    private function excludedPaths(): array
    {
        try {
            if (! Schema::hasTable('seo_redirects')) {
                return [];
            }

            return SeoRedirect::query()
                ->where('is_active', true)
                ->pluck('source_path')
                ->mapWithKeys(fn (string $path) => [SeoRedirect::normalizePath($path) => true])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    private function isNoindex(?string $metaRobots): bool
    {
        return $metaRobots !== null && str_contains(strtolower($metaRobots), 'noindex');
    }

    private function buildUrlset(array $urls, bool $withImages): string
    {
        $lines = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $lines[] = $withImages
            ? '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'
            : '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($urls as $item) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.$this->esc($item['loc']).'</loc>';
            if (! empty($item['lastmod'])) {
                $lines[] = '    <lastmod>'.$this->esc($item['lastmod']).'</lastmod>';
            }
            if (! empty($item['changefreq'])) {
                $lines[] = '    <changefreq>'.$this->esc($item['changefreq']).'</changefreq>';
            }
            if (! empty($item['priority'])) {
                $lines[] = '    <priority>'.$this->esc($item['priority']).'</priority>';
            }
            if ($withImages && ! empty($item['image']['loc'])) {
                $lines[] = '    <image:image>';
                $lines[] = '      <image:loc>'.$this->esc($item['image']['loc']).'</image:loc>';
                if (! empty($item['image']['title'])) {
                    $lines[] = '      <image:title>'.$this->esc($item['image']['title']).'</image:title>';
                }
                if (! empty($item['image']['caption'])) {
                    $lines[] = '      <image:caption>'.$this->esc($item['image']['caption']).'</image:caption>';
                }
                $lines[] = '    </image:image>';
            }
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines)."\n";
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function xmlResponse(string $xml): Response
    {
        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, follow',
            'Cache-Control' => 'public, max-age=600',
        ]);
    }
}

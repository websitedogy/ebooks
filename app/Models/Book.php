<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Book extends Model
{
    protected $hidden = ['slug_hash'];

    protected $fillable = [
        'title',
        'slug',
        'author',
        'published_year',
        'category',
        'content_type',
        'book_type',
        'description',
        'about_book',
        'cover_color',
        'subtitle',
        'subtitle_color',
        'publication_date',
        'edition_number',
        'volume_number',
        'issue_number',
        'series_name',
        'series_issn',
        'isbn',
        'ebook_isbn',
        'print_isbn',
        'publication_language',
        'doi',
        'cover_image',
        'cover_alt_text',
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
        'is_featured',
        'publication_status',
        'source_document_path',
        'published_at',
    ];

    protected static function booted(): void
    {
        static::saving(function (Book $book): void {
            if ($book->isDirty('slug') || ! $book->slug_hash) {
                $book->slug_hash = self::slugHash((string) $book->slug);
            }
        });
    }

    public static function slugHash(string $slug): string
    {
        return hash('sha256', strtolower($slug));
    }

    protected function casts(): array
    {
        return [
            'published_year' => 'integer',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'publication_date' => 'date',
            'edition_number' => 'integer',
            'volume_number' => 'integer',
            'issue_number' => 'integer',
        ];
    }

    public function nodes(): HasMany
    {
        return $this->hasMany(BookNode::class)->orderBy('sort_order');
    }

    public function nodeRevisions(): HasMany
    {
        return $this->hasMany(BookNodeRevision::class);
    }

    public function processingRuns(): HasMany
    {
        return $this->hasMany(BookProcessingRun::class);
    }

    public function latestProcessingRun(): HasOne
    {
        return $this->hasOne(BookProcessingRun::class)->latestOfMany();
    }

    public function media(): HasMany
    {
        return $this->hasMany(BookMedia::class);
    }

    public function contributors(): HasMany
    {
        return $this->hasMany(BookContributor::class)
            ->whereNull('book_node_id')
            ->orderBy('contributor_order');
    }

    public function authors(): HasMany
    {
        return $this->contributors()->where('role', 'author');
    }

    public function editors(): HasMany
    {
        return $this->contributors()->where('role', 'editor');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(BookMaterial::class)->orderBy('sort_order');
    }

    public function contributorNames(): array
    {
        $role = $this->book_type === 'edited' ? 'editor' : 'author';
        $names = $this->contributors()->where('role', $role)->pluck('full_name')->all();

        return $names !== [] ? $names : array_values(array_filter(array_map(
            'trim',
            preg_split('/[\r\n;]+/', (string) $this->author, -1, PREG_SPLIT_NO_EMPTY) ?: [],
        )));
    }

    public function publishingMetadata(PublisherSetting $settings): array
    {
        return [
            'publisher_name' => $this->publisher_name ?: $settings->publisher_name,
            'imprint_name' => $this->imprint_name ?: $settings->imprint_name,
            'publisher_website' => $this->publisher_website ?: $settings->publisher_website,
            'ebook_portal' => $this->ebook_portal ?: $settings->ebook_portal,
            'country' => $this->country ?: $settings->country,
            'doi_prefix' => $this->doi_prefix ?: $settings->doi_prefix,
            'license' => $this->license ?: $settings->default_license,
            'citation_styles' => $settings->citation_styles,
            'export_formats' => $settings->export_formats,
            'pdf_download_url' => route('books.download', ['slug' => $this->slug, 'format' => 'pdf'], false),
            'epub_download_url' => route('books.download', ['slug' => $this->slug, 'format' => 'epub'], false),
        ];
    }

    /**
     * Build hierarchical numbering (e.g. "1", "1.1", "1.1.1", "1.1.1.1", "1.1.1.1.1") for every node in this book.
     *
     * @param Collection<int, BookNode>|null $preloadedNodes
     * @return array<int, string>
     */
    public function nodeIndexMap(?Collection $preloadedNodes = null): array
    {
        $allNodes = $preloadedNodes ?? $this->nodes()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'parent_id', 'depth', 'sort_order']);

        $byParent = $allNodes->groupBy(fn (BookNode $node): int => (int) ($node->parent_id ?? 0));
        $map = [];

        $walk = function (int $parentId, string $prefix, int $depth = 1) use (&$walk, $byParent, &$map): void {
            $children = $byParent->get($parentId, collect())->values();
            foreach ($children as $index => $node) {
                $segment = (string) ($index + 1);
                $number = $depth === 1 ? $segment : $prefix.'.'.$segment;
                $map[$node->id] = $number;
                $walk($node->id, $number, $depth + 1);
            }
        };

        $walk(0, '', 1);

        return $map;
    }

    public static function nextBookCode(): string
    {
        $maxCode = 100;
        foreach (self::query()->pluck('slug') as $slug) {
            if (is_string($slug) && preg_match('/^\d+$/', $slug) === 1) {
                $numeric = (int) $slug;
                if ($numeric >= $maxCode) {
                    $maxCode = $numeric;
                }
            }
        }

        return (string) ($maxCode + 1);
    }

    public static function defaultDoiForCode(string $code, int|string|null $year = null, ?string $prefix = null): string
    {
        $resolvedPrefix = trim((string) ($prefix ?: PublisherSetting::current()->doi_prefix));
        $resolvedYear = (int) ($year ?: now()->year);

        return sprintf('%s/rasabooks.%d.%s', $resolvedPrefix, $resolvedYear, trim($code));
    }

    public function defaultChapterDoi(int $chapterOrdinal): string
    {
        $baseDoi = trim((string) $this->doi) ?: self::defaultDoiForCode((string) $this->slug, $this->published_year, $this->doi_prefix);

        return sprintf('%s.c%02d', $baseDoi, max(1, $chapterOrdinal));
    }

    public static function nodeSlugForIndex(string $bookSlug, string $indexNumber): string
    {
        $segments = explode('.', $indexNumber);
        $chapterOrdinal = max(1, (int) array_shift($segments));
        $base = sprintf('%s.%02d', trim($bookSlug), $chapterOrdinal);

        return $segments === [] ? $base : $base.'.'.implode('.', $segments);
    }

    public static function isNumericCode(string $slug): bool
    {
        return preg_match('/^\d+$/', trim($slug)) === 1;
    }

    public static function bookLandingPath(string $slug): string
    {
        return self::isNumericCode($slug)
            ? '/book-view.php?'.rawurlencode($slug)
            : '/books/'.rawurlencode($slug);
    }

    public static function readerLandingPath(string $slug): string
    {
        return self::isNumericCode($slug)
            ? '/chapter-view.php?'.rawurlencode($slug)
            : '/books/'.rawurlencode($slug).'/read';
    }

    public static function chapterLandingPath(string $bookSlug, string $nodeSlug): string
    {
        if (str_contains($nodeSlug, '.')) {
            return '/chapter-view.php?'.rawurlencode($nodeSlug);
        }

        return self::isNumericCode($bookSlug)
            ? '/chapter-view.php?'.rawurlencode($bookSlug.'.'.$nodeSlug)
            : '/books/'.rawurlencode($bookSlug).'/chapters/'.rawurlencode($nodeSlug);
    }

    public function syncOutlineSlugsAndChapterNumbers(): void
    {
        $allNodes = $this->nodes()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($allNodes->isEmpty()) {
            return;
        }

        $indexMap = $this->nodeIndexMap($allNodes);
        $bookSlug = (string) $this->slug;

        DB::transaction(function () use ($allNodes, $indexMap, $bookSlug): void {
            $pending = [];
            foreach ($allNodes as $node) {
                $idx = $indexMap[$node->id] ?? '1';
                $targetSlug = self::nodeSlugForIndex($bookSlug, $idx);
                $targetChapterNumber = $node->depth === 1 ? (int) $idx : null;

                if ($node->slug !== $targetSlug || $node->chapter_number !== $targetChapterNumber) {
                    $pending[] = [$node, $targetSlug, $targetChapterNumber];
                }
            }

            foreach ($pending as [$node]) {
                $temporarySlug = 'tmp-'.$node->id.'-'.substr(md5((string) $node->id), 0, 8);
                $node->updateQuietly([
                    'slug' => $temporarySlug,
                    'slug_hash' => BookNode::slugHash($temporarySlug),
                ]);
            }

            foreach ($pending as [$node, $targetSlug, $targetChapterNumber]) {
                $node->updateQuietly([
                    'slug' => $targetSlug,
                    'slug_hash' => BookNode::slugHash($targetSlug),
                    'chapter_number' => $targetChapterNumber,
                ]);
            }
        });
    }
}

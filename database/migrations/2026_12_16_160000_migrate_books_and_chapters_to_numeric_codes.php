<?php

use App\Models\Book;
use App\Models\BookNode;
use App\Models\PublisherSetting;
use App\Services\FrontendPayloadService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $books = Book::query()->orderBy('id')->get();
        if ($books->isEmpty()) {
            return;
        }

        $settings = PublisherSetting::query()->find(1);
        $defaultPrefix = trim((string) ($settings?->doi_prefix ?: '10.67511'));

        DB::transaction(function () use ($books, $defaultPrefix): void {
            // Pass 1: Move existing slugs and DOIs to temporary values to prevent UNIQUE collisions.
            $oldSlugs = [];
            foreach ($books as $book) {
                $oldSlugs[$book->id] = (string) $book->slug;
                $book->updateQuietly([
                    'slug' => 'tmp-book-'.$book->id,
                    'doi' => $book->doi ? 'tmp-doi-'.$book->id.'-'.substr(md5((string) $book->doi), 0, 8) : null,
                ]);
                if ($book->book_type === 'edited') {
                    foreach ($book->nodes()->where('depth', 1)->whereNotNull('citation_doi')->get() as $ch) {
                        $ch->updateQuietly([
                            'citation_doi' => 'tmp-chdoi-'.$ch->id.'-'.substr(md5((string) $ch->citation_doi), 0, 8),
                        ]);
                    }
                }
            }

            // Pass 2: Assign sequential numeric Book Codes (101, 102, ...), Book DOIs, and Chapter slugs/DOIs.
            $codeCounter = 101;
            foreach ($books as $book) {
                $oldSlug = $oldSlugs[$book->id] ?? '';
                $newSlug = (string) ($codeCounter++);
                $year = (int) ($book->published_year ?: now()->year);
                $prefix = trim((string) ($book->doi_prefix ?: $defaultPrefix));
                $newBookDoi = Book::defaultDoiForCode($newSlug, $year, $prefix);

                $book->updateQuietly([
                    'slug' => $newSlug,
                    'doi' => $newBookDoi,
                ]);

                if ($oldSlug !== '' && $oldSlug !== $newSlug) {
                    $oldMediaPrefix = '/api/books/'.$oldSlug.'/media/';
                    $newMediaPrefix = '/api/books/'.$newSlug.'/media/';
                    foreach ($book->nodes()->get() as $node) {
                        $updates = [];
                        foreach (['content_html', 'references_html', 'abstract', 'citation_pdf_url'] as $column) {
                            $value = $node->{$column};
                            if (is_string($value) && str_contains($value, $oldMediaPrefix)) {
                                $updates[$column] = str_replace($oldMediaPrefix, $newMediaPrefix, $value);
                            }
                        }
                        if ($updates !== []) {
                            $node->updateQuietly($updates);
                        }
                    }
                }

                $book->syncOutlineSlugsAndChapterNumbers();

                if ($book->book_type === 'edited') {
                    $roots = $book->nodes()->whereNull('parent_id')->orderBy('sort_order')->orderBy('id')->get();
                    foreach ($roots as $index => $chapter) {
                        $chapter->updateQuietly([
                            'citation_doi' => $book->defaultChapterDoi($index + 1),
                        ]);
                    }
                }
            }
        });

        app(FrontendPayloadService::class)->bumpVersion();
    }

    public function down(): void
    {
        // Numeric book codes and Crossref DOIs cannot be safely reverted to arbitrary historical slugs.
    }
};

<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookNode;
use App\Models\PublisherSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_latest_books_returns_the_four_newest_books_in_publication_order(): void
    {
        $books = [
            ['title' => 'Newest Book', 'slug' => 'newest-book', 'published_year' => 2025, 'content_type' => 'Book'],
            ['title' => 'Earlier Book', 'slug' => 'earlier-book', 'published_year' => 2023, 'content_type' => 'Book'],
            ['title' => 'Alpha 2024', 'slug' => 'alpha-2024', 'published_year' => 2024, 'content_type' => 'Book'],
            ['title' => 'Zulu 2024', 'slug' => 'zulu-2024', 'published_year' => 2024, 'content_type' => 'Book'],
            ['title' => 'Oldest Book', 'slug' => 'oldest-book', 'published_year' => 2021, 'content_type' => 'Book'],
            ['title' => 'New Journal', 'slug' => 'new-journal', 'published_year' => 2026, 'content_type' => 'Journal'],
        ];

        foreach ($books as $book) {
            Book::create(array_merge([
                'author' => 'A. Researcher',
                'category' => 'History',
                'description' => 'An academic publication.',
                'cover_color' => 'slate',
            ], $book));
        }

        $this->getJson('/api/books/latest')
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.slug', 'newest-book')
            ->assertJsonPath('data.1.slug', 'alpha-2024')
            ->assertJsonPath('data.2.slug', 'zulu-2024')
            ->assertJsonPath('data.3.slug', 'earlier-book');
    }

    public function test_search_can_filter_by_term_and_content_type(): void
    {
        Book::create([
            'title' => 'Language, Place, and Belonging',
            'slug' => 'language-place-belonging',
            'author' => 'Asha Menon',
            'published_year' => 2024,
            'category' => 'Literature',
            'content_type' => 'Journal',
            'description' => 'Essays on language and belonging.',
            'cover_color' => 'plum',
        ]);
        Book::create([
            'title' => 'Language in the Classroom',
            'slug' => 'language-in-the-classroom',
            'author' => 'Robin Lee',
            'published_year' => 2022,
            'category' => 'Social Sciences',
            'content_type' => 'Book',
            'description' => 'A study of language and learning.',
            'cover_color' => 'blue',
        ]);

        $this->getJson('/api/books?q=language&type=Journal')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'language-place-belonging');
    }

    public function test_catalog_can_filter_by_publication_year(): void
    {
        Book::create([
            'title' => 'Older Research',
            'slug' => 'older-research',
            'author' => 'A. Researcher',
            'published_year' => 2022,
            'category' => 'History',
            'content_type' => 'Book',
            'description' => 'An older research book.',
        ]);
        Book::create([
            'title' => 'Recent Research',
            'slug' => 'recent-research',
            'author' => 'B. Researcher',
            'published_year' => 2024,
            'category' => 'History',
            'content_type' => 'Book',
            'description' => 'A recent research book.',
        ]);

        $this->getJson('/api/books?type=Book&year=2024')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'recent-research');
    }

    public function test_category_results_are_paginated_and_keep_card_metadata(): void
    {
        for ($index = 1; $index <= 25; $index++) {
            Book::create([
                'title' => sprintf('History Research %02d', $index),
                'slug' => sprintf('history-research-%02d', $index),
                'author' => 'A. Researcher',
                'published_year' => 2024,
                'category' => 'History',
                'content_type' => 'Book',
                'description' => 'An academic book.',
                'cover_color' => 'navy',
                'isbn' => '978-1-23456-789-0',
                'doi' => '10.67511/history-research-'.$index,
            ]);
        }

        $this->getJson('/api/categories/history?page=2')
            ->assertOk()
            ->assertJsonCount(6, 'data.books')
            ->assertJsonPath('data.pagination.total', 25)
            ->assertJsonPath('data.pagination.current_page', 2)
            ->assertJsonPath('data.pagination.last_page', 5)
            ->assertJsonPath('data.books.0.slug', 'history-research-07')
            ->assertJsonPath('data.books.0.author_profiles.0.name', 'A. Researcher')
            ->assertJsonPath('data.books.0.description', 'An academic book.')
            ->assertJsonPath('data.books.0.isbn', '978-1-23456-789-0')
            ->assertJsonPath('data.books.0.book_files', []);
    }

    public function test_catalog_returns_all_matching_books(): void
    {
        for ($index = 1; $index <= 101; $index++) {
            Book::create([
                'title' => "Research Book {$index}",
                'slug' => "research-book-{$index}",
                'author' => 'A. Researcher',
                'published_year' => 2024,
                'category' => 'History',
                'content_type' => 'Book',
                'description' => 'An academic book.',
            ]);
        }

        $this->getJson('/api/books?type=Book')
            ->assertOk()
            ->assertJsonCount(101, 'data');
    }

    public function test_book_details_are_available_by_slug(): void
    {
        Book::create([
            'title' => 'The Shape of Shared Memory',
            'slug' => 'shape-of-shared-memory',
            'author' => 'Mara Ellison',
            'published_year' => 2024,
            'category' => 'History',
            'content_type' => 'Book',
            'description' => 'A study of community memory.',
            'cover_color' => 'terracotta',
            'isbn' => '978-1-23456-789-0',
            'doi' => '10.67511/shared-memory',
            'cover_image' => '/downloads/shared-memory.jpg',
            'pdf_url' => '/downloads/shared-memory.pdf',
            'table_of_contents' => "Introduction\nChapter One",
        ]);

        $this->getJson('/api/books/shape-of-shared-memory')
            ->assertOk()
            ->assertJsonPath('data.title', 'The Shape of Shared Memory')
            ->assertJsonPath('data.isbn', '978-1-23456-789-0')
            ->assertJsonPath('data.doi', '10.67511/shared-memory')
            ->assertJsonPath('data.pdf_url', '/downloads/shared-memory.pdf')
            ->assertJsonPath('data.table_of_contents', "Introduction\nChapter One");
    }

    public function test_book_page_includes_google_scholar_citation_metadata(): void
    {
        PublisherSetting::current()->update([
            'publisher_ringgold' => '857209',
            'publisher_isni' => '0000 0005 3173 3941',
        ]);
        $book = Book::create([
            'title' => 'The Shape of Shared Memory',
            'slug' => 'shape-of-shared-memory',
            'subtitle' => 'Book subtitle',
            'author' => 'Mara Ellison',
            'published_year' => 2024,
            'publication_date' => '2024-06-01',
            'category' => 'History',
            'content_type' => 'Book',
            'description' => 'A study of community memory.',
            'publisher_name' => 'Example Academic Press',
            'volume_number' => 1,
            'issue_number' => 3,
            'series_name' => 'Example Research Series',
            'series_issn' => '3139-4248',
            'edition_number' => 2,
            'publication_language' => 'en',
            'isbn' => '978-1-23456-789-0',
            'doi' => '10.67511/shared-memory',
            'pdf_url' => '/downloads/shared-memory.pdf',
        ]);
        Book::create([
            'title' => 'The Shape of Shared Memory, Volume Two',
            'slug' => 'shape-of-shared-memory-volume-two',
            'author' => 'Mara Ellison',
            'published_year' => 2024,
            'category' => 'History',
            'content_type' => 'Book',
            'description' => '',
            'volume_number' => 2,
            'series_name' => 'Example Research Series',
        ]);
        BookNode::create([
            'book_id' => $book->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'node_type' => 'chapter',
            'sort_order' => 1,
            'depth' => 1,
            'page_start' => 55,
            'page_end' => 66,
            'content_html' => '<p>Chapter content.</p>',
        ]);

        $this->get('/books/shape-of-shared-memory')
            ->assertOk()
            ->assertSee('<title>The Shape of Shared Memory: Book subtitle | RASA Ebooks</title>', false)
            ->assertSee('<meta property="og:title" content="The Shape of Shared Memory: Book subtitle | RASA Ebooks">', false)
            ->assertSee('<meta name="twitter:title" content="The Shape of Shared Memory: Book subtitle | RASA Ebooks">', false)
            ->assertSee('"name":"The Shape of Shared Memory: Book subtitle"', false)
            ->assertSee('"bookEdition":"2"', false)
            ->assertSee('<h1>The Shape of Shared Memory</h1>', false)
            ->assertSee('<p class="detail-hero-subtitle" style="color:#647184">Book subtitle</p>', false)
            ->assertSee('<span>The Shape of Shared Memory: Book subtitle</span>', false)
            ->assertDontSee('<p>A study of community memory.</p>', false)
            ->assertSee('<meta name="citation_title" content="The Shape of Shared Memory: Book subtitle" data-rasa-citation>', false)
            ->assertSee('<meta name="DC.Title" content="The Shape of Shared Memory: Book subtitle" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_subtitle" content="Book subtitle" data-rasa-citation>', false)
            ->assertSee('<meta name="DC.Type" content="Book" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_author" content="Mara Ellison" data-rasa-citation>', false)
            ->assertSee('<meta name="DC.Creator" content="Mara Ellison" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_publication_date" content="2024/06/01" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_publisher" content="Example Academic Press" data-rasa-citation>', false)
            ->assertSee('<meta name="DC.Publisher" content="Example Academic Press" data-rasa-citation>', false)
            ->assertSee('<meta name="DC.Date" content="2024-06-01" data-rasa-citation>', false)
            ->assertDontSee('<meta name="citation_volume"', false)
            ->assertDontSee('<meta name="citation_issue"', false)
            ->assertDontSee('<meta name="citation_firstpage"', false)
            ->assertDontSee('<meta name="citation_lastpage"', false)
            ->assertDontSee('<meta name="citation_issn"', false)
            ->assertSee('<meta name="citation_series_title" content="Example Research Series" data-rasa-citation>', false)
            ->assertSee('<meta name="DC.Identifier" content="3139-4248" scheme="ISSN" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_edition_number" content="2" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_edition" content="2" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_language" content="en" data-rasa-citation>', false)
            ->assertSee('<meta name="DC.Language" content="en" data-rasa-citation>', false)
            ->assertSee('<meta name="DC.Identifier" content="978-1-23456-789-0" scheme="ISBN" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_abstract_html_url" content="'.$this->app['url']->to('/books/shape-of-shared-memory').'" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_publisher_ringgold" content="857209" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_publisher_isni" content="0000 0005 3173 3941" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_publisher_isni_url" content="https://isni.org/isni/0000000531733941" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_isbn" content="978-1-23456-789-0" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_doi" content="10.67511/shared-memory" data-rasa-citation>', false)
            ->assertSee('<meta name="DC.Identifier" content="10.67511/shared-memory" scheme="DOI" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_pdf_url" content="'.$this->app['url']->to('/downloads/shared-memory.pdf').'" data-rasa-citation>', false);

        $book->update(['edition_number' => null]);
        $this->get('/books/shape-of-shared-memory')
            ->assertOk()
            ->assertDontSee('<meta name="citation_edition_number"', false)
            ->assertDontSee('<meta name="citation_edition"', false)
            ->assertDontSee('"bookEdition":"1"', false);

        $this->get('/books/shape-of-shared-memory/read')
            ->assertOk()
            ->assertSee('<title>Read The Shape of Shared Memory: Book subtitle Online | RASA Ebooks</title>', false)
            ->assertSee('<meta name="citation_title" content="The Shape of Shared Memory: Book subtitle" data-rasa-citation>', false);

        $this->get('/books/shape-of-shared-memory/chapters/chapter-one')
            ->assertOk()
            ->assertSee('<title>Chapter One — The Shape of Shared Memory: Book subtitle | RASA Ebooks</title>', false)
            ->assertSee('<meta property="og:title" content="Chapter One — The Shape of Shared Memory: Book subtitle | RASA Ebooks">', false)
            ->assertSee('<meta name="citation_title" content="Chapter One" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_publisher" content="Example Academic Press" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_volume" content="1" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_firstpage" content="55" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_lastpage" content="66" data-rasa-citation>', false);
    }

    public function test_custom_book_seo_title_keeps_the_book_subtitle(): void
    {
        Book::create([
            'title' => 'A Book Title',
            'slug' => 'custom-seo-title-subtitle',
            'subtitle' => 'The Subtitle',
            'seo_title' => 'A Custom SEO Title',
            'author' => 'A. Researcher',
            'published_year' => 2026,
            'category' => 'History',
            'content_type' => 'Book',
            'description' => 'A custom SEO subtitle test.',
        ]);

        $this->get('/books/custom-seo-title-subtitle')
            ->assertOk()
            ->assertSee('<title>A Custom SEO Title: The Subtitle</title>', false)
            ->assertSee('<meta property="og:title" content="A Custom SEO Title: The Subtitle">', false)
            ->assertSee('<meta name="twitter:title" content="A Custom SEO Title: The Subtitle">', false);
    }

    public function test_book_subtitle_color_is_rendered_in_the_public_page(): void
    {
        Book::create([
            'title' => 'A Colorful Subtitle',
            'slug' => 'colorful-subtitle',
            'subtitle' => 'Subtitle with a selected color',
            'subtitle_color' => '#A855F7',
            'author' => 'Mara Ellison',
            'published_year' => 2026,
            'category' => 'History',
            'content_type' => 'Book',
            'description' => 'A study of community memory.',
            'publication_status' => 'published',
        ]);

        $this->get('/books/colorful-subtitle')
            ->assertOk()
            ->assertSee('<p class="detail-hero-subtitle" style="color:#A855F7">Subtitle with a selected color</p>', false);

        $this->getJson('/api/books/colorful-subtitle')
            ->assertOk()
            ->assertJsonPath('data.subtitle_color', '#A855F7');

        $this->getJson('/api/books/colorful-subtitle/reader')
            ->assertOk()
            ->assertJsonPath('data.book.subtitle_color', '#A855F7');
    }

    public function test_book_edition_and_multi_volume_numbers_are_distinguished(): void
    {
        $baseAttributes = [
            'author' => 'A. Researcher',
            'published_year' => 2026,
            'category' => 'History',
            'content_type' => 'Book',
            'description' => '',
            'publication_status' => 'published',
        ];
        Book::create($baseAttributes + [
            'title' => 'Standalone Book',
            'slug' => 'standalone-book',
            'volume_number' => 1,
            'series_name' => '1',
        ]);
        Book::create($baseAttributes + [
            'title' => 'Collected Work, Volume One',
            'slug' => 'collected-work-volume-one',
            'volume_number' => 1,
            'series_name' => 'Collected Work',
        ]);
        Book::create($baseAttributes + [
            'title' => 'Collected Work, Volume Two',
            'slug' => 'collected-work-volume-two',
            'volume_number' => 2,
            'series_name' => 'Collected Work',
        ]);

        $this->getJson('/api/books/standalone-book')
            ->assertOk()
            ->assertJsonPath('data.edition_number', 1)
            ->assertJsonPath('data.volume_number', null);
        $this->getJson('/api/books/standalone-book/reader')
            ->assertOk()
            ->assertJsonPath('data.book.edition_number', 1)
            ->assertJsonPath('data.book.volume_number', null);

        $this->getJson('/api/books/collected-work-volume-one')
            ->assertOk()
            ->assertJsonPath('data.edition_number', null)
            ->assertJsonPath('data.volume_number', 1);
        $this->getJson('/api/books/collected-work-volume-one/reader')
            ->assertOk()
            ->assertJsonPath('data.book.edition_number', null)
            ->assertJsonPath('data.book.volume_number', 1);
    }
}
